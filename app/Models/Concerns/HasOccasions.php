<?php

namespace App\Models\Concerns;

trait HasOccasions
{
    public function isBirthdayToday(): bool
    {
        return !$this->isTerminated() && (bool)$this->birthdate?->isBirthday();
    }

    public function isAnniversaryToday(): bool
    {
        return !$this->isTerminated() && $this->start_date?->isBirthday() === true && $this->start_date->lt(today());
    }

    public function serviceBadges(): ?array
    {
        if ($this->isTerminated() || !$this->start_date) {
            return null;
        }

        $months = (int) $this->start_date->diffInMonths(today());
        $years = intdiv($months, 12);

        if ($years < 1) {
            return null;
        }

        $stars = $years % 5;
        $nextYear = $years + 1;
        $nextKind = $stars < 4 ? 'star' : ($nextYear % 10 === 0 ? 'sun' : 'moon');

        return [
            'years' => $years,
            'suns' => intdiv($years, 10),
            'moons' => intdiv($years % 10, 5),
            'stars' => $stars,
            'nextKind' => $nextKind,
            'nextNumber' => match ($nextKind) {
                'star' => $stars + 1,
                'sun' => intdiv($nextYear, 10),
                default => 1,
            },
            'monthsLeft' => 12 - $months % 12,
            'progress' => (int) round($months % 12 / 12 * 100),
        ];
    }

    public function todaysOccasionType(): ?string
    {
        return match (true) {
            $this->isBirthdayToday() => 'birthday',
            $this->isAnniversaryToday() => 'anniversary',
            default => null,
        };
    }

    public static function occasionTone(string $type): array
    {
        return match ($type) {
            'birthday' => [
                'chip' => 'bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)]',
                'ring' => 'ring-[var(--tool-gold-color)]',
                'text' => 'text-[var(--tool-gold-color)]',
                'bg' => 'color-mix(in srgb, var(--tool-gold-color) 14%, var(--md-sys-color-surface-container-low))',
                'icon' => 'cake',
                'label' => 'تولد',
            ],
            'anniversary' => [
                'chip' => 'bg-[var(--tool-sage-bg)] text-[var(--tool-sage-text)]',
                'ring' => 'ring-[var(--tool-sage-color)]',
                'text' => 'text-[var(--tool-sage-color)]',
                'bg' => 'color-mix(in srgb, var(--tool-sage-color) 14%, var(--md-sys-color-surface-container-low))',
                'icon' => 'workspace_premium',
                'label' => 'سالگرد کاری',
            ],
        };
    }
}
