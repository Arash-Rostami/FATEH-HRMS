<?php

namespace App\Support;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final class FormAccessPolicy
{
    public static function isEligible(?User $user = null): bool
    {
        return self::actor($user) !== null;
    }

    public static function canBuild(?User $user = null): bool
    {
        $user = self::actor($user);

        return $user && ($user->permits('form', 'create') || $user->permits('form', 'update'));
    }

    public static function canViewResponses(?User $user = null): bool
    {
        return (bool) self::actor($user)?->permits('form_submission', 'view');
    }

    public static function canExport(?User $user = null): bool
    {
        return self::canViewResponses($user);
    }

    public static function canManageResponses(?User $user = null): bool
    {
        return (bool) self::actor($user)?->permits('form_submission', 'update');
    }

    public static function canFill(Form $root, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user && Form::query()->availableTo($user)->whereKey($root->getKey())->exists();
    }

    public static function canView(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);
        if (!$user) return false;

        if ($submission->user_id === $user->id || $user->isDeveloper()) return true;
        if ($submission->submitted_at === null) return false;

        return in_array($user->id, $submission->awaiting ?? [], true)
            || self::canViewResponses($user)
            || in_array($user->id, $submission->revision?->settings['approver_ids'] ?? [], true);
    }

    public static function canDecide(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);
        if (!$user || $submission->status !== FormSubmissionStatus::Submitted || $submission->user_id === $user->id) return false;

        $awaiting = $submission->awaiting ?? [];
        if (in_array($user->id, $awaiting, true)) return true;
        if (!$awaiting || !self::canManageResponses($user)) return false;

        return in_array($submission->user_id, $awaiting, true)
            || User::visibleOnBoard()->whereKey($awaiting)->count() < count(array_unique($awaiting));
    }

    private static function actor(?User $user): ?User
    {
        $user ??= Auth::user();

        return !tenantOff('forms') && $user?->loadMissing('profile')->isVisibleOnBoard() ? $user : null;
    }
}
