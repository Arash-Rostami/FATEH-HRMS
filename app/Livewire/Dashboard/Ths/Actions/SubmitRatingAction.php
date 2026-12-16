<?php

namespace App\Livewire\Dashboard\Ths\Actions;

use App\Livewire\Dashboard\Ths\Forms\RatingForm;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketAccessPolicy;
use Illuminate\Support\Facades\DB;

class SubmitRatingAction
{
    public function execute(RatingForm $form, int $ticketId, User $actor): void
    {
        $form->validate();

        DB::transaction(function () use ($form, $ticketId, $actor) {
            $locked = Ticket::lockForUpdate()->find($ticketId);

            abort_unless($locked && TicketAccessPolicy::canRate($locked, $actor), 403);

            $locked->update([
                'satisfaction_score' => $form->score,
                'extra' => array_merge($locked->extra ?? [], [
                    'satisfaction_comment' => $form->comment,
                ]),
            ]);
        });
    }
}
