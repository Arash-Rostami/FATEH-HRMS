<?php

namespace App\Livewire\Dashboard\Navbar\Actions;

use App\Services\Cache\ModelCacheVersion;
use Illuminate\Support\Carbon;
use Morilog\Jalali\Jalalian;

class FetchHolidayAction
{
    private const GREGORIAN_HOLIDAYS = [
        'scene-christmas' => [[12, 24], [12, 25], [12, 26], [12, 27]],
        'scene-newyear' => [[1, 1]],
    ];

    private const JALALI_HOLIDAYS = [
        'scene-yalda' => [[9, 30]],
        'scene-nowruz' => [[12, 25], [12, 26], [12, 27], [12, 28], [12, 29], [12, 30], [1, 1], [1, 2], [1, 3], [1, 4]],
        'scene-valentine' => [[11, 25]],
    ];

    public function execute(): string
    {
        return ModelCacheVersion::rememberGlobal(
            'header-scene.occasion',
            $this->resolve(...),
            now()->endOfDay(),
        );
    }

    private function resolve(): string
    {
        $now = now();
        $jalali = Jalalian::fromCarbon($now);

        return $this->find(self::GREGORIAN_HOLIDAYS, $now->month, $now->day)
            ?? $this->find(self::JALALI_HOLIDAYS, $jalali->getMonth(), $jalali->getDay())
            ?? ($this->isEasterWeekend($now) ? 'scene-easter' : '');
    }

    private function find(array $holidays, int $month, int $day): ?string
    {
        foreach ($holidays as $scene => $dates) {
            if (in_array([$month, $day], $dates, true)) {
                return $scene;
            }
        }

        return null;
    }

    private function isEasterWeekend(Carbon $now): bool
    {
        $easter = $this->easter($now->year);

        return $now->isSameDay($easter) || $now->isSameDay($easter->subDay());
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
