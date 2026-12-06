<?php

namespace App\Services\Mcp\Modules\Faq;

use App\Services\Mcp\Contracts\AgentModule;

class FaqModule implements AgentModule
{
    public const KEY = 'faq';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListFaqTool::class,
            ReadFaqTool::class,
        ];
    }
}
