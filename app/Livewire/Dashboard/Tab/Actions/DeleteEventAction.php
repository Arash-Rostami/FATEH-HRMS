<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Event;
use App\Models\EventShare;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Menu\StateService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DeleteEventAction
{
    public function execute(?int $eventId, int $userId): void
    {
        if (!$eventId
            || !Event::query()->where('user_id', $userId)->where('id', $eventId)->exists()
        ) {
            return;
        }

        $recipientIds = EventShare::query()->where('event_id', $eventId)->pluck('user_id')->all();

        Event::where('user_id', $userId)
            ->where('id', $eventId)
            ->delete();

        DB::afterCommit(function () use ($userId, $recipientIds): void {
            Cache::forget('countdown:active');
            ModelCacheVersion::bump(Event::class);
            StateService::refreshUsersOrFlush(array_unique([$userId, ...$recipientIds]));
        });
    }
}
