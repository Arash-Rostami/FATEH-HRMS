<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Feed;
use App\Services\Menu\NudgeService;
use App\Services\Menu\StateService;
use Illuminate\Support\Facades\DB;

class MarkFeedsAsReadAction
{
    public function execute(int $userId): int
    {
        $count = Feed::markAllReadFor($userId);

        if ($count > 0) {
            DB::afterCommit(fn () => StateService::refreshUsersOrFlush([$userId]));
            NudgeService::refreshBell();
        }

        return $count;
    }
}
