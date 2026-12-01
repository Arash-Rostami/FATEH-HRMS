<?php

namespace App\Services\Mcp\Modules\Reservation;

use App\Services\Mcp\Contracts\AgentModule;

class ReservationModule implements AgentModule
{
    public const KEY = 'reservation';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListReservationsTool::class,
            ReadReservationTool::class,
            CheckAvailabilityTool::class,
            CreateReservationTool::class,
        ];
    }
}
