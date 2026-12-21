<?php

namespace App\Livewire\Dashboard\Contact\Actions;

use App\Jobs\ReconcileNudgeJob;
use App\Models\Message;
use App\Models\User;
use App\Services\Menu\NudgeService;
use App\Services\Menu\StateService;
use App\Services\Messaging\PollDigestService;
use Illuminate\Support\Facades\DB;

class MarkMessagesAsReadAction
{
    public function execute(int $contactId, int $viewerId): int
    {
        $count = Message::withoutTrashed()
            ->where('sender_id', $contactId)
            ->where('recipient_id', $viewerId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($count > 0) {
            DB::afterCommit(function () use ($viewerId): void {
                try {
                    if (config('menu.targeted_state_flush')) {
                        StateService::refreshForSafely($viewerId);

                        return;
                    }

                    StateService::flush();
                } catch (\Throwable $e) {
                    try {
                        report($e);
                    } catch (\Throwable) {
                    }
                }
            });

            NudgeService::refreshBell();

            DB::afterCommit(function () use ($contactId, $viewerId) {
                PollDigestService::bump("dm:sv:{$contactId}");
                PollDigestService::bump("dm:sv:{$viewerId}");
                PollDigestService::bump(Message::pairVersionKey($contactId, $viewerId));
            });

            dispatch(new ReconcileNudgeJob('contacts-controller:nudge', User::class, $contactId))->afterCommit();
        }

        return $count;
    }
}
