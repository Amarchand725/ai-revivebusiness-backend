<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ValidateModelRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $models = config('attachments.models', []);

        if (! is_string($value) || ! array_key_exists($value, $models)) {
            $fail('The selected model type is not supported for attachments.');
        }
    }
}
