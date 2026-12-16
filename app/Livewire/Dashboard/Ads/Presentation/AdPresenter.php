<?php

namespace App\Livewire\Dashboard\Ads\Presentation;

use App\Models\Ad;

class AdPresenter
{
    public function isFresh(Ad $ad): bool
    {
        return (bool) $ad->created_at?->gt(now()->subHours(48));
    }

    public function extraFields(Ad $ad): array
    {
        if (empty($ad->extra) || ! is_iterable($ad->extra)) {
            return [];
        }

        $fields = [];

        foreach ($ad->extra as $item) {
            $key = is_array($item) ? ($item['key'] ?? '') : '';
            $value = is_array($item) ? ($item['value'] ?? '') : '';

            if ($key && $value) {
                $fields[] = ['key' => $key, 'value' => strip_tags((string) $value)];
            }
        }

        return $fields;
    }

    public function enterDelay(int $index): float
    {
        return min($index, 5) * 0.05;
    }
}
