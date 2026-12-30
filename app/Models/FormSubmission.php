<?php

namespace App\Models;

use App\Enums\FormSubmissionStatus;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasFormSubmissionHooks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FormSubmission extends Model
{
    use HasUser,
        HasFormSubmissionHooks;

    protected $fillable = [
        'form_id',
        'revision_id',
        'user_id',
        'department_id',
        'status',
        'slot_key',
        'series_key',
        'report_date',
        'awaiting',
        'answers',
        'history',
        'lock_version',
        'submitted_at',
        'decided_at',
    ];

    public function transition(FormSubmissionStatus $to, array $changes, User $actor, int $lockVersion, ?string $note = null): self
    {
        return DB::transaction(function () use ($to, $changes, $actor, $lockVersion, $note) {
            if (tenantOff('forms')) $this->refuse('not_allowed');

            $current = $this->exists ? static::query()->lockForUpdate()->findOrFail($this->getKey()) : null;

            if ($current && $current->lock_version !== $lockVersion) $this->refuse('stale');

            $allowed = match ($current?->status) {
                null => [FormSubmissionStatus::Draft],
                FormSubmissionStatus::Draft => [
                    FormSubmissionStatus::Draft,
                    FormSubmissionStatus::Submitted,
                    FormSubmissionStatus::Approved,
                    FormSubmissionStatus::Cancelled,
                ],
                default => [],
            };

            if (!in_array($to, $allowed, true)) $this->refuse('transition');

            $row = $current ?? $this;
            $entry = ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => $to->value, 'note' => $note];

            $row->fill([
                ...$changes,
                'status' => $to,
                'lock_version' => $current ? $lockVersion + 1 : 0,
                'history' => $to === FormSubmissionStatus::Draft && $current
                    ? $row->history
                    : [...$row->history ?? [], array_filter($entry, fn($value) => $value !== null)],
            ])->save();

            return $this->setRawAttributes($row->getAttributes(), true);
        });
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'revision_id');
    }

    private function refuse(string $error): never
    {
        throw ValidationException::withMessages(['form' => __("resources/form/strings.errors.{$error}")]);
    }

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status' => FormSubmissionStatus::class,
            'report_date' => 'date',
            'awaiting' => 'array',
            'answers' => 'array',
            'history' => 'array',
            'lock_version' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
