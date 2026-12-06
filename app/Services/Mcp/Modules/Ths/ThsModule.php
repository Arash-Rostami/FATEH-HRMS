<?php

namespace App\Services\Mcp\Modules\Ths;

use App\Services\Mcp\Contracts\AgentModule;

class ThsModule implements AgentModule
{
    public const KEY = 'ths';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListTicketsTool::class,
            ReadTicketTool::class,
            ListTicketOptionsTool::class,
            CreateTicketTool::class,
        ];
    }
}
