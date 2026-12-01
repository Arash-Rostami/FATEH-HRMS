<?php

namespace App\Livewire\Dashboard\Contact\Actions;

use App\Livewire\Dashboard\Contact\Forms\MessageComposerForm;
use App\Models\Message;
use App\Models\User;
use App\Traits\CleansAttachedFiles;
use App\Traits\StoresAttachedFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SendMessageAction
{
    use CleansAttachedFiles, StoresAttachedFiles;

    public function execute(MessageComposerForm $form, int $recipientId): Message
    {
        abort_unless(auth()->user()?->isActive(), 403);

        $form->validate();

        return $this->create((int) auth()->id(), $recipientId, $form->body, $form->replyToId, $form->attachments);
    }

    public function create(int $senderId, int $recipientId, string $body, ?int $replyToId, array $attachments = [], bool $strictReply = false): Message
    {
        User::visibleOnBoard()->findOrFail($recipientId);

        $message = DB::transaction(function () use ($attachments, $body, $replyToId, $strictReply, $recipientId, $senderId) {
            $stored = $this->storeAttachments($attachments, $senderId);

            try {
                $resolvedReplyId = $this->resolveReplyToId($replyToId, $senderId, $recipientId);

                if ($strictReply && $replyToId !== null && $resolvedReplyId === null) {
                    throw ValidationException::withMessages(['reply_to_id' => 'The message to reply to is not available in this conversation.']);
                }

                return Message::create([
                    'sender_id'    => $senderId,
                    'recipient_id' => $recipientId,
                    'body'         => trim($body),
                    'attachments'  => $stored ?: null,
                    'reply_to_id'  => $resolvedReplyId,
                ]);
            } catch (\Throwable $e) {
                static::deleteStoredFiles($stored);

                throw $e;
            }
        });

        return $message;
    }

    private function resolveReplyToId(?int $replyToId, int $senderId, int $recipientId): ?int
    {
        if (!$replyToId) return null;

        $isValidContext = Message::withoutTrashed()
            ->where('id', $replyToId)
            ->where(fn($q) => $q
                ->where(fn($q) => $q->where('sender_id', $senderId)->where('recipient_id', $recipientId))
                ->orWhere(fn($q) => $q->where('sender_id', $recipientId)->where('recipient_id', $senderId))
            )->exists();

        return $isValidContext ? $replyToId : null;
    }

    private function storeAttachments(array $attachments, int $senderId): array
    {
        $stored = [];

        try {
            foreach ($attachments as $file) {
                $stored[] = static::storeAttachment(
                    $file,
                    "messages/{$senderId}",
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
