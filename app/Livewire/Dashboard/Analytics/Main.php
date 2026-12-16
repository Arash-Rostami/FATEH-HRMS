<?php

namespace App\Livewire\Dashboard\Analytics;

use App\Livewire\Dashboard\Analytics\Presentation\AnalyticsPresenter;
use App\Services\HrAnalyticsService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy]
class Main extends Component
{
    #[Computed(seconds: 300, cache: true)]
    public function chartSnapshot(): array
    {
        return app(HrAnalyticsService::class)->chartSnapshot();
    }

    #[Computed]
    public function chartData(): array
    {
        return $this->chartSnapshot['data'];
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.analytics.placeholder')
            ->extends('layouts.app')
            ->section('content');
    }

    public function render(): View
    {
        $timestamp = $this->chartSnapshot['generatedAt'];
        $age = $timestamp === null ? null : (int) round(max(0, Carbon::createFromTimestamp($timestamp)->diffInMinutes(now())));

        return view('livewire.dashboard.analytics', [
            'chartData' => $this->chartData,
            'presenter' => new AnalyticsPresenter(),
            'snapshotAge' => $age,
        ])->extends('layouts.app')->section('content');
    }
}
