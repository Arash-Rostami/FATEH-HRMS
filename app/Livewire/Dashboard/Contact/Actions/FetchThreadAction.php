<?php

namespace App\Livewire\Dashboard\Contact\Actions;

use App\Models\Message;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FetchThreadAction
{
    public function execute(int $me, int $peer, int $limit, ?int $beforeId = null): Collection
    {
        $direction = fn(int $senderId, int $recipientId) => Message::query()
            ->from(DB::raw('`messages` FORCE INDEX (`idx_sent_covering`)'))
            ->select(['id', 'sender_id', 'body', DB::raw('COALESCE(JSON_LENGTH(attachments), 0) as attachment_count'), 'is_edited', 'reply_to_id', 'created_at'])
            ->where('sender_id', $senderId)
            ->where('recipient_id', $recipientId)
            ->when($beforeId, fn($q) => $q->where('id', '<', $beforeId))
            ->latest('id')
            ->take($limit)
            ->get();

        return $direction($me, $peer)->merge($direction($peer, $me))
            ->sortByDesc('id')->take($limit)->sortBy('id')->values();
    }
}
