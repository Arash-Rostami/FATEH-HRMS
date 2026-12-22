<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Support\Collection;

trait HasReachableUnread
{
    public static function hasReachableUnreadFor(int $userId): bool
    {
        $ids = static::unreadItemIds($userId);
        $user = auth()->id() === $userId ? auth()->user() : User::with('profile')->find($userId);

        if ($ids->isEmpty() || $user === null) {
            return false;
        }

        $pinId = static::cachedPins($user->profile?->department_id)->first()?->id;

        return static::forViewer($user)
            ->whereIn('id', $ids)
            ->where(fn ($q) => $q->notPinned()->when($pinId, fn ($p) => $p->orWhere('id', $pinId)))
            ->exists();
    }

    public static function unreadPageFor(?User $user, int $perPage = 3, int $maxPages = 10, ?Collection $ids = null): int
    {
        if ($user === null) {
            return 1;
        }

        $ids ??= static::unreadItemIds($user->id);

        if ($ids->isEmpty()) {
            return 1;
        }

        $oldest = static::forViewer($user)->notPinned()->whereIn('id', $ids)->min('created_at');

        if ($oldest === null) {
            return 1;
        }

        $rank = static::forViewer($user)->notPinned()->where('created_at', '>=', $oldest)->count();

        return max(1, min($maxPages, (int) ceil($rank / $perPage)));
    }

    public static function unreadItemIds(int $userId, ?array $only = null): Collection
    {
        $ids = static::nudgeQuery($userId)
            ->whereNull('read_at')
            ->where('created_at', '>=', now()->subDays(static::FRESHNESS_DAYS))
            ->when($only !== null, fn ($q) => $q->whereIn('data->item_id', array_map('strval', $only)))
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(data, '$.item_id')) AS item_id")
            ->pluck('item_id')
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return $ids;
        }

        return static::whereIn('id', $ids)
            ->where('created_at', '>', now()->subDays(static::FRESHNESS_DAYS))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }
}
