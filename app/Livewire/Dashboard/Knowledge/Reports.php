<?php

namespace App\Livewire\Dashboard\Knowledge;

use App\Models\Department;
use App\Models\Report;
use App\Traits\Livewire\FocusOnRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Isolate;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Isolate]
#[Lazy]
class Reports extends Component
{
    use FocusOnRecord;

    private const MAX_PER_PAGE = 100;

    #[Locked]
    public int $perPage = 5;
    #[Locked]
    public string $view = 'list';
    public string $search = '';
    public string $activeFilter = 'all';
    public bool $showModal = false;
    public ?int $activeReportId = null;

    private ?Collection $reportsPage = null;

    #[Renderless]
    public function download(int $id)
    {
        $report = $this->visibleReportsQuery()->whereKey($id)->first();

        if (!$report) {
            $this->dispatch('toast', message: 'گزارش در دسترس نیست.', type: 'error');
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($report->file_path)) {
            return $disk->download($report->file_path);
        }

        $localPath = storage_path('app/' . $report->file_path);
        if (file_exists($localPath)) {
            return response()->download($localPath);
        }

        if (file_exists(public_path($report->file_path))) {
            return response()->download(public_path($report->file_path));
        }

        $this->dispatch('toast', message: 'فایل گزارش پیدا نشد.', type: 'error');
    }

    #[Renderless]
    public function reportDescription(int $id): string
    {
        return (string) $this->visibleReportsQuery()->whereKey($id)->value('description');
    }

    public function focusRecord(int $id): bool
    {
        $report = $this->visibleReportsQuery()->whereKey($id)->first();

        if (!$report) {
            return false;
        }

        $this->activeReportId = $id;
        $this->showModal = true;
        $this->dispatch('open-knowledge-report', report: $report->preview());

        return true;
    }

    public function loadMore()
    {
        $this->perPage = min($this->perPage + 10, self::MAX_PER_PAGE);
        $this->reportsPage = null;
        unset($this->reports, $this->hasMorePages);
    }

    public function mount(?int $open = null)
    {
        $this->open = $open;
        $this->view = session('reports_view_mode', $this->view);
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.knowledge.reports.placeholder');
    }

    public function render()
    {
        return view('livewire.dashboard.knowledge.reports');
    }

    #[Computed]
    public function reports()
    {
        return $this->loadReportsPage()->take($this->perPage)->values();
    }

    #[Computed]
    public function hasMorePages()
    {
        return $this->perPage < self::MAX_PER_PAGE && $this->loadReportsPage()->count() > $this->perPage;
    }

    private function loadReportsPage(): Collection
    {
        if ($this->reportsPage) {
            return $this->reportsPage;
        }

        $departments = Department::getCachedModels();

        return $this->reportsPage = $this->scopedReportsQuery()
            ->orderByDesc('pinned')
            ->latest()
            ->take($this->perPage + 1)
            ->get()
            ->each(fn (Report $report) => $report->setRelation('department', $departments->get($report->department_id)));
    }

    protected function scopedReportsQuery()
    {
        $term = addcslashes(Str::limit($this->search, 100, ''), '%_\\');

        return $this->visibleReportsQuery()
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', "%{$term}%")->orWhere('description', 'like', "%{$term}%")))
            ->when($this->activeFilter !== 'all', fn ($q) => $q->where('department_id', $this->activeFilter));
    }

    protected function visibleReportsQuery()
    {
        return Report::forViewer()->notExpired();
    }

    #[Computed]
    public function departmentCounts()
    {
        return $this->visibleReportsQuery()->toBase()->selectRaw('department_id, count(*) as total')->groupBy('department_id')->get();
    }

    #[Computed]
    public function departments()
    {
        $codes = $this->departmentCounts->pluck('department_id');

        return Department::getCachedModels()
            ->filter(fn ($model, $code) => $codes->contains($code))
            ->values();
    }

    #[Renderless]
    public function toggleView($view)
    {
        if (in_array($view, ['card', 'list'])) {
            $this->view = $view;
            session(['reports_view_mode' => $view]);
        }
    }

    #[Computed]
    public function totalReports()
    {
        return (int) $this->departmentCounts->sum('total');
    }
}
