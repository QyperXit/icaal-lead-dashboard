<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UkPostcode implements ValidationRule
{
    private const PATTERN = '/^[A-Z]{1,2}[0-9][A-Z0-9]? [0-9][A-Z]{2}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, $value)) {
            $fail('The :attribute must be a valid UK postcode, for example SO14 3JX.');
        }
    }
}
