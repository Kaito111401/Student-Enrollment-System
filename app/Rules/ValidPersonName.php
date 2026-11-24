<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pattern = "~\\A\\p{L}+(?:['.-]\\p{L}+)*\\.?(?: \\p{L}+(?:['.-]\\p{L}+)*\\.?)*\\z~u";

        if (! is_string($value) || preg_match($pattern, $value) !== 1) {
            $fail('The :attribute may only contain letters, single spaces, hyphens, apostrophes, and periods.');
        }
    }
}
