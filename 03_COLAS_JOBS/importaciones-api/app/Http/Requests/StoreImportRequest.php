<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

class StoreImportRequest extends FormRequest
{
    private const CSV_HEADERS = ['sku', 'name', 'description', 'price', 'stock'];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv', 'max:10240'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('file') || ! $this->hasFile('file')) {
                return;
            }

            $handle = fopen($this->file('file')->getRealPath(), 'r');

            if ($handle === false) {
                $validator->errors()->add('file', 'No fue posible leer el archivo CSV.');

                return;
            }

            $headers = fgetcsv($handle);
            fclose($handle);

            if ($headers !== self::CSV_HEADERS) {
                $validator->errors()->add(
                    'file',
                    'El archivo CSV debe tener los encabezados: sku,name,description,price,stock.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Debe adjuntar un archivo CSV.',
            'file.file' => 'El archivo enviado no es válido.',
            'file.extensions' => 'El archivo debe tener extensión .csv.',
            'file.max' => 'El archivo CSV no puede superar los 10 MB.',
        ];
    }

    protected function failedValidation(ValidatorContract $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Los datos enviados no son válidos.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
