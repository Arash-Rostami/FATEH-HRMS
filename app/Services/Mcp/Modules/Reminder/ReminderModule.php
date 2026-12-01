<?php

namespace App\Services\Mcp\Modules\Reminder;

use App\Services\Mcp\Contracts\AgentModule;

class ReminderModule implements AgentModule
{
    public const KEY = 'reminder';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListRemindersTool::class,
            CreateReminderTool::class,
        ];
    }
}
