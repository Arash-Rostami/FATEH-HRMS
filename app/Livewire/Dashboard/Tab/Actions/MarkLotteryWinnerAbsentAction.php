<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Feed;
use App\Models\User;
use App\Services\LotteryDraw;

class MarkLotteryWinnerAbsentAction
{
    public function __construct(private LotteryDraw $draw) {}

    public function execute(int $feedId, User $runner, int $winnerId): array
    {
        return $this->draw->locked($feedId, $runner, function (Feed $feed) use ($winnerId): array {
            $winners = array_map(
                fn (array $winner) => $winner['user_id'] === $winnerId && !$winner['absent_at']
                    ? [...$winner, 'absent_at' => now()->toDateTimeString()]
                    : $winner,
                $feed->lottery['winners'] ?? []
            );

            $this->draw->store($feed, ['winners' => $winners]);

            return $this->draw->state($feed, $this->draw->pool($feed));
        });
    }
}
