<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

trait HasFormIntake
{
    public function scopeListedFor(Builder $query, User $user): void
    {
        $query->whereNull('root_id')
            ->where(fn(Builder $q) => $q->where('is_template', false)->orWhere('user_id', $user->id));
    }

    public function scopePublished(Builder $query): void
    {
        $query->whereNull('root_id')->whereNotNull('live_id')->where('is_template', false);
    }

    public function scopeWithLiveTitle(Builder $query): void
    {
        $query->addSelect(['title' => self::query()->from('forms as published')
            ->select('published.title')
            ->whereColumn('published.id', 'forms.live_id')]);
    }

    public function scopeAvailableTo(Builder $query, User $user): void
    {
        $now = now();

        $query->addressedTo($user)
            ->whereNull('closed_at')
            ->where(fn(Builder $q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', $now))
            ->where(fn(Builder $q) => $q->whereNull('closes_at')->orWhere('closes_at', '>=', $now));
    }

    public function scopeAddressedTo(Builder $query, User $user): void
    {
        $department = $user->profile?->department_id;

        if (tenantOff('forms') || !$user->isVisibleOnBoard()) {
            $query->whereKey([]);

            return;
        }

        $query->whereNull('root_id')
            ->where('is_template', false)
            ->whereHas('live', fn(Builder $live) => $live->where(fn(Builder $q) => $q
                ->where('audience->all', true)
                ->orWhereJsonContains('audience->users', $user->id)
                ->when($department, fn(Builder $q) => $q->orWhereJsonContains('audience->departments', $department))));
    }

    public function submittedTotals(): Collection
    {
        return $this->submissions()->whereNotNull('submitted_at')->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    }

    public function allowsLateDate(int $userId, string $date): bool
    {
        return collect($this->history)->contains(fn(array $entry) => $entry['action'] === 'late_date'
            && $entry['for'] === $userId
            && $entry['date'] === $date);
    }
}
