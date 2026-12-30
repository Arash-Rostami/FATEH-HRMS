<?php

namespace App\Models\Concerns\Hooks;

use App\Enums\FormSubmissionStatus;
use App\Models\User;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Menu\StateService;
use Filament\Notifications\DatabaseNotification as FilamentDatabaseNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait HasFormSubmissionHooks
{
    protected static function bootHasFormSubmissionHooks(): void
    {
        static::updating(self::rejectDirectWriteOnUpdating(...));
        static::deleting(self::rejectDeleteOnDeleting(...));
        static::updated(self::refreshMenuOnUpdated(...));
    }

    private static function rejectDirectWriteOnUpdating(self $submission): void
    {
        if (!$submission->inTransition) self::refuse('not_allowed');
    }

    private static function refreshMenuOnUpdated(self $submission): void
    {
        if (!$submission->wasChanged(['status', 'awaiting'])) return;

        $ids = $submission->stateParticipants();

        DB::afterCommit(static fn() => StateService::refreshUsersOrFlush($ids));

        if ($submission->wasChanged('status') && $submission->getOriginal('status') !== FormSubmissionStatus::Draft) {
            self::retireNudges($submission->getKey(), $ids);
        }
    }

    private static function retireNudges(int $submissionId, array $participants): void
    {
        $keys = DatabaseNotification::query()
            ->where('notifiable_type', User::class)
            ->whereIn('notifiable_id', $participants)
            ->where('type', FilamentDatabaseNotification::class)
            ->where('data->menu_key', self::NUDGE_KEY)
            ->where('data->item_id', (string) $submissionId)
            ->pluck('id');

        if ($keys->isEmpty()) return;

        DatabaseNotification::whereKey($keys->all())->delete();
        DB::afterCommit(static fn() => ModelCacheVersion::bump(DatabaseNotification::class));
    }

    private static function rejectDeleteOnDeleting(): void
    {
        throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.submission_delete')]);
    }
}
