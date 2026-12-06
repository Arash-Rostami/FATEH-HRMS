<?php

namespace App\Services\Mcp\Modules\Announce;

use App\Services\Mcp\Contracts\AgentModule;

class AnnounceModule implements AgentModule
{
    public const KEY = 'announce';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListPostsTool::class,
            ReadPostTool::class,
        ];
    }
}
