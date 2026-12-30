<?php

namespace App\Models\Concerns\Hooks;

use Illuminate\Validation\ValidationException;

trait HasFormHooks
{
    protected static function bootHasFormHooks(): void
    {
        static::updating(self::rejectRevisionChangeOnUpdating(...));
        static::deleting(self::rejectPublishedDeleteOnDeleting(...));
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
