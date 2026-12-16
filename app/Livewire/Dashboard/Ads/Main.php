<?php

namespace App\Livewire\Dashboard\Ads;

use App\Livewire\Dashboard\Ads\Presentation\AdPresenter;
use App\Models\Ad;
use App\Traits\Livewire\FocusOnRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Lazy]
class Main extends Component
{
    use FocusOnRecord;

    private const FILTERS = ['active', 'archived'];
    private const PAGE_SIZE = 12;

    #[Locked]
    public int $page = 1;

    public string $activeFilter = 'active';
    public string $search = '';

    #[Computed]
    public function ads()
    {
        return $this->adsPage->take($this->page * self::PAGE_SIZE);
    }

    #[Computed]
    public function hasMoreAds(): bool
    {
        return !$this->open && $this->adsPage->count() > $this->page * self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        if ($this->hasMoreAds) {
            $this->page++;
            unset($this->adsPage, $this->ads, $this->hasMoreAds);
        }
    }

    #[Computed]
    protected function adsPage()
    {
        $search = trim($this->search);

        return Ad::query()
            ->when(
                $this->open,
                // FOCUS MODE: pin the listing to the single record chosen in the command palette.
                fn(Builder $q) => $q->whereKey($this->open),
                // NORMAL MODE: apply the active/archived filter + search.
                fn(Builder $q) => $q
                    ->when($this->activeFilter === 'archived', fn(Builder $query) => $query->inactive(), fn(Builder $query) => $query->active())
                    ->when($search !== '', function (Builder $query) use ($search) {
                        $query->where(fn(Builder $s) => $s
                            ->where('position', 'like', "%{$search}%")
                            ->orWhere('skill', 'like', "%{$search}%")
                            ->orWhere('certificate', 'like', "%{$search}%"));
                    })
                    ->latest()
                    ->orderByDesc('id')
            )
            ->limit($this->open ? 1 : $this->page * self::PAGE_SIZE + 1)
            ->get();
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.ads.placeholder')
            ->extends('layouts.app')
            ->section('content');
    }

    public function render()
    {
        return view('livewire.dashboard.ads', ['presenter' => new AdPresenter()])
            ->extends('layouts.app')
            ->section('content');
    }

    public function setFilter(string $filter)
    {
        if (! in_array($filter, self::FILTERS, true)) {
            return;
        }

        $this->activeFilter = $filter;
        $this->updatedActiveFilter($filter);
    }

    public function updatedActiveFilter(string $filter): void
    {
        $this->open = null;
        $this->restoreAfterFocus();

        if (! in_array($filter, self::FILTERS, true)) {
            $this->activeFilter = 'active';
        }
    }

    #[Computed]
    public function stats()
    {
        $counts = Ad::getActiveCounts();

        return [
            'active' => $counts['active'],
            'archived' => $counts['inactive'],
        ];
    }

    public function updatedSearch(): void
    {
        $this->open = null;
        $this->restoreAfterFocus();
    }

    protected function restoreAfterFocus(): void
    {
        $this->page = 1;
        unset($this->adsPage, $this->ads, $this->hasMoreAds);
    }

    protected function recordFocusType(): string { return 'ad'; }
}
