<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitSubmissionAction
{
    public function __construct(private readonly AnswerEngine $engine)
    {
    }

    public function execute(FormSubmission $draft, array $answers, int $lockVersion, int $revisionId, User $user): FormSubmission
    {
        try {
            [$sent, $before] = DB::transaction(function () use ($draft, $answers, $lockVersion, $revisionId, $user) {
                [$current, $root] = FillRules::lockEditable($draft, $user, $revisionId, true);

                $definition = $root->load('live:id,definition,settings')->live->definition;
                $settings = $root->live->settings ?? [];
                $before = $current->answers ?? [];
                $this->engine->assertRowLimit($definition, $answers);
                $clean = $this->engine->compute($definition, FillRules::hydrate($definition, $this->engine->normalize($definition, $answers), $before));

                if ($errors = $this->engine->errors($definition, $clean)) throw ValidationException::withMessages($errors);

                $date = $this->reportDate($current, $root, $settings, $clean);
                $approvers = $settings['approver_ids'] ?? [];
                $unique = $settings['unique_by'] ?? [];
                $series = $settings['series_by'] ?? [];

                $current->transition($approvers ? FormSubmissionStatus::Submitted : FormSubmissionStatus::Approved, [
                    'revision_id' => $revisionId,
                    'department_id' => $user->profile?->department_id,
                    'slot_key' => $unique ? 's:' . $this->hash($unique, $clean, $user, $date) : "u:{$current->id}",
                    'series_key' => $series ? $this->hash($series, $clean, $user, $date) : null,
                    'report_date' => $date,
                    'awaiting' => $approvers,
                    'answers' => $clean,
                    'submitted_at' => $current->submitted_at ?? now(),
                    'decided_at' => $approvers ? null : now(),
                ], $user, $lockVersion);

                return [$current, $before];
            });
        } catch (UniqueConstraintViolationException) {
            throw FillRules::fail('duplicate_report');
        }

        FillRules::purge($sent->id, $before, $sent->answers);

        return $sent;
    }

    private function reportDate(FormSubmission $current, Form $root, array $settings, array $answers): string
    {
        $field = $settings['date_field'] ?? null;
        $date = $field ? $answers[$field] : ($current->report_date ?? today())->toDateString();
        $late = $settings['late_days'] ?? null;

        if ($current->status === FormSubmissionStatus::Draft && $field && $late !== null
            && $date < today()->subDays($late)->toDateString()
            && !$root->allowsLateDate($current->user_id, $date)) {
            throw FillRules::fail('late', $field);
        }

        return $date;
    }

    private function hash(array $keys, array $answers, User $user, string $date): string
    {
        $values = [];

        foreach ($keys as $key) {
            $value = match ($key) {
                '@person' => $user->id,
                '@date' => $date,
                default => $answers[$key] ?? null,
            };

            if (is_array($value)) {
                $value = $value['id'] ?? $value;
                if (is_array($value)) sort($value);
            }

            $values[$key] = is_string($value) ? mb_strtolower($value) : $value;
        }

        ksort($values);

        return hash('sha256', json_encode($values));
    }
}
