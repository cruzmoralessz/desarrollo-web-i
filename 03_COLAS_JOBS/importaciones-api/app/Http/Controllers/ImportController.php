<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImportRequest;
use App\Jobs\PrepareImportJob;
use App\Models\Import;
use App\Models\ImportBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function retry(string $uuid): JsonResponse
    {
        $result = DB::transaction(function () use ($uuid): array {
            $import = Import::query()->where('uuid', $uuid)->lockForUpdate()->first();

            if ($import === null) {
                return ['status' => 'not_found'];
            }

            if ($import->status !== Import::STATUS_FAILED) {
                return ['status' => 'not_failed'];
            }

            $import->batches()
                ->where('status', ImportBatch::STATUS_FAILED)
                ->update([
                    'status' => ImportBatch::STATUS_PENDING,
                    'attempts' => 0,
                    'error_message' => null,
                ]);
            $import->update([
                'status' => Import::STATUS_PENDING,
                'error_message' => null,
                'failed_at' => null,
            ]);

            return ['status' => 'ready', 'import_id' => $import->id];
        });

        if ($result['status'] === 'not_found') {
            return response()->json(['message' => 'No se encontró la importación solicitada.'], 404);
        }

        if ($result['status'] === 'not_failed') {
            return response()->json(['message' => 'Solo se pueden reintentar importaciones fallidas.'], 409);
        }

        PrepareImportJob::dispatch($result['import_id']);

        return response()->json([
            'message' => 'La importación fallida fue preparada para reintento.',
            'import_id' => $uuid,
        ], 202);
    }

    public function rejected(string $uuid): StreamedResponse|JsonResponse
    {
        $import = Import::query()->where('uuid', $uuid)->first();

        if ($import === null) {
            return response()->json(['message' => 'No se encontró la importación solicitada.'], 404);
        }

        if (! $import->rejectedRecords()->exists()) {
            return response()->json(['message' => 'La importación no contiene registros rechazados.'], 404);
        }

        return response()->streamDownload(function () use ($import): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['numero_fila', 'sku', 'datos_originales', 'errores']);

            foreach ($import->rejectedRecords()->orderBy('row_number')->cursor() as $record) {
                $data = $record->original_data;
                fputcsv($output, [
                    $record->row_number,
                    $data[0] ?? '',
                    json_encode($data, JSON_UNESCAPED_UNICODE),
                    json_encode($record->errors, JSON_UNESCAPED_UNICODE),
                ]);
            }

            fclose($output);
        }, 'importacion-'.$import->uuid.'-rechazados.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function notifications(string $uuid): JsonResponse
    {
        $import = Import::query()->where('uuid', $uuid)->first();

        if ($import === null) {
            return response()->json(['message' => 'No se encontró la importación solicitada.'], 404);
        }

        return response()->json([
            'uuid' => $import->uuid,
            'notifications' => $import->notifications()
                ->latest()
                ->get(['id', 'type', 'message', 'data', 'read_at', 'created_at']),
        ]);
    }

    public function show(string $uuid): JsonResponse
    {
        $import = Import::query()->where('uuid', $uuid)->first();

        if ($import === null) {
            return response()->json([
                'message' => 'No se encontró la importación solicitada.',
            ], 404);
        }

        return response()->json([
            'uuid' => $import->uuid,
            'status' => $import->status,
            'total_records' => $import->total_records,
            'processed_records' => $import->processed_records,
            'successful_products' => $import->successful_records,
            'rejected_records' => $import->rejected_records,
            'progress_percentage' => $import->progressPercentage(),
        ]);
    }

    public function store(StoreImportRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $path = $file->store('imports/originals', 'local');

        $import = Import::query()->create([
            'uuid' => (string) Str::uuid(),
            'original_file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'status' => Import::STATUS_PENDING,
        ]);

        PrepareImportJob::dispatch($import->id);

        return response()->json([
            'message' => 'Archivo recibido, importación registrada y procesamiento encolado.',
            'import_id' => $import->uuid,
            'status' => $import->status,
        ], 202);
    }
}
