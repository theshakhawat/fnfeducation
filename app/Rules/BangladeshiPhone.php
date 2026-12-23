<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Bangladeshi mobile number of exactly 11 digits, e.g. 01712345678:
 * "01", an operator digit from 3 to 9, then eight more digits.
 */
class BangladeshiPhone implements ValidationRule
{
    public const PATTERN = '/^01[3-9][0-9]{8}$/';

    /**
     * Removes the spaces and dashes people type, so "01712-345678" becomes "01712345678".
     */
    public static function clean(mixed $value): string
    {
        return preg_replace('/[\s\-]/', '', (string) $value) ?? '';
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('Enter an 11-digit Bangladeshi mobile number, e.g. 01712345678.');
        }
    }
}
