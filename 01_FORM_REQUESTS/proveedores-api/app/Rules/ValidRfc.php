<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidRfc implements ValidationRule
{
    private ?string $personType;

    public function __construct(?string $personType)
    {
        $this->personType = $personType;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $patterns = [
            'individual' => '/^[A-ZÑ&]{4}\d{6}[A-Z0-9]{3}$/u',
            'company' => '/^[A-ZÑ&]{3}\d{6}[A-Z0-9]{3}$/u',
        ];

        $pattern = $patterns[$this->personType] ?? null;

        if ($pattern === null || preg_match($pattern, $value) !== 1) {
            $fail('El RFC no tiene un formato válido para el tipo de persona seleccionado.');
        }
    }
}