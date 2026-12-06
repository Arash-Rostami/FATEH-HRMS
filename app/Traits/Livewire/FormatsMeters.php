<?php

namespace App\Traits\Livewire;

trait FormatsMeters
{
    private const LABEL_TONES = ['amethyst', 'sapphire', 'sage', 'gold'];

    public static function percent(int|float $part, int|float $total): int|float
    {
        return $total > 0 ? round($part / $total * 100) : 0;
    }

    public static function meterTone(bool $warning): array
    {
        return $warning
            ? ['text' => 'text-[var(--md-sys-color-error)]', 'fill' => 'bg-[var(--md-sys-color-error)]']
            : ['text' => 'text-[var(--md-sys-color-primary)]', 'fill' => 'bg-[var(--md-sys-color-primary)]'];
    }

    public static function quotaTone(bool $exhausted, int $quotaPct): array
    {
        if ($exhausted) {
            return self::meterTone(true);
        }

        return $quotaPct >= 80
            ? ['text' => 'text-[var(--tool-gold-color)]', 'fill' => 'bg-[var(--tool-gold-color)]']
            : ['text' => 'text-[var(--md-sys-color-on-surface-variant)]', 'fill' => 'bg-[var(--ai-color)]'];
    }

    public static function isImage(?string $mime): bool
    {
        return str_starts_with($mime ?? '', 'image/');
    }

    public static function labelHash(string $label): int
    {
        return crc32($label);
    }

    public static function toneForHash(int $hash): string
    {
        return self::LABEL_TONES[$hash % 4];
    }

    public static function labelTone(string $label): string
    {
        return self::toneForHash(crc32($label));
    }
}
