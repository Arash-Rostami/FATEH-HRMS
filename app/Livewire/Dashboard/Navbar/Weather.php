<?php

namespace App\Livewire\Dashboard\Navbar;

use App\Livewire\Dashboard\Navbar\Actions\FetchWeatherAction;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Defer;
use Livewire\Component;

#[Defer]
class Weather extends Component
{
    #[Computed]
    public function weatherData(): array
    {
        return app(FetchWeatherAction::class)->execute();
    }

    public function placeholder(): string
    {
        return <<<'HTML'
        <div class="flex items-center gap-2">
            <div class="w-[18px] h-[18px] rounded-full bg-[var(--md-sys-color-on-primary)]/25 animate-pulse"></div>
            <div class="w-8 h-3 rounded bg-[var(--md-sys-color-on-primary)]/25 animate-pulse"></div>
        </div>
        HTML;
    }

    public function render(): View
    {
        return view('livewire.dashboard.navbar.top.weather', [
            'weatherData' => $this->weatherData,
        ]);
    }

    public static function scene(array $weather): string
    {
        if (! is_numeric($weather['temperature'] ?? null)) {
            return '';
        }

        return match ($weather['weather'] ?? '') {
            'Rain' => 'scene-rain',
            'Drizzle' => 'scene-drizzle',
            'Thunderstorm' => 'scene-rain scene-thunderstorm',
            'Snow' => 'scene-snow',
            'Clouds', 'Mist', 'Haze', 'Fog' => 'scene-cloudy',
            default => '',
        };
    }
}
