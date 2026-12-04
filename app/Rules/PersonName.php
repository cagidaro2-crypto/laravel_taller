<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match("/\A(?=.*\p{L})[\p{L}\p{M} '\x{2019}-]+\z/u", $value)) {
            $fail('El nombre solo puede contener letras, espacios, tildes, guiones y apóstrofes.');
        }
    }
}
