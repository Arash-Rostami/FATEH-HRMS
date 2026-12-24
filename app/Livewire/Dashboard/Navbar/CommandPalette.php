<?php

namespace App\Livewire\Dashboard\Navbar;

use App\Livewire\Dashboard\Tabs;
use App\Services\Search\ContentService;
use App\Services\Search\NavigationService;
use Exception;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Livewire\Component;

class CommandPalette extends Component
{
    public string $query = '';
    public array $results = [];

    /** 'navigate' = jump to a module (static list) | 'content' = search real records. */
    public string $mode = 'navigate';

    /** Expands content search past the default 6-month recency window. */
    public bool $allHistory = false;

    public function render()
    {
        return view('livewire.dashboard.navbar.top.command-palette');
    }

    public function selectResult(string $action): void
    {
        if (!empty($this->results)) {
            $selectedItem = collect($this->results)->firstWhere('action', $action);

            if ($selectedItem) {
                $this->dispatch('add-recent-search', item: $selectedItem);
            }
        }

        $parts = explode(':', $action, 2);

        if (count($parts) < 2) return;

        [$type, $target] = $parts;

        match ($type) {
            'tab' => $this->handleTab($target),
            'route' => $this->handleRoute($target),
            'url' => $this->handleUrl($target),
            'event' => $this->handleEvent($target),
            default => null,
        };
    }

    /**
     * Flip the "smart button" between navigation and full content search,
     * then re-run the current query under the new engine.
     */
    public function toggleMode(): void
    {
        $this->mode = $this->mode === 'navigate' ? 'content' : 'navigate';
        $this->allHistory = false;
        $this->results = [];
        $this->updatedQuery();
    }

    public function updatedQuery(): void
    {
        if (mb_strlen($this->query) < 2 ||! RateLimiter::attempt('cmd-search:' . auth()->id(), 60, fn () => true, 60)) {
            $this->results = [];
            return;
        }

        $results = $this->mode === 'content'
            ? app(ContentService::class)->search($this->query, $this->allHistory)
            : app(NavigationService::class)->search($this->query);

        $this->results = array_map(fn (array $result) => $result + ['href' => $this->hrefFor($result['action'] ?? '')], $results);
    }

    private function hrefFor(string $action): ?string
    {
        [$type, $target] = array_pad(explode(':', $action, 2), 2, '');

        return match ($type) {
            'tab' => route('dashboard', ['tab' => $target]),
            'route' => Route::has($target) ? route($target) : null,
            'url' => $target,
            default => null,
        };
    }

    /** Re-run the query without the recency window (whole-history content search). */
    public function searchAllHistory(): void
    {
        $this->allHistory = true;
        $this->updatedQuery();
    }

    private function handleEvent(string $target): void
    {
        $this->dispatch($target);
        $this->resetPalette();
    }

    private function handleRoute(string $target): void
    {
        try {
            $this->redirectRoute($target, navigate: true);
        } catch (Exception $e) {
            report($e);
        }
    }

    private function handleTab(string $target): void
    {
        $dashboardPath = parse_url(route('dashboard'), PHP_URL_PATH);
        $previousPath = parse_url(url()->previous(), PHP_URL_PATH);

        if ($previousPath === $dashboardPath) {
            $this->dispatch('switch-tab', tab: $target)->to(Tabs::class);
            $this->resetPalette();
            return;
        }

        $this->redirectRoute('dashboard', ['tab' => $target], navigate: true);
    }

    private function handleUrl(string $target): void
    {
        // navigate:true keeps the SPA feel; the target module reads `?open={id}`
        // via the WithRecordFocus trait and focuses the record in place.
        $this->redirect($target, navigate: true);
    }

    private function resetPalette(): void
    {
        $this->reset(['query', 'results', 'allHistory']);
        $this->dispatch('close-command-palette');
    }
}
