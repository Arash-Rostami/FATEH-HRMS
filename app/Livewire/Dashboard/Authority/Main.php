<?php

namespace App\Livewire\Dashboard\Authority;

use App\Livewire\Dashboard\Authority\Presentation\AuthorityPresenter;
use App\Models\Authority;
use App\Models\Department;
use App\Traits\Livewire\FocusOnRecord;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Lazy]
class Main extends Component
{
    use FocusOnRecord;
    use WithPagination;

    public string $activeDept = '';

    #[Locked]
    public string $homeDept = '';
    public string $search = '';

    #[Url(as: 'tab')]
    public string $activeTab = 'manager';

    #[Locked]
    public int $perPage = 20;

    #[Computed]
    public function authorities()
    {
        return Authority::with('user.profile')
            ->when(
                $this->open,
                // FOCUS MODE: pin the listing to the single record chosen in the command palette.
                fn($q) => $q->whereKey($this->open),
                // NORMAL MODE: scope to the selected department + search.
                fn($q) => $q
                    ->where('department_id', $this->activeDept)
                    ->search($this->search)
                    ->latest()
            )
            ->paginate(max(1, min($this->perPage, 100)));
    }

    #[Computed]
    public function currentDepartment(): ?Department
    {
        return $this->departments->firstWhere('code', $this->activeDept);
    }

    #[Computed]
    public function departments()
    {
        return Authority::cachedDepartments();
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + 20, 100);
    }

    public function mount(): void
    {
        if ($this->open) {
            $this->perPage = max($this->perPage, 50);
        }
        $this->perPage = max(1, min($this->perPage, 100));
        $this->activeTab = $this->supportedTab($this->activeTab);
        $this->homeDept = auth()->user()->profile?->department_id ?? '';
        $this->activeDept = $this->homeDept;
    }

    public function render()
    {
        return view('livewire.dashboard.authority', [
            'presenter' => new AuthorityPresenter(),
        ])->extends('layouts.app')->section('content');
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.authority.placeholder', [
            'tab' => request()->query('tab', 'manager'),
        ])
            ->extends('layouts.app')
            ->section('content');
    }

    public function setDept(string $code): void
    {
        $this->open = null;
        $this->activeDept = $code;
        $this->resetPage();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $this->supportedTab($tab);
    }

    private function supportedTab(string $tab): string
    {
        return $tab === 'employee' ? 'employee' : 'manager';
    }

    #[Computed]
    public function totalCount(): int
    {
        return Authority::cachedCount();
    }

    public function updatedSearch(): void
    {
        $this->open = null;
        $this->resetPage();
    }

    protected function recordFocusType(): string
    {
        return 'authority';
    }
}
