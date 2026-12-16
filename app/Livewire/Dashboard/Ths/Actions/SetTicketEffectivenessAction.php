<?php

namespace App\Livewire\Dashboard\Ths\Actions;

use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketAccessPolicy;
use Illuminate\Support\Facades\DB;

class SetTicketEffectivenessAction
{
    public function execute(Ticket $ticket, string $score, User $actor): Ticket
    {
        abort_unless(in_array($score, ['1', '2', '3', '4', '5'], true), 422);

        return DB::transaction(function () use ($ticket, $score, $actor) {
            $locked = Ticket::lockForUpdate()->find($ticket->id);

            abort_unless($locked && TicketAccessPolicy::canSetEffectiveness($locked, $actor), 403);

            $locked->update(['effectiveness' => $score]);

            return $locked;
        });
    }
}
