<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A phone number: an optional plus, then 7 to 20 digits, spaces or hyphens, starting with a digit.
 */
class PhoneNumber implements ValidationRule
{
    public const PATTERN = '/^\+?[0-9][0-9 \-]{6,19}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(self::PATTERN, trim($value))) {
            $fail('أدخل رقم هاتف صحيحاً، مثل +963 11 123 4567.');
        }
    }
}
