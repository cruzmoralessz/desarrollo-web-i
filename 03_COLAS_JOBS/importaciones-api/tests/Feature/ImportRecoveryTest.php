<?php

namespace Tests\Feature;

use App\Jobs\PrepareImportJob;
use App\Jobs\ProcessImportBatchJob;
use App\Models\Import;
use App\Models\ImportBatch;
use App\Models\ImportNotification;
use App\Models\RejectedRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Queue;
use Storage;
use Str;
use RuntimeException;
use Tests\TestCase;

class ImportRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_failed_import_can_be_retried_without_requeueing_completed_batches(): void
    {
        Storage::fake('local');
        Queue::fake();
        $import = $this->createImport(Import::STATUS_FAILED);
        $completedBatch = $this->createBatch($import, 1, 2, 2, ImportBatch::STATUS_COMPLETED);
        $failedBatch = $this->createBatch($import, 2, 3, 3, ImportBatch::STATUS_FAILED);

        $this->postJson('/api/imports/'.$import->uuid.'/retry')
            ->assertAccepted()
            ->assertJsonPath('import_id', $import->uuid);

        $this->assertDatabaseHas('imports', ['id' => $import->id, 'status' => Import::STATUS_PENDING]);
        $this->assertDatabaseHas('import_batches', ['id' => $completedBatch->id, 'status' => ImportBatch::STATUS_COMPLETED]);
        $this->assertDatabaseHas('import_batches', ['id' => $failedBatch->id, 'status' => ImportBatch::STATUS_PENDING]);
        Queue::assertPushed(PrepareImportJob::class, fn ($job): bool => $job->importId === $import->id);

        (new PrepareImportJob($import->id))->handle();

        Queue::assertPushed(ProcessImportBatchJob::class, function ($job) use ($failedBatch): bool {
            return $job->batchId === $failedBatch->id;
        });
        Queue::assertNotPushed(ProcessImportBatchJob::class, function ($job) use ($completedBatch): bool {
            return $job->batchId === $completedBatch->id;
        });
    }

    public function test_active_or_completed_import_cannot_be_retried(): void
    {
        Queue::fake();
        $import = $this->createImport(Import::STATUS_COMPLETED);

        $this->postJson('/api/imports/'.$import->uuid.'/retry')
            ->assertConflict()
            ->assertJsonPath('message', 'Solo se pueden reintentar importaciones fallidas.');
        Queue::assertNothingPushed();
    }

    public function test_rejected_records_can_be_downloaded_as_csv_without_loading_a_collection(): void
    {
        $import = $this->createImport(Import::STATUS_COMPLETED);
        $batch = $this->createBatch($import, 1, 2, 2, ImportBatch::STATUS_COMPLETED);
        RejectedRecord::query()->create([
            'import_id' => $import->id,
            'import_batch_id' => $batch->id,
            'row_number' => 2,
            'original_data' => ['SKU-INVALID', 'Producto', '', 'no-precio', '3'],
            'errors' => ['price' => ['El precio debe ser numérico.']],
        ]);

        $response = $this->get('/api/imports/'.$import->uuid.'/rejected');

        $response->assertOk()
            ->assertDownload('importacion-'.$import->uuid.'-rechazados.csv');
        $this->assertStringContainsString('numero_fila,sku,datos_originales,errores', $response->streamedContent());
        $this->assertStringContainsString('SKU-INVALID', $response->streamedContent());
    }

    public function test_rejected_report_returns_json_when_no_rejections_exist(): void
    {
        $import = $this->createImport(Import::STATUS_COMPLETED);

        $this->getJson('/api/imports/'.$import->uuid.'/rejected')
            ->assertNotFound()
            ->assertJsonPath('message', 'La importación no contiene registros rechazados.');
    }

    public function test_completion_and_failure_notifications_are_persistent_and_not_duplicated(): void
    {
        Storage::fake('local');
        Queue::fake();
        $import = $this->createImport(Import::STATUS_PENDING);

        (new PrepareImportJob($import->id))->handle();
        $batch = ImportBatch::query()->firstOrFail();
        (new ProcessImportBatchJob($batch->id))->handle();
        (new ProcessImportBatchJob($batch->id))->handle();

        $this->assertSame(1, ImportNotification::query()->where('import_id', $import->id)->where('type', 'completed')->count());
        $this->getJson('/api/imports/'.$import->uuid.'/notifications')
            ->assertOk()
            ->assertJsonPath('notifications.0.type', 'completed');

        $failedImport = $this->createImport(Import::STATUS_PROCESSING);
        $failedBatch = $this->createBatch($failedImport, 1, 2, 2, ImportBatch::STATUS_PENDING);
        $failedJob = new ProcessImportBatchJob($failedBatch->id);
        $failedJob->failed(new RuntimeException('Fallo de prueba.'));
        $failedJob->failed(new RuntimeException('Fallo de prueba.'));

        $this->assertSame(1, ImportNotification::query()->where('import_id', $failedImport->id)->where('type', 'failed')->count());
    }

    private function createImport(string $status): Import
    {
        $path = 'imports/originals/recovery-'.Str::uuid().'.csv';
        Storage::disk('local')->put($path, implode("\n", [
            'sku,name,description,price,stock',
            'SKU-001,Producto uno,Descripcion,10.00,1',
            'SKU-002,Producto dos,Descripcion,20.00,2',
        ]));

        return Import::query()->create([
            'uuid' => (string) Str::uuid(),
            'original_file_name' => 'products.csv',
            'file_path' => $path,
            'status' => $status,
            'total_records' => 2,
        ]);
    }

    private function createBatch(Import $import, int $number, int $startRow, int $endRow, string $status): ImportBatch
    {
        return ImportBatch::query()->create([
            'import_id' => $import->id,
            'batch_number' => $number,
            'start_row' => $startRow,
            'end_row' => $endRow,
            'total_records' => $endRow - $startRow + 1,
            'status' => $status,
        ]);
    }
}
