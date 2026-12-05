<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Livewire\Dashboard\Tab\Forms\AppreciationForm;
use App\Models\Appreciation;
use App\Models\User;

class SendAppreciationAction
{
    public function execute(User $sender, int $recipientId, AppreciationForm $form): void
    {
        abort_if(tenantOff('status:appreciations') || (int) $sender->getKey() === $recipientId, 403);
        abort_unless(User::query()->visibleOnBoard()->whereKey($sender->getKey())->exists(), 403);

        $recipient = User::query()->visibleOnBoard()->findOrFail($recipientId);

        $form->message = trim($form->message);
        $values = $form->validate();

        Appreciation::create([
            'sender_id' => $sender->getKey(),
            'recipient_id' => $recipient->getKey(),
            'sticker' => $values['sticker'],
            'message' => $values['message'],
        ]);
    }
}
