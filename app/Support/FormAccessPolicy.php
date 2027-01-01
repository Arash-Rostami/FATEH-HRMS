<?php

namespace App\Support;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\TenantService;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

final class FormAccessPolicy
{
    public const FEED_ABILITY = 'forms-feed:';

    public static function feedAbility(int $formId): string
    {
        return self::FEED_ABILITY . $formId;
    }

    public static function isFeedToken(PersonalAccessToken $token): bool
    {
        return array_filter($token->abilities ?? [], fn(string $ability) => str_starts_with($ability, self::FEED_ABILITY)) !== [];
    }

    public static function isEligible(?User $user = null): bool
    {
        return self::actor($user) !== null;
    }

    public static function canBuild(?User $user = null): bool
    {
        $user = self::actor($user);

        return $user && ($user->permits('form', 'create') || $user->permits('form', 'update'));
    }

    public static function canViewForm(User $user): bool
    {
        $user = self::actor($user);

        return $user
            && $user->canAccessPanel(Filament::getPanel('admin'))
            && app(TenantService::class)->outsidePilot('forms', [$user->id]) === []
            && $user->permits('form', 'view');
    }

    public static function canEditForm(User $user): bool
    {
        $user = self::actor($user);

        return $user && $user->permits('form', 'update');
    }

    public static function canApprovePublish(Form $root, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user
            && $root->root_id === null
            && in_array($user->id, $root->awaiting['left'] ?? [], true)
            && $root->awaiting['by'] !== $user->id;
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
        if ($submission->status === FormSubmissionStatus::Cancelled) return self::canManageResponses($user);

        return in_array($user->id, $submission->awaiting ?? [], true)
            || self::canViewResponses($user)
            || in_array($user->id, $submission->revision?->settings['approver_ids'] ?? [], true);
    }

    public static function canDecide(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);
        if (!$user || $submission->status !== FormSubmissionStatus::Submitted || $submission->user_id === $user->id) return false;

        if (in_array($user->id, $submission->awaiting ?? [], true)) return true;

        return self::canManageResponses($user) && self::vacantSeats($submission) !== [];
    }

    public static function vacantSeats(FormSubmission $submission): array
    {
        $awaiting = $submission->awaiting ?? [];
        if (!$awaiting) return [];

        $active = User::getCachedActiveOptions();

        return array_values(array_unique(array_filter($awaiting, fn(int $id) => $id === $submission->user_id || !$active->has($id))));
    }

    public static function clearableSeats(FormSubmission $submission, User $user): array
    {
        return [$user->id, ...self::canManageResponses($user) ? self::vacantSeats($submission) : []];
    }

    public static function canReturn(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user
            && $submission->status === FormSubmissionStatus::Submitted
            && $submission->user_id !== $user->id
            && (in_array($user->id, $submission->awaiting ?? [], true) || self::canManageResponses($user));
    }

    public static function canReopen(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user
            && $submission->status === FormSubmissionStatus::Approved
            && $submission->user_id !== $user->id
            && self::canManageResponses($user);
    }

    public static function canCancel(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user
            && !in_array($submission->status, [FormSubmissionStatus::Draft, FormSubmissionStatus::Cancelled], true)
            && $submission->user_id !== $user->id
            && self::canManageResponses($user);
    }

    public static function canAllowLateDate(Form $root, int $personId, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user
            && $root->root_id === null
            && $root->live_id !== null
            && !$root->is_template
            && $personId !== $user->id
            && self::canManageResponses($user);
    }

    public static function canResubmit(FormSubmission $submission, ?User $user = null): bool
    {
        $user = self::actor($user);

        return $user
            && $submission->status === FormSubmissionStatus::Returned
            && $submission->user_id === $user->id
            && Form::query()->addressedTo($user)->whereKey($submission->form_id)->exists();
    }

    private static function actor(?User $user): ?User
    {
        $user ??= Auth::user();

        return !tenantOff('forms') && $user?->loadMissing('profile')->isVisibleOnBoard() ? $user : null;
    }
}
