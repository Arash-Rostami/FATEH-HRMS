<?php

namespace App\Models\Concerns\Hooks;

use App\Services\Menu\StateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

trait HasFormHooks
{
    protected static function bootHasFormHooks(): void
    {
        static::updating(self::rejectRevisionChangeOnUpdating(...));
        static::updating(self::rejectWaitingChangeOnUpdating(...));
        static::deleting(self::rejectPublishedDeleteOnDeleting(...));
        static::deleting(self::rejectWaitingDeleteOnDeleting(...));
        static::updated(self::refreshMenuOnUpdated(...));
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(fn() => parent::save($options));
    }

    private static function refreshMenuOnUpdated(self $form): void
    {
        if (!$form->wasChanged('awaiting')) return;

        $ids = collect([$form->getOriginal('awaiting'), $form->awaiting])
            ->flatMap(fn(?array $state) => [...$state['left'] ?? [], $state['by'] ?? null])
            ->filter()
            ->unique()
            ->values()
            ->all();

        DB::afterCommit(static fn() => StateService::refreshUsersOrFlush($ids));
    }

    private static function rejectWaitingChangeOnUpdating(self $form): void
    {
        if (!$form->isDirty(['title', 'definition', 'audience', 'settings'])) return;

        $token = self::query()->whereKey($form->getKey())->lockForUpdate()->value('awaiting')['token'] ?? null;
        $closing = $form->isDirty('awaiting') && $form->awaiting === null && ($form->getOriginal('awaiting')['token'] ?? null) === $token;

        if ($token !== null && !$closing) {
            throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.waiting')]);
        }
    }

    private static function rejectWaitingDeleteOnDeleting(self $form): void
    {
        if (self::query()->whereKey($form->getKey())->whereNotNull('awaiting')->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.waiting')]);
        }
    }

    private static function rejectRevisionChangeOnUpdating(self $form): void
    {
        if (!self::isOriginallyNull($form, 'root_id')) {
            throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.revision_frozen')]);
        }
    }

    private static function rejectPublishedDeleteOnDeleting(self $form): void
    {
        self::rejectRevisionChangeOnUpdating($form);

        if (!self::isOriginallyNull($form, 'live_id')) {
            throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.published_delete')]);
        }
    }

    private static function isOriginallyNull(self $form, string $key): bool
    {
        $original = $form->getRawOriginal();

        return array_key_exists($key, $original) && $original[$key] === null;
    }
}
