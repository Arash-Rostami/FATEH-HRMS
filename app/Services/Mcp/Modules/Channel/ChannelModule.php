<?php

namespace App\Services\Mcp\Modules\Channel;

use App\Services\Mcp\Contracts\AgentModule;

class ChannelModule implements AgentModule
{
    public const KEY = 'channel';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListChannelsTool::class,
            SearchMessagesTool::class,
            ReadMessagesTool::class,
            SendMessageTool::class,
            EditMessageTool::class,
        ];
    }
}
