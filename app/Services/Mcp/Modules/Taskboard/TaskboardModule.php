<?php

namespace App\Services\Mcp\Modules\Taskboard;

use App\Services\Mcp\Contracts\AgentModule;

class TaskboardModule implements AgentModule
{
    public const KEY = 'taskboard';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListTasksTool::class,
            ListTodayTasksTool::class,
            ReadTaskTool::class,
            ReadTasksheetTool::class,
            CreateTaskTool::class,
            AddCommentTool::class,
        ];
    }
}
