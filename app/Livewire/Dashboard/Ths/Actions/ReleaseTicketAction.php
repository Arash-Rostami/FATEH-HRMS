<?php

namespace App\Livewire\Dashboard\Ths\Actions;

use App\Livewire\Dashboard\Ths\Forms\ReplyForm;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketAccessPolicy;
use Illuminate\Support\Facades\DB;

class ReleaseTicketAction
{
    public const REPLY_PREFIX = 'بازگشت تیکت به صف: ';

    public function execute(ReplyForm $form, Ticket $ticket, User $actor): void
    {
        $form->validate();

        $body = trim($form->body);

        abort_if($body === '', 422, 'دلیل بازگشت به صف را در کادر پاسخ بنویسید.');

        DB::transaction(function () use ($form, $body, $ticket, $actor) {
            $locked = Ticket::lockForUpdate()->find($ticket->id);

            abort_unless($locked && TicketAccessPolicy::canRelease($locked, $actor), 403);

            $locked->update(['assigned_to' => null, 'status' => 'open']);
            $locked->addReply($actor, self::REPLY_PREFIX . $body, $form->files);
        });
    }
}
