<?php

namespace App\Livewire\Dashboard\Tab;

use App\Livewire\Dashboard\Tab\Presentation\LinkPresenter;
use App\Models\Link;
use App\Traits\Livewire\FocusOnRecord;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Isolate;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Isolate]
#[Lazy]
class Links extends Component
{
    use FocusOnRecord;

    public string $search = '';

    #[Locked]
    public string $view = 'rail';

    #[Locked]
    public string $mobileSection = 'internal';

    #[Computed]
    public function externalLinks()
    {
        if ($this->open) {
            return $this->externalLinksSource->where('id', $this->open)->values();
        }

        return $this->filterBySearch($this->externalLinksSource);
    }

    #[Computed]
    public function externalLinksSource()
    {
        return Link::cachedExternal();
    }

    #[Computed]
    public function internalLinks()
    {
        if ($this->open) {
            return $this->internalLinksSource->where('id', $this->open)->values();
        }

        return $this->filterBySearch($this->internalLinksSource);
    }

    #[Computed]
    public function internalLinksSource()
    {
        return Link::cachedInternal();
    }

    private function filterBySearch(Collection $links): Collection
    {
        if ($this->search === '') {
            return $links;
        }

        $needle = mb_strtolower(trim($this->search));

        return $links->filter(
            fn(Link $link) => str_contains(mb_strtolower($link->url_title ?? ''), $needle)
                || str_contains(mb_strtolower($link->url_description ?? ''), $needle)
        )->values();
    }

    public function mount(): void
    {
        $view = session('links_view_mode', 'rail');
        $this->view = in_array($view, ['rail', 'launch'], true) && !tenantOff("links:{$view}") ? $view : 'rail';

        if ($this->open && !$this->internalLinksSource->contains('id', $this->open)) {
            $this->externalLinksSource->contains('id', $this->open)
                ? $this->mobileSection = 'external'
                : $this->open = null;
        }
    }

    #[Renderless]
    public function toggleView(string $view): void
    {
        if (!in_array($view, ['rail', 'launch'], true) || tenantOff("links:{$view}")) {
            return;
        }

        $this->view = $view;
        session(['links_view_mode' => $view]);
    }

    public function updatedSearch(): void
    {
        $this->open = null;
    }

    public function render()
    {
        return view('livewire.dashboard.tab.links', ['linkPresenter' => new LinkPresenter()]);
    }

    public function placeholder(): \Illuminate\View\View
    {
        return view('livewire.dashboard.tab.links.placeholder');
    }

    #[Computed]
    public function totalLinks()
    {
        return $this->externalLinksSource->count() + $this->internalLinksSource->count();
    }
}
