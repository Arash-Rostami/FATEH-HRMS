<?php

namespace App\Livewire\Dashboard\Tab;

use App\Livewire\Dashboard\Tab\Presentation\TabPresenter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;
use function Livewire\store;

#[Lazy]
class Home extends Component
{

    public ?array $tools = [];
    public string $teamSearch = '';
    public int $teamSkip = 5;
    public int $teamShowCount = 10;
    public bool $teamOpen = false;

    #[Computed]
    public function modules(): array
    {
        return Config::get('modules', []);
    }

    #[Computed]
    public function stats(): array
    {
        return (new TabPresenter())->stats();
    }

    #[Computed]
    public function teamPulse(): Collection
    {
        return (new TabPresenter())->teamPulse();
    }

    #[Computed]
    public function remainingTeam(): Collection
    {
        $pool = $this->teamPulse->skip($this->teamSkip)->values();

        if ($this->teamSearch !== '') {
            $needle = mb_strtolower($this->teamSearch);
            $pool = $pool->filter(fn ($u) => str_contains(mb_strtolower($u->casual_name), $needle))->values();
        }

        return $pool;
    }

    public function openTeamSearch(int $skip): void
    {
        $this->teamSkip = $skip;
        $this->teamSearch = '';
        $this->teamShowCount = 10;
        $this->teamOpen = true;
        store($this)->set('skipRender', false);
        $this->dispatch('open-team-search');
    }

    public function loadMoreTeam(): void
    {
        $this->teamShowCount += 10;
    }

    #[On('home-stats-changed')]
    #[On('reminder-changed')]
    public function refreshStats(): void
    {
        TabPresenter::forgetStats();
        $this->redrawOnly('home-stats', 'home-pulse');
    }

    #[On('presence-changed')]
    public function refreshTeamPulse(): void
    {
        $this->redrawOnly('home-pulse');
    }

    private function redrawOnly(string ...$islands): void
    {
        if ($this->teamOpen || $this->getIslands() === []) {
            return;
        }

        $this->skipRender();

        foreach ($islands as $island) {
            $this->renderIsland($island);
        }
    }

    public function updatedTeamSearch(): void
    {
        $this->teamShowCount = 10;
    }

    public function render()
    {
        $presenter = new TabPresenter();
        $gadgetCatalog = $presenter->heroGadgetCatalog();
        $picker = $presenter->gadgetPicker($gadgetCatalog);

        return view('livewire.dashboard.tab.home', [
            'updatedAt' => $presenter->recentUpdate(),
            'gadgetMulti' => $picker['multi'],
            'gadgetRows' => $picker['rows'],
            'gadgetTabs' => $picker['tabs'],
            'tools' => $presenter->tools(),
            'stats' => $this->stats,
            'shortcuts' => $presenter->shortcuts(),
            'teamPulse' => $this->teamPulse,
            'gadgetCatalog' => $gadgetCatalog,
        ]);
    }

    public function placeholder(): \Illuminate\View\View
    {
        return view('livewire.dashboard.tab.home.placeholder');
    }
}
