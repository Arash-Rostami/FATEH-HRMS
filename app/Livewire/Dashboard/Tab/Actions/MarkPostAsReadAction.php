<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Post;
use App\Services\Menu\NudgeService;
use App\Services\Menu\StateService;
use Illuminate\Support\Facades\DB;

class MarkPostAsReadAction
{
    public function execute(int $postId, int $userId): int
    {
        $count = Post::markReadFor($postId, $userId);

        if ($count > 0) {
            DB::afterCommit(fn () => StateService::refreshUsersOrFlush([$userId]));
            NudgeService::refreshBell();
        }

        return $count;
    }
}
