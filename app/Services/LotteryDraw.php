<?php

namespace App\Services;

use App\Models\Feed;
use App\Models\Poll;
use App\Models\User;
use App\Support\LotteryAccessPolicy;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LotteryDraw
{
    public function locked(int $feedId, User $runner, Closure $work): array
    {
        return DB::transaction(function () use ($feedId, $runner, $work): array {
            $feed = Feed::forViewer($runner)->lockForUpdate()->findOrFail($feedId);

            abort_unless(LotteryAccessPolicy::canRun($feed, $runner), 403);

            return $work($feed);
        });
    }

    public function pool(Feed $feed): Collection
    {
        $lottery = $feed->lottery;
        $options = $lottery['pool'] ?? [];
        $excluded = [
            ...LotteryAccessPolicy::blockedUserIds($feed),
            ...array_column($lottery['winners'] ?? [], 'user_id'),
        ];

        return User::query()
            ->visibleOnBoard()
            ->where('users.role', '!=', 'developer')
            ->whereIn('users.id', Poll::query()
                ->select('user_id')
                ->where('feed_id', $feed->id)
                ->when($options, fn ($query) => $query->whereIn('option_index', $options)))
            ->whereNotIn('users.id', $excluded)
            ->with('profile')
            ->get();
    }

    public function store(Feed $feed, array $changes): void
    {
        $feed->timestamps = false;
        $feed->lottery = [...$feed->lottery, ...$changes];
        $feed->saveQuietly();
    }

    public function state(Feed $feed, Collection $pool): array
    {
        $lottery = $feed->lottery;

        return [
            'winners' => array_map(
                static fn (array $winner): array => [
                    'id' => $winner['user_id'],
                    'name' => $winner['name'],
                    'avatar' => $winner['avatar'],
                    'absent' => (bool) $winner['absent_at'],
                ],
                $lottery['winners'] ?? [],
            ),
            'people' => $pool->sortBy('name')
                ->map(static fn (User $user): array => [
                    'name' => $user->name,
                    'avatar' => $user->getProfileImageUrl() ?? $user->getInitialsAvatarUrl(),
                ])
                ->values()
                ->all(),
            'planned' => $lottery['planned'] ?? null,
        ];
    }
}
