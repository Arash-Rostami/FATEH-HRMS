<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EntryTextLength implements ValidationRule
{
    public function __construct(private readonly int $max) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (array) $value;
        $entries = array_is_list($value) ? array_column($value, 'value', 'key') : $value;

        $tooLong = collect($entries)->contains(
            fn ($text, $key): bool => mb_strlen((string) $key) > $this->max
                || (is_scalar($text) && mb_strlen((string) $text) > $this->max)
        );

        $tooLong && $fail('validation.max.string')->translate(['max' => $this->max]);
    }
}
