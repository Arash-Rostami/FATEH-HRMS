<?php

namespace App\Rules;

use App\Enums\TaskStatus;
use App\Models\Task;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TaskDoneRequiresState implements ValidationRule
{
    public function __construct(
        private readonly mixed $state,
        private readonly ?Task $record,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== TaskStatus::Done->value || !empty($this->state)) {
            return;
        }

        if ($this->record && $this->record->status === TaskStatus::Done->value) {
            if (!empty($this->record->detail?->state)) {
                $fail(__('resources/task/strings.validation.done_state_locked'));
            }

            return;
        }

        $fail(__('resources/task/strings.validation.done_requires_state'));
    }
}
