<?php

namespace App\Livewire\Dashboard\Contact\Actions;

use App\Livewire\Dashboard\Contact\Forms\MessageComposerForm;
use App\Models\Message;
use App\Models\User;
use App\Services\Messaging\Concerns\ResolvesClientId;
use App\Traits\CleansAttachedFiles;
use App\Traits\StoresAttachedFiles;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SendMessageAction
{
    use CleansAttachedFiles, ResolvesClientId, StoresAttachedFiles;

    public function execute(MessageComposerForm $form, int $recipientId): Message
    {
        abort_unless(auth()->user()?->isActive(), 403);

        $form->validate();

        return $this->create((int) auth()->id(), $recipientId, $form->body, $form->replyToId, $form->attachments);
    }

    public function create(int $senderId, int $recipientId, string $body, ?int $replyToId, array $attachments = [], bool $strictReply = false, ?string $clientId = null): Message
    {
        if ($clientId !== null && $existing = $this->existingByClientId($senderId, $recipientId, $body, $clientId)) {
            return $existing;
        }

        User::visibleOnBoard()->findOrFail($recipientId, ['users.id']);

        try {
            return $this->insert($senderId, $recipientId, $body, $replyToId, $attachments, $strictReply, $clientId);
        } catch (UniqueConstraintViolationException $e) {
            if ($clientId !== null && $existing = $this->existingByClientId($senderId, $recipientId, $body, $clientId)) {
                return $existing;
            }

            throw $e;
        }
    }

    private function existingByClientId(int $senderId, int $recipientId, string $body, string $clientId): ?Message
    {
        return $this->resolveClientId(Message::class, 'recipient_id', $senderId, $recipientId, $body, $clientId);
    }

    private function insert(int $senderId, int $recipientId, string $body, ?int $replyToId, array $attachments, bool $strictReply, ?string $clientId): Message
    {
        $message = DB::transaction(function () use ($attachments, $body, $replyToId, $strictReply, $recipientId, $senderId, $clientId) {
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
                ] + ($clientId !== null ? ['client_id' => $clientId] : []));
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
