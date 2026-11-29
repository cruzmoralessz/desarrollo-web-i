<?php

namespace App\Jobs;

use App\Models\Import;
use App\Models\ImportBatch;
use App\Models\ImportNotification;
use App\Models\Product;
use App\Models\RejectedRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class ProcessImportBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const CSV_HEADERS = ['sku', 'name', 'description', 'price', 'stock'];

    public int $tries = 3;
    public int $backoff = 10;
    public int $timeout = 60;

    public function __construct(public int $batchId)
    {
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('import-batch-'.$this->batchId))
                ->releaseAfter(5)
                ->expireAfter(120),
        ];
    }

    public function handle(): void
    {
        $batch = ImportBatch::query()->with('import')->find($this->batchId);

        if ($batch === null || in_array($batch->status, [ImportBatch::STATUS_COMPLETED, ImportBatch::STATUS_FAILED], true)) {
            return;
        }

        $records = $this->readBatchRecords($batch, $batch->import);

        DB::transaction(function () use ($records): void {
            $batch = ImportBatch::query()->lockForUpdate()->findOrFail($this->batchId);

            if (in_array($batch->status, [ImportBatch::STATUS_COMPLETED, ImportBatch::STATUS_FAILED], true)) {
                return;
            }

            $import = Import::query()->lockForUpdate()->findOrFail($batch->import_id);
            $batch->update(['status' => ImportBatch::STATUS_PROCESSING, 'attempts' => $batch->attempts + 1, 'error_message' => null]);

            $successfulRecords = 0;
            $rejectedRecords = 0;

            foreach ($records as $record) {
                if ($this->processRecord($record, $import, $batch)) {
                    $successfulRecords++;
                } else {
                    $rejectedRecords++;
                }
            }

            $processedRecords = $successfulRecords + $rejectedRecords;
            $batch->update([
                'status' => ImportBatch::STATUS_COMPLETED,
                'processed_records' => $processedRecords,
                'successful_records' => $successfulRecords,
                'rejected_records' => $rejectedRecords,
            ]);
            $import->update([
                'processed_records' => $import->processed_records + $processedRecords,
                'successful_records' => $import->successful_records + $successfulRecords,
                'rejected_records' => $import->rejected_records + $rejectedRecords,
            ]);

            $hasActiveBatches = $import->batches()->whereIn('status', [ImportBatch::STATUS_PENDING, ImportBatch::STATUS_PROCESSING])->exists();
            $hasFailedBatches = $import->batches()->where('status', ImportBatch::STATUS_FAILED)->exists();

            if (! $hasActiveBatches && ! $hasFailedBatches) {
                $import->update(['status' => Import::STATUS_COMPLETED, 'completed_at' => now()]);
                ImportNotification::query()->firstOrCreate(
                    ['import_id' => $import->id, 'type' => 'completed'],
                    [
                        'message' => 'La importación terminó correctamente.',
                        'data' => [
                            'status' => Import::STATUS_COMPLETED,
                            'processed_records' => $import->processed_records,
                            'successful_records' => $import->successful_records,
                            'rejected_records' => $import->rejected_records,
                        ],
                    ]
                );
            }
        });
    }

    public function failed(Throwable $exception): void
    {
        $batch = ImportBatch::query()->find($this->batchId);
        if ($batch === null) {
            return;
        }

        DB::transaction(function () use ($batch, $exception): void {
            $batch = ImportBatch::query()->lockForUpdate()->findOrFail($batch->id);
            $import = Import::query()->lockForUpdate()->findOrFail($batch->import_id);
            $batch->update(['status' => ImportBatch::STATUS_FAILED, 'error_message' => $exception->getMessage()]);
            $import->update(['status' => Import::STATUS_FAILED, 'error_message' => $exception->getMessage(), 'failed_at' => now()]);
            ImportNotification::query()->firstOrCreate(
                ['import_id' => $import->id, 'type' => 'failed'],
                [
                    'message' => 'La importación falló definitivamente.',
                    'data' => ['status' => Import::STATUS_FAILED],
                ]
            );
        });
    }

    /** @return array<int, array{row_number: int, values: array<int, string|null>}> */
    private function readBatchRecords(ImportBatch $batch, Import $import): array
    {
        $stream = Storage::disk('local')->readStream($import->file_path);
        if (! is_resource($stream)) {
            throw new RuntimeException('No fue posible abrir el archivo de la importación.');
        }

        $records = [];
        $rowNumber = 0;
        while (($row = fgetcsv($stream)) !== false) {
            $rowNumber++;
            if ($rowNumber < $batch->start_row) {
                continue;
            }
            if ($rowNumber > $batch->end_row) {
                break;
            }
            $records[] = ['row_number' => $rowNumber, 'values' => $row];
        }
        fclose($stream);

        return $records;
    }

    /** @param array{row_number: int, values: array<int, string|null>} $record */
    private function processRecord(array $record, Import $import, ImportBatch $batch): bool
    {
        if (count($record['values']) !== count(self::CSV_HEADERS)) {
            $this->rejectRecord($record, $import, $batch, ['columns' => ['El número de columnas no coincide con los encabezados.']]);
            return false;
        }

        $data = array_combine(self::CSV_HEADERS, $record['values']);
        if ($data === false) {
            $this->rejectRecord($record, $import, $batch, ['columns' => ['No fue posible interpretar la fila.']]);
            return false;
        }
        $data = array_map(static fn (?string $value): ?string => $value === null ? null : trim($value), $data);
        $data['description'] = $data['description'] ?: null;
        $validator = Validator::make($data, [
            'sku' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ], [
            'sku.required' => 'El SKU es obligatorio.', 'name.required' => 'El nombre es obligatorio.',
            'price.required' => 'El precio es obligatorio.', 'price.numeric' => 'El precio debe ser numérico.', 'price.min' => 'El precio no puede ser negativo.',
            'stock.required' => 'El stock es obligatorio.', 'stock.integer' => 'El stock debe ser un número entero.', 'stock.min' => 'El stock no puede ser negativo.',
        ]);
        if ($validator->fails()) {
            $this->rejectRecord($record, $import, $batch, $validator->errors()->toArray());
            return false;
        }

        Product::query()->updateOrCreate(['sku' => $data['sku']], [
            'import_id' => $import->id, 'name' => $data['name'], 'description' => $data['description'],
            'price' => $data['price'], 'stock' => $data['stock'],
        ]);
        return true;
    }

    /** @param array{row_number: int, values: array<int, string|null>} $record @param array<string, array<int, string>> $errors */
    private function rejectRecord(array $record, Import $import, ImportBatch $batch, array $errors): void
    {
        RejectedRecord::query()->updateOrCreate(
            ['import_id' => $import->id, 'row_number' => $record['row_number']],
            ['import_batch_id' => $batch->id, 'original_data' => $record['values'], 'errors' => $errors]
        );
    }
}
