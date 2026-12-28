<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Models\Feed;
use App\Models\Poll;
use App\Support\LotteryAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VotePollAction
{
    public function execute(int $feedId, int $optionIndex): bool
    {
        return DB::transaction(function () use ($feedId, $optionIndex): bool {
            $feed = Feed::forViewer()->lockForUpdate()->find($feedId);

            if (!$feed) return true;

            if (!LotteryAccessPolicy::canVote($feed)) return false;

            if ($optionIndex < 0 || $optionIndex >= count($feed->pollChoices())) return true;

            $userId = Auth::id();
            $votes = fn () => Poll::query()->where('feed_id', $feedId)->where('user_id', $userId);

            if ($feed->pollSettings()['mode'] === 'multiple') {
                if ($existing = $votes()->where('option_index', $optionIndex)->first()) {
                    $existing->delete();

                    return true;
                }
            } elseif (($current = $votes()->value('option_index')) !== null) {
                $votes()->delete();

                if ((int) $current === $optionIndex) return true;
            }

            Poll::create(['feed_id' => $feedId, 'user_id' => $userId, 'option_index' => $optionIndex]);

            return true;
        });
    }
}