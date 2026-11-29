<?php

namespace Tests\Feature;

use App\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ImportUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_csv_is_stored_and_registered_as_pending(): void
    {
        Storage::fake('local');
        Queue::fake();

        $file = UploadedFile::fake()->createWithContent(
            'products.csv',
            "sku,name,description,price,stock\nSKU-001,Mouse,Mouse optico,25.50,10\n"
        );

        $response = $this->post('/api/imports', ['file' => $file]);

        $response->assertAccepted()
            ->assertJsonPath('status', Import::STATUS_PENDING)
            ->assertJsonStructure(['message', 'import_id', 'status']);

        $import = Import::query()->firstOrFail();

        $this->assertTrue(Str::isUuid($import->uuid));
        $this->assertSame('products.csv', $import->original_file_name);
        $this->assertSame(Import::STATUS_PENDING, $import->status);
        Storage::disk('local')->assertExists($import->file_path);
        Queue::assertPushed(\App\Jobs\PrepareImportJob::class, function ($job) use ($import): bool {
            return $job->importId === $import->id;
        });
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_a_file_without_csv_extension_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'products.txt',
            "sku,name,description,price,stock\nSKU-001,Mouse,Mouse optico,25.50,10\n"
        );

        $response = $this->post('/api/imports', ['file' => $file]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('imports', 0);
    }

    public function test_a_csv_with_incorrect_headers_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'products.csv',
            "sku,name,price,stock\nSKU-001,Mouse,25.50,10\n"
        );

        $response = $this->post('/api/imports', ['file' => $file]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('file')
            ->assertJsonPath('errors.file.0', 'El archivo CSV debe tener los encabezados: sku,name,description,price,stock.');
        $this->assertDatabaseCount('imports', 0);
    }
}
