<?php

namespace App\Livewire\Dashboard\Dms;

use App\Livewire\Dashboard\Dms\Actions\ConfirmReadAction;
use App\Livewire\Dashboard\Dms\Presentation\DmsPresenter;
use App\Models\DMS;
use App\Models\Read;
use App\Services\Cache\ModelCacheVersion;
use App\Traits\Livewire\FocusOnRecord;
use App\Traits\Livewire\HasDateSpan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\Response;

#[Lazy]
class Main extends Component
{
    use FocusOnRecord;
    use HasDateSpan;

    private const FILTER_LABELS = ['type' => 'دسته بندی'];

    private const SORT_COLUMNS = [
        'updated' => 'updated_at',
        'title' => 'title',
        'code' => 'code',
    ];

    private const MAX_FILTERS = 20;

    #[Url(as: 'tab')]
    public string $activeTab = 'systematic';
    public string $search = '';
    public array $activeFilter = [];
    public string $sort = 'updated';
    public string $sortDir = 'desc';
    public ?string $pendingFilter = null;
    #[Locked]
    public int $perPage = 10;
    public bool $hasMorePages = true;
    #[Locked]
    public array $docIds = [];

    public function confirmRead(int $docId, ConfirmReadAction $action): void
    {
        if (!$action->execute($docId)) {
            $this->dispatch('toast', message: 'سند دیگر در دسترس نیست', type: 'warning');
            $this->resetAndReload();
            return;
        }

        $this->refreshReadState();
    }

    #[Computed]
    protected function userReads(): Collection
    {
        return Read::where('user_id', auth()->id())->get(['document_id', 'read', 'read_count']);
    }

    #[Computed]
    public function confirmedDocs(): array
    {
        return $this->userReads
            ->where('read', true)
            ->pluck('document_id')
            ->unique()
            ->toArray();
    }

    #[Computed]
    public function readCounts(): array
    {
        return $this->userReads
            ->pluck('read_count', 'document_id')
            ->toArray();
    }

    #[Computed]
    public function docs()
    {
        if (empty($this->docIds)) {
            return collect();
        }

        $safeIds = array_map('intval', $this->docIds);
        $idsString = implode(',', $safeIds);

        return DMS::query()
            ->whereIn('id', $safeIds)
            ->orderByRaw("FIELD(id, {$idsString})")
            ->get();
    }

    public function filterGroupLabel(string $key): string
    {
        return self::FILTER_LABELS[$key] ?? $key;
    }

    #[Computed]
    public function filterGroups(): array
    {
        return ModelCacheVersion::remember(
            DMS::class,
            'filter_groups:' . $this->activeTab . ':' . (int) auth()->id(),
            now()->addMinutes(15),
            function () {
                $groups = [];

                $this->visibleTabQuery()
                    ->get()
                    ->each(function ($item) use (&$groups) {
                        foreach (['type', 'Type'] as $k) {
                            foreach ((array)($item->extra[$k] ?? []) as $v) {
                                if ($v) {
                                    $groups['type'][] = $v;
                                }
                            }
                        }
                        foreach (($item->tags ?? []) as $key => $vals) {
                            $group = strtolower($key);
                            foreach ((array)$vals as $v) {
                                if ($v) {
                                    $groups[$group][] = $v;
                                }
                            }
                        }
                    });

                return array_map(fn($v) => array_values(array_unique($v)), $groups);
            }
        );
    }

    public function getAuthorizedFile(string $filename): Response
    {
        $doc = $this->servableDocs()->where('file', $filename)->first();

        if (!$doc) {
            return $this->getAuthorizedExtraFile($filename);
        }

        return $this->serveFile(Storage::disk('public')->path($doc->file), $doc->downloadNameFor($doc->file));
    }

    private function servableDocs(): Builder
    {
        return auth()->user()?->hasElevatedRole() ? DMS::query() : DMS::visibleToUser();
    }

    public function getAuthorizedExtraFile(string $filename): Response
    {
        $doc = $this->servableDocs()->whereJsonContains('extra_files', $filename)->first();

        if (!$doc) {
            return $this->notFound();
        }

        $disk = Storage::disk('public');
        $filePath = $disk->path($filename);
        $realPath = realpath($filePath);
        $diskRoot = realpath($disk->path(''));

        if ($realPath === false || $diskRoot === false || $realPath === $diskRoot || !str_starts_with($realPath, $diskRoot . DIRECTORY_SEPARATOR)) {
            return $this->notFound();
        }

        return $this->serveFile($filePath, $doc->downloadNameFor($filename));
    }

    public function incrementRead(int $docId, ConfirmReadAction $action): void
    {
        $action->execute($docId, increment: true);
        $this->refreshReadState();
    }

    public function sortBy(string $column): void
    {
        if (!array_key_exists($column, self::SORT_COLUMNS)) {
            return;
        }

        if ($this->sort === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->sortDir = 'asc';
        }

        $this->resetAndReload();
    }

    public function togglePendingFilter(string $which): void
    {
        if (!in_array($which, ['receive', 'read'], true)) {
            return;
        }

        $this->pendingFilter = $this->pendingFilter === $which ? null : $which;
        $this->resetAndReload();
    }

