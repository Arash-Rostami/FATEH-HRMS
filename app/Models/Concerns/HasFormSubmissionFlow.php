<?php

namespace App\Models\Concerns;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait HasFormSubmissionFlow
{
    protected bool $inTransition = false;

    public static function lastSentId(int $userId, int $formId): int
    {
        return (int) static::query()->where('user_id', $userId)->where('form_id', $formId)->whereNotNull('submitted_at')->max('id');
    }

    public static function reason(string $reason): string
    {
        $reason = trim($reason);

        if ($reason === '') self::refuse('reason_required', 'reason');
        if (mb_strlen($reason) > 1000) self::refuse('reason_long', 'reason');

        return $reason;
    }

    public function transition(FormSubmissionStatus $to, array $changes, User $actor, int $lockVersion, ?string $note = null): self
    {
        return DB::transaction(function () use ($to, $changes, $actor, $lockVersion, $note) {
            if (tenantOff('forms')) self::refuse('not_allowed');

            $sends = in_array($to, [FormSubmissionStatus::Submitted, FormSubmissionStatus::Approved], true);
            $root = $sends && $this->exists && $this->status !== FormSubmissionStatus::Submitted ? $this->lockSendRoot() : null;
            $current =$this->exists ? static::query()->lockForUpdate()->findOrFail($this->getKey()) : null;

            if ($current && $current->lock_version !== $lockVersion) self::refuse('stale');

            $from = $current?->status;
            $allowed = match ($from) {
                null => [FormSubmissionStatus::Draft],
                FormSubmissionStatus::Draft => [
                    FormSubmissionStatus::Draft,
                    FormSubmissionStatus::Submitted,
                    FormSubmissionStatus::Approved,
                    FormSubmissionStatus::Cancelled,
                ],
                FormSubmissionStatus::Submitted => [
                    FormSubmissionStatus::Submitted,
                    FormSubmissionStatus::Approved,
                    FormSubmissionStatus::Returned,
                    FormSubmissionStatus::Cancelled,
                ],
                FormSubmissionStatus::Approved => [
                    FormSubmissionStatus::Returned,
                    FormSubmissionStatus::Cancelled,
                ],
                FormSubmissionStatus::Returned => [
                    FormSubmissionStatus::Returned,
                    FormSubmissionStatus::Submitted,
                    FormSubmissionStatus::Approved,
                    FormSubmissionStatus::Cancelled,
                ],
                default => [],
            };

            if (!in_array($to, $allowed, true)) self::refuse('transition');

            $note = self::guardMove($current, $to, $changes, $actor, $note, $root);
            $row = $current ?? $this;
            $edit = $from === $to && $to !== FormSubmissionStatus::Submitted;
            $action = $from === $to && $to === FormSubmissionStatus::Submitted ? 'approved_step' : $to->value;
            $entry = ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => $action, 'note' => $note];

            $row->inTransition = true;

            try {
                $row->fill([
                    ...$changes,
                    ...$current?->submitted_at ? ['submitted_at' => $current->submitted_at] : [],
                    'status' => $to,
                    'lock_version' => $current ? $lockVersion + 1 : 0,
                    'history' => $edit
                        ? $row->history
                        : [...$row->history ?? [], array_filter($entry, fn($value) => $value !== null)],
                ])->save();
            } finally {
                $row->inTransition = false;
            }

            return $this->setRawAttributes($row->getAttributes(), true);
        });
    }

    private function lockSendRoot(): Form
    {
        User::query()->whereKey($this->user_id)->lockForUpdate()->value('id');

        return Form::query()
            ->join('forms as live', 'live.id', '=', 'forms.live_id')
            ->sharedLock()
            ->findOrFail($this->form_id, ['forms.id', 'forms.live_id', 'live.settings']);
    }

    private static function guardMove(?self $current, FormSubmissionStatus $to, array $changes, User $actor, ?string $note, ?Form $root): ?string
    {
        $from = $current?->status;
        $returns = $to === FormSubmissionStatus::Returned && $from !== $to;
        $cancels = $to === FormSubmissionStatus::Cancelled;
        $approves = !$returns && !$cancels && $from === FormSubmissionStatus::Submitted;
        $fields = match (true) {
            $cancels => ['awaiting', 'slot_key'],
            $returns, $approves => ['awaiting', 'decided_at'],
            $from === null => ['form_id', 'revision_id', 'user_id', 'slot_key', 'answers', 'carry_state'],
            $from === $to => ['revision_id', 'answers', 'carry_state'],
            default => ['revision_id', 'department_id', 'slot_key', 'series_key', 'report_date', 'awaiting', 'answers', 'submitted_at', 'decided_at'],
        };

        if (array_diff_key($changes, array_flip($fields))) self::refuse('transition');

        $seats = $current?->awaiting ?? [];
        $left = array_key_exists('awaiting', $changes) ? $changes['awaiting'] ?? [] : $seats;
        $sends = in_array($to, [FormSubmissionStatus::Submitted, FormSubmissionStatus::Approved], true);

        if ($sends && ($to === FormSubmissionStatus::Approved) === (bool) $left) self::refuse('transition');

        if ($sends && !$approves && (!$root
            || $root->id !== (int) $current->form_id
            || (int) ($changes['revision_id'] ?? $current->revision_id) !== (int) $root->live_id
            || $left !== ($root->settings['approver_ids'] ?? []))) {
            self::refuse('transition');
        }

        $own = (int) ($current?->user_id ?? $changes['user_id'] ?? 0) === $actor->id;

        if ($cancels && $from === FormSubmissionStatus::Draft && $own) return $note;

        if ($approves) {
            $removed = array_diff($seats, $left);
            $others = array_diff($removed, [$actor->id]);

            if (!FormAccessPolicy::canDecide($current, $actor)
                || !$removed
                || array_diff($left, $seats)
                || ($others && array_diff($others, FormAccessPolicy::clearableSeats($current, $actor)))) {
                self::refuse('not_allowed');
            }

            return $note;
        }

        if ($returns || $cancels) {
            $may = $returns
                ? FormAccessPolicy::canReturn($current, $actor) || FormAccessPolicy::canReopen($current, $actor)
                : FormAccessPolicy::canCancel($current, $actor);

            if (!$may || $left) self::refuse('not_allowed');

            return self::reason((string) $note);
        }

        if (!$own || ($from === FormSubmissionStatus::Returned && !FormAccessPolicy::canResubmit($current, $actor))) {
            self::refuse('not_allowed');
        }

        return $note;
    }

    private static function refuse(string $error, string $key = 'form'): never
    {
        throw ValidationException::withMessages([$key => __("resources/form/strings.errors.{$error}")]);
    }
}
