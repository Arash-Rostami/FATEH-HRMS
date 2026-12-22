<?php

namespace App\Livewire\Dashboard\Tab;

use App\Livewire\Dashboard\Tab\Presentation\GalleryPresenter;
use App\Models\Photo;
use App\Services\Cache\ModelCacheVersion;
use App\Traits\Livewire\FocusOnRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Isolate;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Isolate]
#[Lazy]
class Gallery extends Component
{
    use FocusOnRecord;

    #[Locked]
    public array $photoIds = [];

    #[Locked]
    public string $view = 'filmstrip';

    #[Locked]
    public int $perPage = 5;

    public bool $hasMorePages = true;

    private ?Collection $loaded = null;

    public function loadInitialPhotos(): void
    {
        $this->loadPhotos($this->perPage);
    }

    public function loadMore(): void
    {
        if ($this->hasMorePages) {
            $this->loadPhotos(count($this->photoIds) + $this->perPage);
        }
    }

    public function mount(): void
    {
        $this->view = session('gallery_view_mode') === 'wall' && !tenantOff('gallery:wall') && !preg_match('/Mobi/i', (string) request()->userAgent())
            ? 'wall'
            : 'filmstrip';

        // FOCUS MODE: when arriving from the command palette with ?open={id},
        // show nothing but that single photo (respecting department visibility).
        if ($this->open && $photo = $this->getBaseQuery()->whereKey($this->open)->first()) {
            $this->view = 'filmstrip';
            $this->loaded = $photo->newCollection([$photo]);
            $this->photoIds = [$photo->id];
            $this->hasMorePages = false;
            return;
        }

        $this->open = null;
        $this->loadInitialPhotos();
    }

    #[Renderless]
    public function toggleView(string $view): void
    {
        if (!in_array($view, ['filmstrip', 'wall'], true) || tenantOff("gallery:{$view}")) {
            return;
        }

        $this->view = $view;
        session(['gallery_view_mode' => $view]);
    }

    #[Computed]
    public function photos()
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        if (empty($this->photoIds)) {
            return collect();
        }

        $idsString = implode(',', array_map('intval', $this->photoIds));

        return Photo::query()
            ->whereIn('id', $this->photoIds)
            ->orderByRaw("FIELD(id, {$idsString})")
            ->get();
    }

    public function render()
    {
        $presenter = new GalleryPresenter();

        return view('livewire.dashboard.tab.gallery', [
            'presenter' => $presenter,
            'months' => $presenter->months($this->photos, 'event_date'),
        ]);
    }

    public function placeholder(): \Illuminate\View\View
    {
        return view('livewire.dashboard.tab.gallery.placeholder');
    }

    /** Called by FocusOnRecord::clearFocus() when the user taps "show all". */
    public function restoreAfterFocus(): void
    {
        $this->hasMorePages = true;
        $this->loadInitialPhotos();
    }

    #[Computed]
    public function totalPhotos()
    {
        $dept = auth()->user()?->profile?->department_id;

        return ModelCacheVersion::remember(Photo::class, "total_count:{$dept}", now()->addMinutes(15), fn () => Photo::forViewer()->count());
    }

    private function loadPhotos(int $limit): void
    {
        $photos = $this->getBaseQuery()->take($limit + 1)->get();

        $this->hasMorePages = $photos->count() > $limit;
        $this->loaded = $photos->take($limit);
        $this->photoIds = $this->loaded->modelKeys();

        unset($this->photos);
    }

    private function getBaseQuery(): Builder
    {
        return Photo::forViewer()->orderByDesc('event_date')->orderByDesc('id');
    }
}
