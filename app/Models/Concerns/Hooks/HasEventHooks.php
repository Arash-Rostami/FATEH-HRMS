<?php

namespace App\Models\Concerns\Hooks;

use App\Services\Cache\ModelCacheVersion;
use App\Services\ProjectTask\EventSyncService;

trait HasEventHooks
{
    protected static function bootHasEventHooks(): void
    {
        static::updating(self::guardTaskEventOnChange(...));
        static::deleting(self::guardTaskEventOnChange(...));
        static::saved(self::markPublicEventsChanged(...));
        static::deleted(self::markPublicEventsChanged(...));
    }

    private static function markPublicEventsChanged(self $event): void
    {
        $touched = ! $event->exists || $event->wasRecentlyCreated || $event->wasChanged();

        if ($touched && (! $event->private || $event->wasChanged('private'))) {
            ModelCacheVersion::bump(self::PUBLIC_VERSION_KEY);
        }
    }

    private static function guardTaskEventOnChange(self $event)
    {
        return self::$taskSyncing || !EventSyncService::isTaskEvent($event->getOriginal('description'));
    }
}
