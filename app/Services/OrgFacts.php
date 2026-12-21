<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\Profile;
use App\Services\Cache\ModelCacheVersion;
use Illuminate\Support\Collection;

class OrgFacts
{
    public static function activeAds(): bool
    {
        return (bool) ModelCacheVersion::remember(
            Ad::class,
            'org-facts:active',
            now()->addSeconds(ModelCacheVersion::defaultSeconds()),
            static fn (): bool => Ad::active()->exists(),
        );
    }

    public static function activeAdsMaxId(): ?int
    {
        return ModelCacheVersion::remember(
            Ad::class,
            'org-facts:active-max-id',
            now()->addSeconds(ModelCacheVersion::defaultSeconds()),
            static fn (): ?int => Ad::active()->max('id'),
        );
    }

    public static function todaysOccasions(): Collection
    {
        return Profile::cachedWithDates()
            ->mapWithKeys(static fn (Profile $profile): array => [(int) $profile->user_id => $profile->todaysOccasionType()])
            ->filter();
    }

    public static function hasSpecialDays(): bool
    {
        return self::todaysOccasions()->isNotEmpty();
    }
}
