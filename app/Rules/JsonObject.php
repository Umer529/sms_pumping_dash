<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Passes when the value is blank or a JSON object ({"a":1}), not a scalar
 * or a list — the poller reads these blobs as key/value maps.
 */
class JsonObject implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (trim((string) $value) === '') {
            return;
        }

        $decoded = json_decode((string) $value, true);

        if (!is_array($decoded) || array_is_list($decoded)) {
            $fail('The :attribute must be a JSON object, e.g. {"X-Api-Key": "abc"}.');
        }
    }
}
