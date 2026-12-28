<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Reaction;
use App\Services\ProjectTask\ToggleReplyReactionAction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ToggleReactionAction
{
    public function execute(int $feedId, string $emoji): void
    {
        abort_unless(in_array($emoji, ToggleReplyReactionAction::ALLOWED_EMOJI, true), 422);

        DB::transaction(function () use ($feedId, $emoji): void {
            $userId = Auth::id();
            $reaction = Reaction::where('feed_id', $feedId)->where('user_id', $userId)->first();

            if (!$reaction) {
                Reaction::create(['feed_id' => $feedId, 'user_id' => $userId, 'emoji' => $emoji]);
            } elseif ($reaction->emoji === $emoji) {
                $reaction->delete();
            } else {
                $reaction->update(['emoji' => $emoji]);
            }
        });
    }
}
