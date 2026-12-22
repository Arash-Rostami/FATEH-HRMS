<?php

namespace App\Models\Concerns;

trait HasTicketCountHelpers
{
    public static function getActiveTicketCount(): int
    {
        return self::where('requester_id', auth()->id())
            ->whereIn('status', ['open', 'in-progress'])
            ->count();
    }
}
