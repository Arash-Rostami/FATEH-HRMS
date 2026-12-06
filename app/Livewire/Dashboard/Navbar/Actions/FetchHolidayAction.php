<?php

namespace App\Livewire\Dashboard\Navbar\Actions;

use App\Services\Cache\ModelCacheVersion;
use Illuminate\Support\Carbon;
use Morilog\Jalali\Jalalian;

class FetchHolidayAction
{
    private const HOLIDAYS = [
        'scene-yalda' => [[9, 30]],
        'scene-christmas' => [[10, 3], [10, 4], [10, 5], [10, 6]],
        'scene-nowruz' => [[12, 25], [12, 26], [12, 27], [12, 28], [12, 29], [12, 30], [1, 1], [1, 2], [1, 3], [1, 4]],
        'scene-valentine' => [[11, 25]],
    ];

    public function execute(): string
    {
        return ModelCacheVersion::rememberGlobal(
            'header-scene.occasion',
            fn () => $this->resolve(),
            now()->endOfDay(),
        );
    }

    private function resolve(): string
    {
        $jalali = Jalalian::now();
        $today = [$jalali->getMonth(), $jalali->getDay()];

        foreach (self::HOLIDAYS as $scene => $days) {
            if (in_array($today, $days, true)) {
                return $scene;
            }
        }

        return $this->isEasterWeekend() ? 'scene-easter' : '';
    }

    private function isEasterWeekend(): bool
    {
        $easter = $this->easter(now()->year);

        return now()->between(
            $easter->copy()->subDay()->startOfDay(),
            $easter->copy()->endOfDay(),
        );
    }

    private function easter(int $year): Carbon
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $g = intdiv($b - intdiv($b + 8, 25) + 1, 3);
        $h = (19 * $a + $b - intdiv($b, 4) - $g + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);

        return Carbon::create($year, 3, 22)->addDays($h + $l - 7 * $m);
    }
}
