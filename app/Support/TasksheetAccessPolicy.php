<?php

namespace App\Support;

use App\Models\User;
use App\Services\ProjectTask\TasksheetShareService;

final class TasksheetAccessPolicy
{
    public static function seesInactive(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->isDeveloper());
    }

    public static function canView(User $subject, ?User $user): bool
    {
        if (!$user) return false;

        return $subject->id === $user->id
            || self::seesInactive($user)
            || TasksheetShareService::managersFor($subject)->contains('id', $user->id);
    }
}
