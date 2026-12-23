<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A link admins can put on the website: a page path on this site ("/about",
 * "/#contact") or a full http(s) address. Blocks "javascript:" and similar.
 */
class SafeLink implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;

        $isSitePath = str_starts_with($value, '/') && ! str_starts_with($value, '//') && ! preg_match('/\s/', $value);
        $isWebAddress = preg_match('#^https?://#i', $value) === 1 && filter_var($value, FILTER_VALIDATE_URL) !== false;

        if (! $isSitePath && ! $isWebAddress) {
            $fail('Enter a page path starting with / (e.g. /about) or a full link starting with https://');
        }
    }
}