    public function clearPendingFilter(): void
    {
        if ($this->pendingFilter === null) {
            return;
        }

        $this->pendingFilter = null;
        $this->resetAndReload();
    }

    public function resetSort(): void
    {
        if ($this->sort === 'updated' && $this->sortDir === 'desc') {
            return;
        }

        $this->sort = 'updated';
        $this->sortDir = 'desc';
        $this->resetAndReload();
    }

    protected function afterDateSpanChange(): void
    {
        $this->resetAndReload();
    }

    public function loadInitialDocs(): void
    {
        $ids = $this->matchingDocIds();
        $this->docIds = array_slice($ids, 0, $this->perPage);
        $this->hasMorePages = count($ids) > $this->perPage;
        unset($this->docs);
    }

    public function loadMore(): void
    {
        if (!$this->hasMorePages) {
            return;
        }

        if ($this->dateParts() !== $this->appliedDateParts) {
            [$this->fromYear, $this->fromMonth, $this->fromDay, $this->toYear, $this->toMonth, $this->toDay] = $this->appliedDateParts;
            $this->loadInitialDocs();
            return;
        }

        $ids = $this->matchingDocIds();
        $newIds = array_slice($ids, count($this->docIds), $this->perPage);

        if (empty($newIds)) {
            $this->hasMorePages = false;
            return;
        }

        $this->docIds = array_merge($this->docIds, $newIds);
        $this->hasMorePages = count($this->docIds) < count($ids);
        unset($this->docs);
    }

    public function mount(): void
    {
        $this->activeTab = $this->validTab($this->activeTab);
        $this->appliedDateParts = $this->dateParts();

        if ($this->open && DMS::visibleToUser()->whereKey($this->open)->exists()) {
            $this->docIds = [$this->open];
            $this->hasMorePages = false;
            return;
        }

        $this->open = null;
        $this->loadInitialDocs();
    }

    #[On('confirmation-confirmed')]
    public function onConfirmationConfirmed(string $method, int $params, ConfirmReadAction $action): void
    {
        if ($method !== 'confirmRead' || !$action->execute($params)) {
            $this->dispatch('toast', message: 'سند دیگر در دسترس نیست', type: 'warning');
            $this->resetAndReload();
            return;
        }

        $this->refreshReadState();
    }

    #[Computed]
    public function readDocs(): array
    {
        return $this->userReads
            ->where('read', true)
            ->where('read_count', '>', 0)
            ->pluck('document_id')
            ->unique()
            ->toArray();
    }

    #[Computed]
    protected function visibleDocIds(): array
    {
        return $this->visibleTabQuery()->pluck('id')->all();
    }

    #[Computed]
    public function readPendingCount(): int
    {
        return count(array_diff(array_intersect($this->visibleDocIds, $this->confirmedDocs), $this->readDocs));
    }

