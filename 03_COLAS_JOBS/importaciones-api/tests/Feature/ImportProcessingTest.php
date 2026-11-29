<?php

namespace Tests\Feature;

use App\Jobs\PrepareImportJob;
use App\Jobs\ProcessImportBatchJob;
use App\Models\Import;
use App\Models\ImportBatch;
use App\Models\Product;
use App\Models\RejectedRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use RuntimeException;
use Tests\TestCase;

class ImportProcessingTest extends TestCase
{
    use RefreshDatabase;

    public function test_prepare_job_creates_batches_of_500_records(): void
    {
        Storage::fake('local');
        Queue::fake();

        $rows = [];
        for ($number = 1; $number <= 501; $number++) {
            $rows[] = "SKU-{$number},Product {$number},Description,10.00,5";
        }

        $import = $this->createImport(implode("\n", array_merge([
            'sku,name,description,price,stock',
        ], $rows)));

        (new PrepareImportJob($import->id))->handle();

        $this->assertDatabaseHas('imports', [
            'id' => $import->id,
            'status' => Import::STATUS_PROCESSING,
            'total_records' => 501,
        ]);
        $this->assertDatabaseHas('import_batches', [
            'import_id' => $import->id,
            'batch_number' => 1,
            'start_row' => 2,
            'end_row' => 501,
            'total_records' => 500,
        ]);
        $this->assertDatabaseHas('import_batches', [
            'import_id' => $import->id,
            'batch_number' => 2,
            'start_row' => 502,
            'end_row' => 502,
            'total_records' => 1,
        ]);
        Queue::assertPushed(ProcessImportBatchJob::class, 2);
    }

    public function test_batch_job_stores_valid_products_and_rejects_invalid_records_without_duplicates(): void
    {
        Storage::fake('local');
        Queue::fake();

        $import = $this->createImport(implode("\n", [
            'sku,name,description,price,stock',
            'SKU-001,Mouse,Mouse optico,25.50,10',
            'SKU-INVALID,Keyboard,Teclado,invalid-price,3',
            'SKU-002,Monitor,,199.99,2',
        ]));

        (new PrepareImportJob($import->id))->handle();
        $batch = ImportBatch::query()->firstOrFail();

        (new ProcessImportBatchJob($batch->id))->handle();
        (new ProcessImportBatchJob($batch->id))->handle();

        $import->refresh();
        $batch->refresh();

        $this->assertSame(Import::STATUS_COMPLETED, $import->status);
        $this->assertSame(3, $import->total_records);
        $this->assertSame(3, $import->processed_records);
        $this->assertSame(2, $import->successful_records);
        $this->assertSame(1, $import->rejected_records);
        $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);
        $this->assertSame(3, $batch->processed_records);
        $this->assertSame(2, $batch->successful_records);
        $this->assertSame(1, $batch->rejected_records);
        $this->assertSame(1, $batch->attempts);
        $this->assertSame(2, Product::query()->count());
        $this->assertSame(1, RejectedRecord::query()->count());
        $this->assertDatabaseHas('products', ['sku' => 'SKU-001', 'stock' => 10]);
        $this->assertDatabaseHas('rejected_records', ['import_id' => $import->id, 'row_number' => 3]);
    }

    public function test_progress_endpoint_returns_persisted_counters_and_percentage(): void
    {
        $import = Import::query()->create([
            'uuid' => (string) Str::uuid(),
            'original_file_name' => 'products.csv',
            'file_path' => 'imports/originals/progress.csv',
            'status' => Import::STATUS_PROCESSING,
            'total_records' => 10,
            'processed_records' => 4,
            'successful_records' => 3,
            'rejected_records' => 1,
        ]);

        $this->getJson('/api/imports/'.$import->uuid)
            ->assertOk()
            ->assertExactJson([
                'uuid' => $import->uuid,
                'status' => Import::STATUS_PROCESSING,
                'total_records' => 10,
                'processed_records' => 4,
                'successful_products' => 3,
                'rejected_records' => 1,
                'progress_percentage' => 40.0,
            ]);
    }

    public function test_batch_job_has_retry_timeout_and_concurrency_protection(): void
    {
        $job = new ProcessImportBatchJob(99);
        $middleware = $job->middleware();

        $this->assertSame(3, $job->tries);
        $this->assertSame(10, $job->backoff);
        $this->assertSame(60, $job->timeout);
        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
        $this->assertSame(90, config('queue.connections.database.retry_after'));
        $this->assertGreaterThan($job->timeout, config('queue.connections.database.retry_after'));
    }

    public function test_temporary_read_errors_do_not_change_counters_and_final_failure_is_persisted(): void
    {
        $import = Import::query()->create([
            'uuid' => (string) Str::uuid(),
            'original_file_name' => 'missing.csv',
            'file_path' => 'imports/originals/missing.csv',
            'status' => Import::STATUS_PROCESSING,
        ]);
        $batch = ImportBatch::query()->create([
            'import_id' => $import->id,
            'batch_number' => 1,
            'start_row' => 2,
            'end_row' => 2,
            'total_records' => 1,
            'status' => ImportBatch::STATUS_PENDING,
        ]);
        $job = new ProcessImportBatchJob($batch->id);

        foreach ([1, 2] as $attempt) {
            try {
                $job->handle();
                $this->fail('El Job debía fallar al no encontrar el archivo.');
            } catch (RuntimeException $exception) {
                $this->assertSame('No fue posible abrir el archivo de la importación.', $exception->getMessage());
            }
        }

        $import->refresh();
        $batch->refresh();
        $this->assertSame(Import::STATUS_PROCESSING, $import->status);
        $this->assertSame(ImportBatch::STATUS_PENDING, $batch->status);
        $this->assertSame(0, $import->processed_records);
        $this->assertSame(0, Product::query()->count());
        $this->assertSame(0, RejectedRecord::query()->count());

        $job->failed(new RuntimeException('Fallo definitivo simulado.'));

        $this->assertDatabaseHas('imports', [
            'id' => $import->id,
            'status' => Import::STATUS_FAILED,
            'error_message' => 'Fallo definitivo simulado.',
        ]);
        $this->assertDatabaseHas('import_batches', [
            'id' => $batch->id,
            'status' => ImportBatch::STATUS_FAILED,
            'error_message' => 'Fallo definitivo simulado.',
        ]);
    }

    private function createImport(string $contents): Import
    {
        $path = 'imports/originals/test-'.Str::uuid().'.csv';
        Storage::disk('local')->put($path, $contents);

        return Import::query()->create([
            'uuid' => (string) Str::uuid(),
            'original_file_name' => 'products.csv',
            'file_path' => $path,
            'status' => Import::STATUS_PENDING,
        ]);
    }
}
