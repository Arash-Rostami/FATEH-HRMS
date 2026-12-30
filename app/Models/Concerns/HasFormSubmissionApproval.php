<?php

namespace App\Models\Concerns;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Database\Eloquent\Builder;

trait HasFormSubmissionApproval
{
    public function scopeWaitingFor(Builder $query, User $user): void
    {
        if (!FormAccessPolicy::isEligible($user)) {
            $query->whereKey([]);

            return;
        }

        $query->where(fn(Builder $q) => $q
            ->where(fn(Builder $seat) => $seat
                ->where('status', FormSubmissionStatus::Submitted)
                ->where('user_id', '!=', $user->id)
                ->whereJsonContains('awaiting', $user->id))
            ->orWhere(fn(Builder $own) => $own
                ->where('status', FormSubmissionStatus::Returned)
                ->where('user_id', $user->id)
                ->whereIn('form_id', Form::query()->addressedTo($user)->select('id'))));
    }

    public function scopeWithoutUnsentCancelled(Builder $query): void
    {
        $query->where(fn(Builder $q) => $q
            ->where('status', '!=', FormSubmissionStatus::Cancelled)
            ->orWhereNotNull('submitted_at'));
    }

    public function scopeWithVacantSeat(Builder $query): void
    {
        $query->where('status', FormSubmissionStatus::Submitted)
            ->where(fn(Builder $q) => $q
                ->whereRaw('json_contains(awaiting, cast(user_id as char))')
                ->orWhereRaw('not json_contains(?, awaiting)', [User::getCachedActiveOptions()->keys()->toJson()]));
    }

    public function wasApprovedBy(int $userId): bool
    {
        foreach (array_reverse($this->history ?? []) as $entry) {
            if (in_array($entry['action'], ['submitted', 'returned'], true)) return false;
            if ($entry['by'] === $userId && in_array($entry['action'], ['approved_step', 'approved'], true)) return true;
        }

        return false;
    }

    public function stateParticipants(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', [
            $this->user_id,
            ...$this->getOriginal('awaiting') ?? [],
            ...$this->awaiting ?? [],
        ]))));
    }
}
