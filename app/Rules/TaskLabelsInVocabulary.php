<?php

namespace App\Rules;

use App\Models\Project;
use App\Models\Task;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\ValidationException;

class TaskLabelsInVocabulary implements ValidationRule
{
    public function __construct(
        private readonly mixed $projectId,
        private readonly ?Task $record,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $projectId = $this->projectId ?: $this->record?->project_id;
        $project = $projectId ? Project::find($projectId, ['id', 'settings']) : null;
        $old = (int) $projectId === (int) $this->record?->project_id ? ($this->record?->labels ?? []) : [];

        try {
            $project?->charter()->assertLabels($value ?? [], $old, 'labels');
        } catch (ValidationException $e) {
            $fail($e->errors()['labels'][0]);
        }
    }
}
