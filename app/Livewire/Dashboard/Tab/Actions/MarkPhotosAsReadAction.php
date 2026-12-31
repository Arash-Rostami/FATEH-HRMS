<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Photo;
use App\Services\Menu\NudgeService;
use App\Services\Menu\StateService;
use Illuminate\Support\Facades\DB;

class MarkPhotosAsReadAction
{
    public function execute(int $userId): int
    {
        $count = Photo::markAllReadFor($userId);

        if ($count > 0) {
            DB::afterCommit(fn () => StateService::refreshUsersOrFlush([$userId]));
            NudgeService::refreshBell();
        }

        return $count;
    }
}
