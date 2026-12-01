<?php

namespace App\Services\Mcp\Contracts;

interface AgentModule
{
    public function key(): string;

    public function tools(): array;
}
