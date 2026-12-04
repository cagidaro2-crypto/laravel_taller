<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ContactNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/\A[0-9]{7,20}\z/', $value)) {
            $fail('El teléfono debe contener entre 7 y 20 números, sin letras, espacios ni símbolos.');
        }
    }
}
