<?php

namespace App\Livewire\Dashboard\Profile;

use App\Livewire\Dashboard\Profile\Presentation\ProfilePresenter;
use App\Services\Menu\BadgeLegendCatalog;
use App\Services\Menu\StateService;
use App\Traits\Livewire\HasFocusMode;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Lazy]
class Main extends Component
{
    use HasFocusMode;

    #[Url(as: 'tab')]
    public string $activeTab = 'info';

    public function mount(): void
    {
        if (!array_key_exists($this->activeTab, (new ProfilePresenter())->tabs())) {
            $this->activeTab = 'info';
        }
    }

    public function confirmAction(string $event): void
    {
        $this->dispatch($event);
    }

    public function render()
    {
        $presenter = new ProfilePresenter();
        $user = $this->user;

        return view('livewire.dashboard.profile', [
            'user'           => $user,
            'completion'     => $presenter->completion($user),
            'missingFields'  => $presenter->missingFieldLabels($user),
            'avatarImage'    => $presenter->avatarUrl($user),
            'position'       => $presenter->position($user),
            'departmentName' => $presenter->departmentName($user),
            'divisionName'   => $presenter->divisionName($user),
            'sectionName'    => $presenter->sectionName($user),
            'memberSince'    => $presenter->memberSince($user),
            'bioSnippet'     => $presenter->bioSnippet($user),
            'lastSeen'       => $presenter->lastSeen($user),
            'tabs'           => $presenter->tabs(),
            'expiringTokens' => app(StateService::class)->get()['profile-controller'] ?? false,
            'badgeLegendGroups' => BadgeLegendCatalog::grouped(),
        ])->extends('layouts.app')->section('content');
    }

    #[On('profile-saved')]
    public function refreshHeader(): void
    {
        unset($this->user);
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = array_key_exists($tab, (new ProfilePresenter())->tabs()) ? $tab : 'info';
    }

    public function jumpToMissing(int $step, string $field): void
    {
        $allowed = collect((new ProfilePresenter())->missingFieldLabels($this->user))->pluck('field')->filter()->all();

        if (!in_array($field, $allowed, true) || $step < 1 || $step > 3) {
            return;
        }

        $this->setTab('info');
        $this->dispatch('profile-invalid', step: $step, field: $field);
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.profile.placeholder')
            ->extends('layouts.app')
            ->section('content');
    }

    #[Computed]
    public function user()
    {
        return Auth::user();
    }
}
