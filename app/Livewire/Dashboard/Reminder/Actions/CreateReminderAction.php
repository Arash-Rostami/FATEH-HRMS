<?php

namespace App\Livewire\Dashboard\Reminder\Actions;

use App\Livewire\Dashboard\Reminder\Forms\ReminderForm;
use App\Models\Reminder;
use App\Traits\Livewire\ResolvesReminderDueDate;
use Carbon\Carbon;

class CreateReminderAction
{
    use ResolvesReminderDueDate;

    public function execute(ReminderForm $form, int $userId, ?string $remindableType, ?int $remindableId): Reminder
    {
        $form->validate();

        return $this->create(
            $userId,
            trim($form->title),
            $form->notes !== '' ? trim($form->notes) : null,
            $this->resolveDueAt($form),
            $form->recurs,
            $form->toChannels(),
            $remindableType,
            $remindableId,
        );
    }

    public function create(int $userId, string $title, ?string $notes, ?Carbon $dueAt, string $recurs, array $channels, ?string $remindableType = null, ?int $remindableId = null): Reminder
    {
        return Reminder::create([
            'user_id' => $userId,
            'remindable_type' => $remindableType,
            'remindable_id' => $remindableId,
            'title' => $title,
            'notes' => $notes,
            'due_at' => $dueAt,
            'recurs' => $recurs,
            'channels' => $channels,
        ]);
    }
}
