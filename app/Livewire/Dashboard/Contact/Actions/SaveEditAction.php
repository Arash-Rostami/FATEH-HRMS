<?php

namespace App\Livewire\Dashboard\Contact\Actions;

use App\Livewire\Dashboard\Contact\Forms\EditMessageForm;
use App\Models\Message;

class SaveEditAction
{
    public function execute(EditMessageForm $form, int $messageId, int $editTimeLimit): bool
    {
        $form->validate();

        return $this->edit($messageId, (int) auth()->id(), $form->editingBody, $editTimeLimit);
    }

    public function edit(int $messageId, int $userId, string $body, int $editTimeLimit): bool
    {
        $message = Message::withoutTrashed()
            ->where('id', $messageId)
            ->where('sender_id', $userId)
            ->toActivePeer()
            ->first();

        if (!$message || $message->created_at->diffInSeconds(now()) > $editTimeLimit) {
            return false;
        }

        $message->update(['body' => trim($body), 'is_edited' => true]);

        return true;
    }
}
