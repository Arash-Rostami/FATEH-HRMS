<?php

namespace App\Livewire\Dashboard\Channel\Actions;

use App\Models\ChannelMessage;
use Illuminate\Support\Facades\DB;

class FindFirstUnreadChannelMessageAction
{
    public function execute(int $channelId, int $userId): ?int
    {
        return $this->window($channelId, $userId)[0];
    }

    public function window(int $channelId, int $userId): array
    {
        $cursor = DB::table('channel_members')
            ->where('channel_id', $channelId)
            ->where('user_id', $userId)
            ->value('last_read_message_id');

        if ($cursor === null) {
            return [null, 0];
        }

        $row = ChannelMessage::withoutTrashed()
            ->where('channel_id', $channelId)
            ->where('id', '>', $cursor)
            ->selectRaw('MIN(CASE WHEN sender_id != ? THEN id END) AS first_id, COUNT(*) AS total', [$userId])
            ->first();

        return [$row?->first_id === null ? null : (int) $row->first_id, (int) ($row?->total ?? 0)];
    }
}
