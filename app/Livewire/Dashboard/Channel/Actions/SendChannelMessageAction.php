<?php

namespace App\Livewire\Dashboard\Channel\Actions;

use App\Livewire\Dashboard\Channel\Forms\ChannelMessageComposerForm;
use App\Models\Channel;
use App\Models\ChannelMessage;
use App\Services\Messaging\Concerns\ResolvesClientId;
use App\Traits\CleansAttachedFiles;
use App\Traits\StoresAttachedFiles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SendChannelMessageAction
{
    use CleansAttachedFiles, ResolvesClientId, StoresAttachedFiles;


    public function execute(ChannelMessageComposerForm $form, int $channelId): ChannelMessage
    {
        abort_unless(auth()->user()?->isActive(), 403);

        $form->validate();

        return $this->create((int) auth()->id(), $channelId, $form->body, $form->replyToId, $form->attachments);
    }

    public function create(int $senderId, int $channelId, string $body, ?int $replyToId, array $files = [], bool $strictReply = false, ?string $clientId = null): ChannelMessage
    {
        if ($clientId !== null && $existing = $this->existingByClientId($senderId, $channelId, $body, $clientId)) {
            return $existing;
        }

        $channel = Channel::withoutTrashed()
            ->whereKey($channelId)
            ->writableBy($senderId)
            ->first();

        $this->ensureMember($channel);

        $resolvedReplyId = $this->resolveReplyToId($replyToId, $channelId);

        if ($strictReply && $replyToId !== null && $resolvedReplyId === null) {
            throw ValidationException::withMessages(['reply_to_id' => 'The message to reply to is not available in this channel.']);
        }

        try {
            return DB::transaction(function () use ($body, $resolvedReplyId, $files, $channel, $channelId, $senderId, $clientId) {
                $message = ChannelMessage::create([
                    'channel_id'  => $channelId,
                    'sender_id'   => $senderId,
                    'body'        => trim($body),
                    'attachments' => null,
                    'reply_to_id' => $resolvedReplyId,
                ] + ($clientId !== null ? ['client_id' => $clientId] : []));

                $attachments = $this->storeAttachments($files, $channelId, $message->id);

                if ($attachments) {
                    $message->update(['attachments' => $attachments]);
                }

                $channel->memberUsers()->newPivotStatementForId($senderId)
                    ->update(['last_read_message_id' => $message->id, 'updated_at' => now()]);

                return $message;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($clientId !== null && $existing = $this->existingByClientId($senderId, $channelId, $body, $clientId)) {
                return $existing;
            }

            throw $e;
        }
    }

    private function existingByClientId(int $senderId, int $channelId, string $body, string $clientId): ?ChannelMessage
    {
        return $this->resolveClientId(ChannelMessage::class, 'channel_id', $senderId, $channelId, $body, $clientId);
    }

    private function ensureMember(?Channel $channel): void
    {
        abort_unless($channel, 403, 'امکان ارسال پیام در این گروه را ندارید.');
    }

    private function resolveReplyToId(?int $replyToId, int $channelId): ?int
    {
        if (!$replyToId) {
            return null;
        }

        $isValidContext = ChannelMessage::withoutTrashed()
            ->where('id', $replyToId)
            ->where('channel_id', $channelId)
            ->exists();

        return $isValidContext ? $replyToId : null;
    }

    private function storeAttachments(array $attachments, int $channelId, int $messageId): array
    {
        $stored = [];

        try {
            foreach ($attachments as $file) {
                $stored[] = static::storeAttachment(
                    $file,
                    "channel_messages/{$channelId}/{$messageId}",
                    fn($f) => time() . '_' . Str::random(10) . '.' . $f->extension()
                );
            }
        } catch (\Throwable $e) {
            static::deleteStoredFiles($stored);

            throw $e;
        }

        return $stored;
    }
}