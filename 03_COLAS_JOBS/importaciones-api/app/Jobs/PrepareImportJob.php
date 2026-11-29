<?php

namespace App\Jobs;

use App\Models\Import;
use App\Models\ImportBatch;
use App\Models\ImportNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PrepareImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const BATCH_SIZE = 500;

    public int $tries = 3;
    public int $backoff = 10;
    public int $timeout = 60;

    public function __construct(public int $importId)
    {
    }

    public function handle(): void
    {
        $import = Import::query()->find($this->importId);

        if ($import === null || in_array($import->status, [Import::STATUS_COMPLETED, Import::STATUS_FAILED], true)) {
            return;
        }

        $import->update([
            'status' => Import::STATUS_PROCESSING,
            'started_at' => $import->started_at ?? now(),
            'error_message' => null,
            'failed_at' => null,
        ]);

        $stream = Storage::disk('local')->readStream($import->file_path);

        if (! is_resource($stream)) {
            throw new RuntimeException('No fue posible abrir el archivo de la importación.');
        }

        if (fgetcsv($stream) === false) {
            fclose($stream);
            throw new RuntimeException('El archivo CSV no contiene encabezados.');
        }

        $batchNumber = 1;
        $rowNumber = 1;
        $recordsInBatch = 0;
        $startRow = 2;

        while (fgetcsv($stream) !== false) {
            $rowNumber++;
            $recordsInBatch++;

            if ($recordsInBatch === self::BATCH_SIZE) {
                $this->createBatch($import, $batchNumber++, $startRow, $rowNumber, $recordsInBatch);
                $recordsInBatch = 0;
                $startRow = $rowNumber + 1;
            }
        }

        fclose($stream);

        if ($recordsInBatch > 0) {
            $this->createBatch($import, $batchNumber, $startRow, $rowNumber, $recordsInBatch);
        }

        $import->update(['total_records' => $rowNumber - 1]);

        $batchIds = $import->batches()
            ->where('status', ImportBatch::STATUS_PENDING)
            ->pluck('id')
            ->all();

        if ($batchIds === []) {
            $import->update(['status' => Import::STATUS_COMPLETED, 'completed_at' => now()]);
            $this->createNotification($import, 'completed', 'La importación terminó correctamente.');
            return;
        }

        foreach ($batchIds as $batchId) {
            ProcessImportBatchJob::dispatch($batchId);
        }
    }

    public function failed(Throwable $exception): void
    {
        Import::query()->whereKey($this->importId)->update([
            'status' => Import::STATUS_FAILED,
            'error_message' => $exception->getMessage(),
            'failed_at' => now(),
        ]);

        $import = Import::query()->find($this->importId);
        if ($import !== null) {
            $this->createNotification($import, 'failed', 'La importación falló definitivamente.');
        }
    }

    private function createBatch(Import $import, int $batchNumber, int $startRow, int $endRow, int $totalRecords): int
    {
        return ImportBatch::query()->updateOrCreate(
            ['import_id' => $import->id, 'batch_number' => $batchNumber],
            ['start_row' => $startRow, 'end_row' => $endRow, 'total_records' => $totalRecords]
        )->id;
    }

    private function createNotification(Import $import, string $type, string $message): void
    {
        ImportNotification::query()->firstOrCreate(
            ['import_id' => $import->id, 'type' => $type],
            [
                'message' => $message,
                'data' => [
                    'status' => $import->status,
                    'processed_records' => $import->processed_records,
                    'successful_records' => $import->successful_records,
                    'rejected_records' => $import->rejected_records,
                ],
            ]
        );
    }
}
