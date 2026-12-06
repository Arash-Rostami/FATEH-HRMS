<?php

namespace App\Services;

use App\Services\Mcp\Contracts\AgentModule;
use App\Services\Mcp\Modules\Announce\AnnounceModule;
use App\Services\Mcp\Modules\Calendar\CalendarModule;
use App\Services\Mcp\Modules\Channel\ChannelModule;
use App\Services\Mcp\Modules\Contact\ContactModule;
use App\Services\Mcp\Modules\Faq\FaqModule;
use App\Services\Mcp\Modules\Notify\NotifyModule;
use App\Services\Mcp\Modules\Projects\ProjectsModule;
use App\Services\Mcp\Modules\Reminder\ReminderModule;
use App\Services\Mcp\Modules\Reservation\ReservationModule;
use App\Services\Mcp\Modules\Taskboard\TaskboardModule;
use App\Services\Mcp\Modules\Ths\ThsModule;
use Illuminate\Support\Str;

class McpService
{
    public const MODULES = [ContactModule::class, ChannelModule::class, AnnounceModule::class, ReminderModule::class, CalendarModule::class, ProjectsModule::class, TaskboardModule::class, ThsModule::class, ReservationModule::class, FaqModule::class, NotifyModule::class];

    public static function modules(): array
    {
        return collect(self::MODULES)
            ->map(fn (string $class): AgentModule => app($class))
            ->reject(fn (AgentModule $module): bool => tenantOff($module->key() . ':mcp'))
            ->values()
            ->all();
    }

    public static function tools(): array
    {
        return collect(self::modules())->flatMap(fn (AgentModule $module): array => $module->tools())->all();
    }

    public static function abilities(): array
    {
        return collect(self::tools())
            ->map(fn (string $tool): string => app($tool)->ability())
            ->unique()
            ->values()
            ->all();
    }

    public static function serverName(): string
    {
        return (config('app.name_en') ?: config('app.tenant')) . ' Agent Access';
    }

    public static function serverKey(): string
    {
        return Str::slug((string) config('app.name_en')) ?: Str::slug((string) config('app.tenant'));
    }

    public static function moduleOf(string $ability): string
    {
        return Str::before($ability, ':');
    }

    public static function abilityFor(string $module, string $verb): string
    {
        return $module . ':' . $verb;
    }
}
