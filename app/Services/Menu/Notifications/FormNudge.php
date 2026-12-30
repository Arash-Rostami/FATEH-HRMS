<?php

namespace App\Services\Menu\Notifications;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Menu\Contracts\MenuNudge;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class FormNudge implements MenuNudge
{
    public function body($subject, User $user): string
    {
        $form = e($subject->loadMissing('revision:id,title')->revision->title);

        return match ($subject->status) {
            FormSubmissionStatus::Submitted => "گزارشی از فرم «{$form}» منتظر تأیید شماست.",
            FormSubmissionStatus::Returned => "گزارش شما از فرم «{$form}» برگشت خورد. دلیل را ببینید و دوباره ثبت کنید.",
            FormSubmissionStatus::Cancelled => "گزارش شما از فرم «{$form}» لغو شد.",
            default => "گزارش شما از فرم «{$form}» تأیید شد.",
        };
    }

    public function for($subject): Collection
    {
        $ids = match ($subject->status) {
            FormSubmissionStatus::Submitted => array_diff($subject->awaiting ?? [], [$subject->user_id]),
            FormSubmissionStatus::Draft => [],
            default => [$subject->user_id],
        };
        $ids = array_diff($ids, [Arr::last($subject->history ?? [])['by'] ?? null]);

        return $ids ? User::query()->visibleOnBoard()->whereKey($ids)->get() : collect();
    }

    public function getKey(): string
    {
        return FormSubmission::NUDGE_KEY;
    }

    public function badgeSuppressesCreate(): bool
    {
        return false;
    }

    public function refresh(): bool
    {
        return true;
    }

    public function show($subject, User $user): bool
    {
        return true;
    }

    public function stage($subject): int
    {
        return (int) array_key_last(Arr::where($subject->history ?? [], fn(array $entry) => $entry['action'] !== 'approved_step'));
    }

    public function title($subject, User $user): string
    {
        return match ($subject->status) {
            FormSubmissionStatus::Submitted => 'گزارشی منتظر تأیید شماست',
            FormSubmissionStatus::Returned => 'گزارش شما برگشت خورد',
            FormSubmissionStatus::Cancelled => 'گزارش شما لغو شد',
            default => 'گزارش شما تأیید شد',
        };
    }

    public function triggers(): array
    {
        return [
            [
                'class' => FormSubmission::class,
                'on' => ['updated'],
                'subject' => fn(FormSubmission $submission) => $submission->wasChanged(['status', 'awaiting']) ? $submission : null,
            ],
        ];
    }

    public function url($subject): ?string
    {
        return $subject->status === FormSubmissionStatus::Cancelled ? null : route('forms', ['open' => $subject->getKey()]);
    }
}
