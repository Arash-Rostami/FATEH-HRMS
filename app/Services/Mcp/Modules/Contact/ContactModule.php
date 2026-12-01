<?php

namespace App\Services\Mcp\Modules\Contact;

use App\Services\Mcp\Contracts\AgentModule;

class ContactModule implements AgentModule
{
    public const KEY = 'contact';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListContactsTool::class,
            SearchMessagesTool::class,
            ReadThreadTool::class,
            SendMessageTool::class,
            EditMessageTool::class,
        ];
    }
}
