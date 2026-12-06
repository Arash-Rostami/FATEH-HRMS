<?php

namespace App\Services\Mcp\Modules\Projects;

use App\Services\Mcp\Contracts\AgentModule;

class ProjectsModule implements AgentModule
{
    public const KEY = 'projects';

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListProjectsTool::class,
            ReadProjectTool::class,
            ListProjectTasksTool::class,
            CreateTaskTool::class,
        ];
    }
}
