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
        $event = $eventId ? Event::query()->where('user_id', $userId)->whereKey($eventId)->first(['id', 'private']) : null;

        if (!$event) {
            return;
        }

        $recipientIds = EventShare::query()->where('event_id', $eventId)->pluck('user_id')->all();

        Event::where('user_id', $userId)
            ->where('id', $eventId)
            ->delete();

        DB::afterCommit(function () use ($userId, $recipientIds, $event): void {
            Cache::forget('countdown:upcoming');
            ModelCacheVersion::bump(Event::class);
            if (!$event->private) {
                ModelCacheVersion::bump(Event::PUBLIC_VERSION_KEY);
            }
            StateService::refreshUsersOrFlush(array_unique([$userId, ...$recipientIds]));
        });
    }
}
