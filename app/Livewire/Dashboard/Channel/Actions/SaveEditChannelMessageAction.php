<?php

namespace App\Livewire\Dashboard\Channel\Actions;

use App\Livewire\Dashboard\Channel\Forms\EditChannelMessageForm;
use App\Models\ChannelMessage;

class SaveEditChannelMessageAction
{
    public const EDIT_TIME_LIMIT = 600;

    public function execute(EditChannelMessageForm $form, int $messageId): bool
    {
        $form->validate();

        return $this->edit($messageId, (int) auth()->id(), $form->editingBody);
    }

    public function edit(int $messageId, int $userId, string $body, int $editTimeLimit = self::EDIT_TIME_LIMIT): bool
    {
        $message = ChannelMessage::withoutTrashed()
            ->where('id', $messageId)
            ->where('sender_id', $userId)
            ->writableBy($userId)
            ->first();

        if (!$message || $message->created_at->diffInSeconds(now()) > $editTimeLimit) {
            return false;
        }

        $message->update(['body' => trim($body), 'is_edited' => true]);

        return true;
    }
}