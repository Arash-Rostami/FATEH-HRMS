<?php

namespace App\Livewire\Dashboard\Energy\Presentation;

use Carbon\CarbonInterface;

class ChartPresenter extends BaseEnergyPresenter
{
    public function getDimensions(): array
    {
        return ['physique', 'emotion', 'mind', 'soul'];
    }

    public function getOverallMessage(int $score): string
    {
        return match (true) {
            $score <= 2  => 'تعادل عالی — همین روند رو ادامه بده 😍',
            $score <= 5  => 'وضعیت خوب — جای بهبود وجود داره 🙂',
            $score <= 9  => 'فرصت بازبینی — استراحت رو جدی بگیر 😌',
            $score <= 13 => 'نشانه‌های افت انرژی — برنامه‌ریزی لازمه 😕',
            default     => 'اولویت اول: سلامت جسم و ذهن 😔',
        };
    }

    public function getScoreColorVar(int $score, int $max = 16): string
    {
        [$danger, $warning] = $max === 4 ? [3, 2] : [12, 9];

        return match (true) {
            $score >= $danger => '--md-sys-color-error',
            $score >= $warning => '--md-sys-color-tertiary',
            default => '--md-sys-color-secondary',
        };
    }

    public function dimensionTiles(array $latestTest, array $sections): array
    {
        return array_map(function (string $dim) use ($latestTest, $sections): array {
            $score = $latestTest[$dim . '_score'] ?? 0;

            return [
                'icon' => $this->getIcon($dim),
                'title' => $this->formatSectionTitle($sections[$dim] ?? $dim),
                'score' => $score,
                'color' => $this->getScoreColorVar($score, 4),
            ];
        }, $this->getDimensions());
    }

    public function historyExtremes(array $history): array
    {
        $entries = collect($history);

        return ['best' => $entries->sortByDesc('overall')->first(), 'worst' => $entries->sortBy('overall')->first()];
    }

    public function trendHint(array $history): ?array
    {
        if (count($history) < 2) {
            return null;
        }

        $change = $history[1]['overall'] - $history[0]['overall'];

        return match (true) {
            $change > 0 => ['icon' => 'trending_down', 'text' => convertToPersian((string) $change) . ' امتیاز بهتر از دفعه قبل'],
            $change < 0 => ['icon' => 'trending_up', 'text' => convertToPersian((string) abs($change)) . ' امتیاز بدتر از دفعه قبل'],
            default => ['icon' => 'trending_flat', 'text' => 'بدون تغییر نسبت به دفعه قبل'],
        };
    }

    public function cooldownHint(?CarbonInterface $completedAt): ?string
    {
        if (!$completedAt) {
            return null;
        }

        $hours = now()->diffInHours($completedAt->copy()->addDays(25), false);

        return $hours <= 0
            ? 'پرسشنامهٔ بعدی در دسترس است'
            : 'پرسشنامهٔ بعدی: ' . convertToPersian((string) (int) ceil($hours / 24)) . ' روز دیگر';
    }

    public function historyHint(array $history): string
    {
        $extremes = $this->historyExtremes($history);
        $line = fn (string $label, array $entry): string => $label . ': ' . convertToPersian((string) $entry['overall']) . ' (' . toJalali($entry['completed_at'], 'j F Y') . ')';

        $parts = [convertToPersian((string) count($history)) . ' پاسخ‌نامه', $line('بالاترین امتیاز', $extremes['best'])];

        if (count($history) > 1) {
            $parts[] = $line('کمترین امتیاز', $extremes['worst']);
        }

        return implode(' · ', $parts);
    }
}
