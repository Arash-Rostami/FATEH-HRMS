<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Feed;
use App\Models\User;
use App\Services\LotteryDraw;

class OpenLotteryDrawAction
{
    public function __construct(private LotteryDraw $draw) {}

    public function execute(int $feedId, User $runner): array
    {
        return $this->draw->locked($feedId, $runner, function (Feed $feed): array {
            $pool = $this->draw->pool($feed);

            if (!isset($feed->lottery['participants'])) {
                $this->draw->store($feed, ['participants' => $pool->count()]);
            }

            return $this->draw->state($feed, $pool);
        });
    }
}
