<?php

namespace App\Services\Messaging;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AttachmentViews
{
    public static function record(Model $message, int $index, int $userId): bool
    {
        return DB::transaction(function () use ($message, $index, $userId): bool {
            $attachments = $message::withoutTrashed()->lockForUpdate()->find($message->getKey())?->attachments;

            if (! isset($attachments[$index]) || isset($attachments[$index]['views'][(string) $userId])) {
                return false;
            }

            $attachments[$index]['views'][(string) $userId] = now()->toISOString();

            DB::table($message->getTable())->where('id', $message->getKey())->update([
                'attachments' => json_encode($attachments, JSON_UNESCAPED_UNICODE),
            ]);

            return true;
        });
    }
}
