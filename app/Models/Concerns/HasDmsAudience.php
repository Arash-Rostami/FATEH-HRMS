<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

trait HasDmsAudience
{
    public static function hasPendingFor(int $userId): bool
    {
        [$sign, $read] = static::pendingCounts($userId);

        return $sign > 0 || $read > 0;
    }

    public static function needsReadCount(int $userId, ?string $dept = null): int
    {
        return static::visibleTo($userId, $dept)
            ->whereHas('reads', fn(Builder $q) => $q->where('user_id', $userId)->where('read', true)->where('read_count', 0))
            ->count();
    }

    public static function needsSignCount(int $userId, ?string $dept = null): int
    {
        return static::visibleTo($userId, $dept)
            ->whereDoesntHave('reads', fn(Builder $q) => $q->where('user_id', $userId)->where('read', true))
            ->count();
    }

    public static function pendingCount(int $userId): int
    {
        return array_sum(static::pendingCounts($userId));
    }

    public function pendingRecipients(): Collection
    {
        if ($this->status !== 'live') {
            return new Collection();
        }

        $readsByUser = $this->readsBySignedUser();
        $signedIds = $readsByUser->filter(fn($r) => !$r->contains(fn($x) => (int)$x->read_count === 0))->keys()->all();

        $owners = collect($this->owners ?? []);

        if ($owners->contains('ALL')) {
            $users = User::visibleOnBoard()->whereNotIn('id', $signedIds)->get();
        } else {
            $users = User::visibleOnBoard()
                ->whereNotIn('id', $signedIds)
                ->whereHas('profile', fn(Builder $q) => $q->whereIn('department_id', $owners->all()))
                ->get();

            $explicit = collect($this->users ?? [])->filter()->map(fn($i) => (int)$i)->all();

            if (!empty($explicit)) {
                $users = $users->merge(
                    User::visibleOnBoard()->whereNotIn('id', $signedIds)->whereIn('id', $explicit)->get()
                );
            }
        }

        return $users->unique('id')->values();
    }

    public function requiresReadFor(int $userId): bool
    {
        return $this->reads()->where('user_id', $userId)->where('read', true)->where('read_count', 0)->exists();
    }

    public function requiresSignFor(int $userId): bool
    {
        return !$this->reads()->where('user_id', $userId)->where('read', true)->exists();
    }

    public function signedUserIds(): array
    {
        return $this->readsBySignedUser()->keys()->all();
    }

    private function readsBySignedUser(): Collection
    {
        return $this->reads()->where('read', true)->get(['user_id', 'read_count'])->groupBy('user_id');
    }

    public function scopeVisibleToUser($query)
    {
        return $query->where('status', 'live')
            ->where(function ($query) {
                $query
                    ->whereJsonContains('owners', 'ALL')
                    ->orWhereJsonContains('owners', auth()->user()?->profile?->department_id)
                    ->orWhereJsonContains('users', (string)auth()->id())
                    ->orWhereJsonContains('users', auth()->id());
            });
    }

    public static function visibleTo(int $userId, ?string $dept = null): Builder
    {
        $dept ??= User::with('profile')->find($userId)?->profile?->department_id;

        return static::query()->where('status', 'live')
            ->where(function (Builder $query) use ($userId, $dept) {
                $query
                    ->whereJsonContains('owners', 'ALL')
                    ->orWhereJsonContains('owners', $dept)
                    ->orWhereJsonContains('users', (string)$userId)
                    ->orWhereJsonContains('users', $userId);
            });
    }
}
