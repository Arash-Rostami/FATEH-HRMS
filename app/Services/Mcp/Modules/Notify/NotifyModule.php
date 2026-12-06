<?php

namespace App\Services\Mcp\Modules\Notify;

use App\Services\Mcp\Contracts\AgentModule;

class NotifyModule implements AgentModule
{
    public const KEY = 'notify';

    public const BELL_KEY_MODULES = [
        'contacts-controller' => 'contact',
        'channels-controller' => 'channel',
        'posts-controller' => 'announce',
        'reminders-controller' => 'reminder',
        'shared-events' => 'calendar',
        'tasks-controller' => 'taskboard',
        'ths-controller' => 'ths',
        'projects-controller' => 'projects',
    ];

    public function key(): string
    {
        return self::KEY;
    }

    public function tools(): array
    {
        return [
            ListNotificationsTool::class,
        ];
    }
}
