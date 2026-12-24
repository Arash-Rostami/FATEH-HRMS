<?php

namespace App\Livewire\Dashboard\Navbar\Presentation;

use App\Livewire\Dashboard\Navbar\Actions\FetchHolidayAction;
use App\Livewire\Dashboard\Navbar\Actions\FetchWeatherAction;
use App\Livewire\Dashboard\Navbar\Weather;

class HeaderScenePresenter
{
    private const PROPS = [
        'scene-fruit' => 'pomegranate',
        'scene-fruit scene-fruit-small' => 'watermelon',
        'scene-tree' => 'xmas-tree',
    ];

    private const FIGURES = [
        'scene-teddy' => 'teddy',
        'scene-bunny' => 'bunny',
        'scene-snowman' => 'snowman',
        'scene-umbrella' => 'umbrella',
        'scene-cloudbank' => 'cloudbank',
    ];

    private ?string $occasion = null;

    private ?string $name = null;

    public function __construct(
        private readonly FetchHolidayAction $holiday,
        private readonly FetchWeatherAction $weather,
    ) {}

    public function enabled(): bool
    {
        return ! tenantOff('header-scene');
    }

    public function occasionActive(): bool
    {
        return $this->occasion() !== '';
    }

    public function name(): string
    {
        return $this->name ??= $this->enabled()
            ? (trim($this->occasion().' '.$this->variant()) ?: Weather::scene($this->weather->peek()))
            : '';
    }

    public function newYear(): ?int
    {
        return $this->occasion() === 'scene-newyear' ? now()->year : null;
    }

    public function garland(): string
    {
        return collect(range(0, 11))
            ->map(fn (int $k) => 'Q '.(100 * $k + 50).' 55 '.(100 * $k + 100).' 20')
            ->prepend('M 0 20')
            ->implode(' ');
    }

    public function slots(): array
    {
        return array_map(fn (int $i) => [
            'class' => match ($i) {
                3, 7, 11 => 'scene-bell',
                5, 9 => 'scene-stocking',
                default => 'scene-light',
            },
            'style' => $this->style((100 * $i - 50) / 12, ($i - 1) * 0.55),
        ], range(1, 12));
    }

    public function particles(): array
    {
        return array_map(
            fn (int $i) => $this->style(3 + (($i * 37) % 94), ($i - 1) * 0.75),
            range(1, 12),
        );
    }

    public function props(): array
    {
        $tree = match ($this->variant()) {
            'scene-xmas-gifts' => ['scene-tree' => 'gifts'],
            'scene-xmas-globe' => ['scene-tree' => 'snow-globe'],
            default => [],
        };

        return array_map($this->image(...), array_replace(self::PROPS, $tree));
    }

    public function figures(): array
    {
        return array_map($this->image(...), self::FIGURES);
    }

    public function flowers(): string
    {
        return $this->image('flowers');
    }

    private function occasion(): string
    {
        return $this->occasion ??= $this->enabled() ? $this->holiday->execute() : '';
    }

    private function variant(): string
    {
        return match ($this->occasion()) {
            'scene-christmas' => match (now()->day) {
                25 => 'scene-xmas-gifts',
                26 => 'scene-xmas-globe',
                default => '',
            },
            'scene-newyear' => now()->hour >= 12 ? 'scene-newyear-pm' : '',
            default => '',
        };
    }

    private function style(float $left, float $delay): string
    {
        return 'left: '.round($left, 2)."%; animation-delay: -{$delay}s";
    }

    private function image(string $file): string
    {
        return asset("build/assets/img/occasions/{$file}.svg");
    }
}