    #[Computed]
    public function receivePendingCount(): int
    {
        return count(array_diff($this->visibleDocIds, $this->confirmedDocs));
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.dms.placeholder', [
            'tab' => request()->query('tab', 'systematic'),
        ])
            ->extends('layouts.app')
            ->section('content');
    }

    public function render()
    {
        $this->activeTab = $this->validTab($this->activeTab);

        return view('livewire.dashboard.dms')
            ->extends('layouts.app')
            ->section('content');
    }

    #[Computed]
    public function presenter(): DmsPresenter
    {
        return new DmsPresenter();
    }

    public function restoreAfterFocus(): void
    {
        $this->hasMorePages = true;
        $this->loadInitialDocs();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $this->validTab($tab);
        $this->search = "";
        $this->activeFilter = [];
        $this->pendingFilter = null;
        $this->dateBasis = 'updated';
        $this->fromYear = $this->fromMonth = $this->fromDay = $this->toYear = $this->toMonth = $this->toDay = null;
        $this->appliedBasis = 'updated';
        $this->appliedDateParts = $this->dateParts();
        $this->resetAndReload();
    }

    #[Computed]
    public function totalDocs(): int
    {
        return count($this->visibleDocIds);
    }

    public function updatedActiveFilter(): void
    {
        $this->resetAndReload();
    }

    public function toggleFilter(string $token): void
    {
        $current = array_filter($this->activeFilter, 'is_string');

        $this->activeFilter = in_array($token, $current, true)
            ? array_values(array_filter($current, fn($t) => $t !== $token))
            : array_slice([...$current, $token], 0, self::MAX_FILTERS);

        $this->resetAndReload();
    }

    public function updatedSearch(): void
    {
        $this->resetAndReload();
    }

    protected function recordFocusType(): string
    {
        return 'dms';
    }

    private function validTab(string $tab): string
    {
        return in_array($tab, ['systematic', 'non_systematic'], true) ? $tab : 'systematic';
    }

    private function applyTabFilter(Builder $query): Builder
    {
        return $this->activeTab === 'systematic' ? $query->systematic() : $query->nonSystematic();
    }

    private function visibleTabQuery(): Builder
    {
        return $this->applyTabFilter(DMS::visibleToUser());
    }

    private function selectedFilters(): array
    {
        $groups = [];

        foreach (array_slice($this->activeFilter, 0, self::MAX_FILTERS) as $token) {
            if (is_string($token) && str_contains($token, '|')) {
                [$key, $value] = explode('|', $token, 2);
                $groups[$key][] = $value;
            }
        }

        return $groups;
    }

    private function getBaseQuery(): Builder
    {
        [$sortCol, $sortDir] = $this->validSort();

        return $this->visibleTabQuery()
            ->when($this->search !== '', function ($query) {
                $needle = $this->search;
                $escapedNeedle = trim(json_encode($needle), '"');

                return $query->where(function ($q) use ($needle, $escapedNeedle) {
                    $q->whereRaw('INSTR(title, ?) > 0', [$needle])
                        ->orWhereRaw('INSTR(code, ?) > 0', [$needle])
                        ->orWhereRaw('INSTR(version, ?) > 0', [$needle])
                        ->orWhereRaw('INSTR(revision, ?) > 0', [$needle])
                        ->orWhereJsonContains('extra->category', $needle)
                        ->orWhereJsonContains('extra->Category', $needle)
                        ->orWhereJsonContains('extra->type', $needle)
                        ->orWhereJsonContains('extra->Type', $needle)
                        ->orWhereRaw('INSTR(CAST(extra AS CHAR), ?) > 0', [$needle])
                        ->orWhereRaw('INSTR(CAST(tags AS CHAR), ?) > 0', [$needle]);

                    if ($escapedNeedle !== $needle) {
                        $q->orWhereRaw('INSTR(CAST(extra AS CHAR), ?) > 0', [$escapedNeedle])
                            ->orWhereRaw('INSTR(CAST(tags AS CHAR), ?) > 0', [$escapedNeedle]);
                    }
                });
            })
            ->when(
                $this->selectedFilters()['type'] ?? null,
                fn($query, $values) => $query->where(function ($q) use ($values) {
                    foreach ($values as $value) {
                        $q->orWhere(fn($w) => $w
                            ->whereJsonContains('extra->type', $value)
                            ->orWhereJsonContains('extra->Type', $value)
                            ->orWhereJsonContains('tags->type', $value)
                            ->orWhereJsonContains('tags->Type', $value)
                        );
                    }
                })
            )
            ->when($this->dateSpan(), fn($query, $span) => $query->whereBetween($span[0], [$span[1], $span[2]]))
            ->when($this->pendingFilter === 'receive', fn($query) => $query->whereNotIn('id', $this->confirmedDocs))
            ->when($this->pendingFilter === 'read', fn($query) => $query->whereIn('id', $this->confirmedDocs)->whereNotIn('id', $this->readDocs))
            ->orderByRaw($this->readPriorityExpression(), [auth()->id()])
            ->orderBy($sortCol, $sortDir)
            ->orderBy('id', 'desc');
    }

    private function readPriorityExpression(): string
    {
        return "COALESCE(
            (SELECT CASE WHEN read_count = 0 THEN 1 ELSE 2 END
                FROM `reads`
                WHERE `reads`.document_id = dms.id AND `reads`.user_id = ?
                LIMIT 1),
            0
        ) ASC";
    }

    private function validSort(): array
    {
        $col = self::SORT_COLUMNS[$this->sort] ?? 'updated_at';
        $dir = strtolower($this->sortDir) === 'asc' ? 'asc' : 'desc';

        return [$col, $dir];
    }

    private function matchingDocIds(): array
    {
        $query = $this->getBaseQuery();

        $tagGroups = array_diff_key($this->selectedFilters(), ['type' => true]);

        if (!$tagGroups) {
            return $query->pluck('id')->all();
        }

        $ids = [];

        foreach ($query->select(['id', 'tags'])->cursor() as $doc) {
            foreach ($tagGroups as $key => $values) {
                if (!self::tagMatches($doc->tags, array_unique([$key, ucfirst($key)]), $values)) {
                    continue 2;
                }
            }

            $ids[] = $doc->id;
        }

        return $ids;
    }

    private static function tagMatches(?array $tags, array $variants, array $values): bool
    {
        foreach ($variants as $variant) {
            $tagValue = $tags[$variant] ?? null;

            if ($tagValue === null) {
                continue;
            }

            foreach ($values as $value) {
                if (is_array($tagValue) ? in_array($value, $tagValue, true) : $tagValue === $value) {
                    return true;
                }
            }
        }

        return false;
    }

    private function notFound(): Response
    {
        return response()->view('errors.document-not-found', [], 404);
    }

    private function refreshReadState(): void
    {
        unset($this->userReads, $this->confirmedDocs, $this->readDocs, $this->readCounts);
    }

    private function resetAndReload(): void
    {
        $this->open = null;
        $this->loadInitialDocs();
    }

    private function serveFile(string $filePath, string $name): Response
    {
        if (!file_exists($filePath) || !is_file($filePath)) {
            return $this->notFound();
        }

        $response = response()->file($filePath)->setContentDisposition(
            strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'pdf' ? 'inline' : 'attachment',
            $name,
        );
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
