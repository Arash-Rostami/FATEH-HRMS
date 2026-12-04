<?php

namespace Tests\Feature\Traits\Livewire;

use App\Traits\Livewire\FormatsMeters;
use Tests\TestCase;

class FormatsMetersTest extends TestCase
{
    private function host(): object
    {
        return new class {
            use FormatsMeters;
        };
    }

    public function test_percent_rounds_and_returns_zero_for_a_non_positive_total(): void
    {
        $host = $this->host();

        $this->assertSame(0, $host::percent(5, 0));
        $this->assertSame(0, $host::percent(5, -1));
        $this->assertSame(0.0, $host::percent(0, 10));
        $this->assertSame(33.0, $host::percent(1, 3));
        $this->assertSame(67.0, $host::percent(2, 3));
        $this->assertSame(50.0, $host->percent(1, 2));
        $this->assertSame(1000.0, $host::percent(10, 1));
    }

    public function test_meter_tone_is_error_when_warning_else_primary(): void
    {
        $host = $this->host();

        $this->assertSame(
            ['text' => 'text-[var(--md-sys-color-error)]', 'fill' => 'bg-[var(--md-sys-color-error)]'],
            $host::meterTone(true)
        );
        $this->assertSame(
            ['text' => 'text-[var(--md-sys-color-primary)]', 'fill' => 'bg-[var(--md-sys-color-primary)]'],
            $host::meterTone(false)
        );
    }

    public function test_quota_tone_is_error_when_exhausted_gold_from_eighty_else_neutral(): void
    {
        $host = $this->host();
        $gold = ['text' => 'text-[var(--tool-gold-color)]', 'fill' => 'bg-[var(--tool-gold-color)]'];
        $neutral = ['text' => 'text-[var(--md-sys-color-on-surface-variant)]', 'fill' => 'bg-[var(--ai-color)]'];

        $this->assertSame($host::meterTone(true), $host::quotaTone(true, 0));
        $this->assertSame($host::meterTone(true), $host::quotaTone(true, 100));
        $this->assertSame($neutral, $host::quotaTone(false, 0));
        $this->assertSame($neutral, $host::quotaTone(false, 79));
        $this->assertSame($gold, $host::quotaTone(false, 80));
        $this->assertSame($gold, $host::quotaTone(false, 100));
    }

    public function test_is_image_matches_only_a_lowercase_image_prefix(): void
    {
        $host = $this->host();

        $this->assertTrue($host::isImage('image/png'));
        $this->assertTrue($host::isImage('image/svg+xml'));
        $this->assertFalse($host::isImage('IMAGE/PNG'));
        $this->assertFalse($host::isImage('application/pdf'));
        $this->assertFalse($host::isImage('image'));
        $this->assertFalse($host::isImage(''));
        $this->assertFalse($host::isImage(null));
    }

    public function test_label_tone_is_a_stable_crc32_pick_from_the_four_tones(): void
    {
        $host = $this->host();
        $tones = ['amethyst', 'sapphire', 'sage', 'gold'];

        foreach (['فوری', 'Bug', 'bug', '', '🔥', 'Sprint-12'] as $label) {
            $this->assertSame($tones[crc32($label) % 4], $host::labelTone($label));
            $this->assertSame(crc32($label), $host::labelHash($label));
            $this->assertSame($host::labelTone($label), $host::toneForHash($host::labelHash($label)));
        }

        $this->assertSame($host::labelTone('فوری'), $host::labelTone('فوری'));
    }
}
