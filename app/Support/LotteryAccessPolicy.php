<?php

namespace App\Support;

use App\Models\Feed;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Support\Carbon;

final class LotteryAccessPolicy
{
    public static function canVote(Feed $feed): bool
    {
        $lottery = $feed->lotterySettings();

        return !$lottery || !self::isClosed($lottery);
    }

    public static function canRun(Feed $feed, ?User $user): bool
    {
        $lottery = $feed->lotterySettings();

        return $lottery
            && $user
            && $feed->active
            && in_array($user->id, $lottery['runners'] ?? [], true)
            && self::isClosed($lottery);
    }

    public static function canEditSettings(Feed $feed): bool
    {
        $lottery = $feed->lottery;

        return !$lottery || (!self::isClosed($lottery) && empty($lottery['winners']));
    }

    public static function blockedUserIds(Feed $feed): array
    {
        $editors = Permission::query()
            ->get(['user_id', 'is_super_admin', 'abilities', 'excluded_modules'])
            ->filter(fn (Permission $permission) => $permission->can('feed', 'view')
                || $permission->can('feed', 'create')
                || $permission->can('feed', 'update'))
            ->pluck('user_id')
            ->all();

        return array_values(array_unique([
            $feed->user_id,
            ...($feed->lottery['runners'] ?? []),
            ...$editors,
        ]));
    }

    private static function isClosed(array $lottery): bool
    {
        return !empty($lottery['closes_at']) && now()->gte(Carbon::parse($lottery['closes_at']));
    }
}
