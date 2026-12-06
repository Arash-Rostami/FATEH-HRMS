<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;
use App\Models\Workflow;
use Filament\Facades\Filament;

final class ProjectAccessPolicy
{
    public static function canView(Project $project, ?User $user): bool
    {
        return $user !== null && $project->isVisibleTo($user);
    }

    public static function canManageTasks(Project $project, ?User $user): bool
    {
        return self::canManageAudience($project, $user);
    }

    public static function canManageAudience(Project $project, ?User $user): bool
    {
        return $user !== null && ($project->owner_id === $user->id || self::inAdminPanel());
    }

    public static function canUseTemplate(Workflow $template, ?User $user): bool
    {
        return $user !== null && ($template->owner_id === $user->id || self::inAdminPanel());
    }

    private static function inAdminPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
