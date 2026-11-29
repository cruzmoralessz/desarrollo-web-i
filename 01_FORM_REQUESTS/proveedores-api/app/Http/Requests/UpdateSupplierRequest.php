<?php

namespace App\Http\Requests;

use App\Models\Supplier;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends StoreSupplierRequest
{
    public function authorize(): bool
    {
    return $this->user()?->can('manage-suppliers') ?? false;
    }

    public function rules(): array
    {
        // Recuperamos el proveedor que se está actualizando.
        $supplier = $this->route('supplier');

        $supplierId = $supplier instanceof Supplier
            ? $supplier->id
            : $supplier;

        // Reutilizamos las validaciones del registro.
        $rules = parent::rules();

        // Permitimos conservar el RFC del mismo proveedor.
        $rules['rfc'] = [
            'required',
            'string',
            new \App\Rules\ValidRfc(
                $this->input('person_type')
            ),
            Rule::unique('suppliers', 'rfc')->ignore($supplierId),
        ];

        // Permitimos conservar su correo actual.
        $rules['email'] = [
            'required',
            'email',
            'max:255',
            Rule::unique('suppliers', 'email')->ignore($supplierId),
        ];

        return $rules;
    }
}