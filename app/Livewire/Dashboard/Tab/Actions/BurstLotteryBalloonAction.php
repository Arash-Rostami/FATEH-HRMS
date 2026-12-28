<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Feed;
use App\Models\User;
use App\Services\LotteryDraw;

class BurstLotteryBalloonAction
{
    public function __construct(private readonly LotteryDraw $draw) {}

    public function execute(int $feedId, User $runner, int $seen): array
    {
        return $this->draw->locked($feedId, $runner, function (Feed $feed) use ($runner, $seen): array {
            $pool = $this->draw->pool($feed);
            $lottery = $feed->lottery;
            $winners = $lottery['winners'] ?? [];

            if ($seen !== count($winners) || $pool->isEmpty()) {
                return $this->draw->state($feed, $pool);
            }

            $winner = $pool->get(random_int(0, $pool->count() - 1));

            $winners[] = [
                'user_id' => $winner->id,
                'name' => $winner->name,
                'avatar' => $winner->getProfileImageUrl() ?? $winner->getInitialsAvatarUrl(),
                'at' => now()->toDateTimeString(),
                'by' => $runner->id,
                'by_name' => $runner->name,
                'absent_at' => null,
            ];

            $this->draw->store($feed, [
                'winners' => $winners,
                'participants' => $lottery['participants'] ?? $pool->count(),
            ]);

            return $this->draw->state($feed, $pool->where('id', '!=', $winner->id));
        });
    }
}
