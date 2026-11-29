<?php

namespace App\Http\Requests;

use App\Rules\ValidRfc;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
    return $this->user()?->can('manage-suppliers') ?? false;
    }

    protected function prepareForValidation(): void
{
    if (is_string($this->input('rfc'))) {
        $this->merge([
            'rfc' => mb_strtoupper(trim($this->input('rfc')))
        ]);
    }
}

    public function rules(): array
    {
        $personType = $this->input('person_type');

        if (!is_string($personType)) {
            $personType = null;
        }

        return [
            'person_type' => [
                'required',
                'string',
                Rule::in(['individual', 'company']),
            ],

            'rfc' => [
                'required',
                'string',
                new ValidRfc($personType),
                Rule::unique('suppliers', 'rfc'),
            ],

            'full_name' => [
                'nullable',
                'required_if:person_type,individual',
                'prohibited_if:person_type,company',
                'string',
                'max:255',
            ],

            'business_name' => [
                'nullable',
                'required_if:person_type,company',
                'prohibited_if:person_type,individual',
                'string',
                'max:255',
            ],

            'legal_representative_name' => [
                'nullable',
                'required_if:person_type,company',
                'prohibited_if:person_type,individual',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('suppliers', 'email'),
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9+\s().-]{7,20}$/',
            ],

            'contract_start_date' => [
                'required',
                'date',
            ],

            'contract_end_date' => [
                'nullable',
                'date',
                'after_or_equal:contract_start_date',
            ],

            'contacts' => [
            'sometimes',
            'array',
            ],

            'contacts.*.name' => [
                'required',
                'string',
                'max:255',
            ],

            'contacts.*.email' => [
                'required',
                'email',
                'max:255',
            ],

            'contacts.*.phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\s().-]{7,20}$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'person_type.required' => 'El tipo de persona es obligatorio.',
            'person_type.in' => 'El tipo de persona debe ser individual o empresa.',

            'rfc.required' => 'El RFC es obligatorio.',
            'rfc.unique' => 'Este RFC ya está registrado.',

            'full_name.required_if' => 'El nombre completo es obligatorio para personas físicas.',
            'full_name.prohibited_if' => 'El nombre completo no corresponde a personas morales.',

            'business_name.required_if' => 'La razón social es obligatoria para personas morales.',
            'business_name.prohibited_if' => 'La razón social no corresponde a personas físicas.',

            'legal_representative_name.required_if' => 'El representante legal es obligatorio para personas morales.',
            'legal_representative_name.prohibited_if' => 'El representante legal no corresponde a personas físicas.',

            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Este correo ya está registrado.',

            'phone.regex' => 'El teléfono contiene caracteres o un formato no válido.',

            'contract_start_date.required' => 'La fecha de inicio del contrato es obligatoria.',
            'contract_end_date.after_or_equal' => 'La fecha final no puede ser anterior a la fecha de inicio.',

            'contacts.array' => 'Los contactos deben enviarse en una lista.',
            'contacts.*.name.required' => 'Cada contacto debe tener un nombre.',
            'contacts.*.email.email' => 'El correo de un contacto no es válido.',
            'contacts.*.phone.regex' => 'El teléfono de un contacto no tiene un formato válido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'person_type' => 'tipo de persona',
            'rfc' => 'RFC',
            'full_name' => 'nombre completo',
            'business_name' => 'razón social',
            'legal_representative_name' => 'representante legal',
            'email' => 'correo electrónico',
            'phone' => 'teléfono',
            'contract_start_date' => 'fecha de inicio',
            'contract_end_date' => 'fecha de finalización',
            'contacts.*.name' => 'nombre del contacto',
            'contacts.*.email' => 'correo del contacto',
            'contacts.*.phone' => 'teléfono del contacto',
        ];
    }
}