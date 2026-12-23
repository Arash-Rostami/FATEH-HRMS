<?php

namespace App\Models\Concerns\Hooks;

use App\Models\Suggestion;
use App\Services\Cache\ModelCacheVersion;

trait HasReviewHooks
{
    protected static function bootHasReviewHooks(): void
    {
        static::saved(self::bumpSuggestionCache(...));
        static::deleted(self::bumpSuggestionCache(...));
    }

    private static function bumpSuggestionCache(): void
    {
        ModelCacheVersion::bump(Suggestion::class);
    }
}
