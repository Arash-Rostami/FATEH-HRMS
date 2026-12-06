<?php

namespace App\Services\Mcp\Modules\Calendar;

use App\Services\Mcp\Contracts\AgentModule;

class CalendarModule implements AgentModule
{
    public const KEY = 'calendar';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListEventsTool::class,
            CreateEventTool::class,
        ];
    }
}
