<?php

namespace App\Livewire\Dashboard\Ths\Actions;

use App\Livewire\Dashboard\Ths\Forms\ReplyForm;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Support\TicketAccessPolicy;
use Illuminate\Support\Facades\DB;

class RerouteTicketAction
{
    public const REPLY_PREFIX = 'ارجاع به ';

    public function execute(ReplyForm $form, Ticket $ticket, string $departmentCode, User $actor): void
    {
        $department = Department::getCachedModels()->get($departmentCode);

        abort_unless($department, 422, 'واحد انتخاب‌شده معتبر نیست.');

        $form->validate();

        $body = trim($form->body);

        abort_if($body === '', 422, 'دلیل ارجاع به واحد دیگر را در کادر پاسخ بنویسید.');

        DB::transaction(function () use ($form, $body, $ticket, $department, $actor) {
            $locked = Ticket::lockForUpdate()->find($ticket->id);

            abort_unless($locked && TicketAccessPolicy::canReroute($locked, $actor), 403);
            abort_if(! Department::isTicketable($department->code), 422, 'این واحد فعلاً امکان دریافت تیکت ندارد. واحد دیگری را انتخاب کنید.');
            abort_if($locked->effectiveTargetDepartment() === $department->code, 422, 'تیکت هم‌اکنون در این واحد است.');

            $locked->update([
                'assigned_to' => null,
                'status' => 'open',
                'extra' => [...($locked->extra ?? []), 'target_department' => $department->code],
            ]);
            $locked->addReply($actor, self::REPLY_PREFIX . $department->displayLabel() . ': ' . $body, $form->files);
        });
    }
}
