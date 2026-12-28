<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TaskMetaKeys implements ValidationRule
{
    public function __construct(private readonly array $stored) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (array) $value;
        $keys = array_is_list($value) ? array_column($value, 'key') : array_keys($value);

        foreach (array_diff(array_filter($keys, 'filled'), array_keys($this->stored)) as $key) {
            if (!preg_match('/^[a-z0-9_]+$/', (string) $key)) {
                $fail(__('resources/task/strings.validation.meta_key'));

                return;
            }
        }
    }
}
