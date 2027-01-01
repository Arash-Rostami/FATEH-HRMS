<?php

namespace App\Livewire\Dashboard\Form;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use App\Traits\Livewire\FocusOnRecord;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Lazy]
class Main extends Component
{
    use FocusOnRecord;

    private const PER_PAGE = 10;

    #[Url(as: 'tab')]
    public string $tab = 'forms';

    public string $search = '';

    #[Url(as: 'form')]
    public ?int $shared = null;

    #[Locked]
    public int $perPage = self::PER_PAGE;

    #[Locked]
    public ?int $formId = null;

    #[Locked]
    public ?int $submissionId = null;

    #[Locked]
    public bool $listing = false;

    #[Url]
    public ?int $review = null;

    #[Locked]
    public ?string $preview = null;

    #[Computed]
    public function forms(): Collection
    {
        return Form::query()
            ->select(['id', 'closes_at', 'created_at'])
            ->withLiveTitle()
            ->withMax(['submissions as last_sent_at' => fn(Builder $query) => $this->mine($query)
                ->where('status', '!=', FormSubmissionStatus::Cancelled)], 'submitted_at')
            ->withMax(['submissions as draft_edited_at' => fn(Builder $query) => $this->mine($query)
                ->where('status', FormSubmissionStatus::Draft)], 'updated_at')
            ->addSelect([
                'last_status' => $this->mine(FormSubmission::query())
                    ->select('status')
                    ->whereColumn('form_id', 'forms.id')
                    ->whereNotIn('status', [FormSubmissionStatus::Draft, FormSubmissionStatus::Cancelled])
                    ->latest('submitted_at')
                    ->limit(1),
                'live_settings' => Form::query()->from('forms as published')
                    ->select('published.settings')
                    ->whereColumn('published.id', 'forms.live_id'),
            ])
            ->availableTo(Auth::user())
            ->when($this->search !== '', $this->titled('live'))
            ->orderByDesc('id')
            ->limit($this->perPage + 1)
            ->get();
    }

    #[Computed]
    public function submissions(): Collection
    {
        return $this->mine(FormSubmission::query())
            ->withoutUnsentCancelled()
            ->when($this->search !== '', $this->titled('revision'))
            ->with('revision:id,title')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($this->perPage + 1)
            ->get(['id', 'form_id', 'revision_id', 'status', 'report_date', 'updated_at']);
    }

    #[Computed]
    public function waiting(): Collection
    {
        return FormSubmission::query()
            ->waitingFor(Auth::user())
            ->when($this->search !== '', $this->titled('revision'))
            ->with('revision:id,title', 'user:id,name')
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit($this->perPage + 1)
            ->get(['id', 'form_id', 'revision_id', 'user_id', 'status', 'report_date', 'updated_at']);
    }

    #[Computed]
    public function publishing(): Collection
    {
        return Form::query()
            ->waitingForPublishApproval(Auth::user())
            ->when($this->search !== '', fn(Builder $query) => $query->whereRaw('INSTR(title, ?) > 0', [$this->search]))
            ->orderBy('id')
            ->limit($this->perPage + 1)
            ->get(['id', 'title', 'awaiting']);
    }

    #[Computed]
    public function approverNames(): Collection
    {
        return User::getCachedActiveOptions();
    }

    public function switchTab(string $tab): void
    {
        $this->tab = in_array($tab, ['mine', 'waiting'], true) ? $tab : 'forms';
        $this->perPage = self::PER_PAGE;
        $this->search = '';
        $this->listing = true;
    }

    public function updatedSearch(): void
    {
        $this->perPage = self::PER_PAGE;
    }

    public function loadMore(): void
    {
        $next = $this->perPage + self::PER_PAGE;
        $this->perPage = $this->tab === 'waiting' ? $next : min($next, 100);
    }

    public function mount(): void
    {
        $this->formId ??= $this->shared;

        if ($this->review) $this->openPreview($this->review);
    }

    public function openPreview(int $id): void
    {
        $this->review = null;
        $this->tab = 'waiting';
        $row = $this->publishing->firstWhere('id', $id)
            ?? Form::query()->waitingForPublishApproval(Auth::user())->find($id, ['id', 'awaiting']);

        if (!$row) return;

        $this->formId = $id;
        $this->preview = $row->awaiting['token'];
        $this->submissionId = $this->shared = null;
        $this->listing = false;
    }

    public function restoreAfterFocus(): void
    {
        $this->shared = null;
    }

    public function openForm(int $id): void
    {
        $this->formId = $id;
        $this->submissionId = $this->shared = $this->preview = null;
        $this->listing = false;
    }

    public function openSubmission(int $id): void
    {
        $this->focusRecord($id);
    }

    public function focusRecord(int $id): bool
    {
        $row = FormSubmission::query()
            ->with('revision:id,settings')
            ->find($id, ['id', 'form_id', 'revision_id', 'user_id', 'status', 'awaiting', 'submitted_at']);

        if (!$row || !FormAccessPolicy::canView($row, Auth::user())) return false;

        $own = $row->user_id === Auth::id();

        if ($row->status === FormSubmissionStatus::Cancelled && (!$own || !$row->submitted_at)) return false;

        $draft = $own && $row->status === FormSubmissionStatus::Draft;
        $fix = $own && FormAccessPolicy::canResubmit($row, Auth::user());
        $this->formId = $draft || $fix ? (int) $row->form_id : null;
        $this->submissionId = $draft ? null : $row->id;
        $this->preview = null;
        $this->listing = false;

        if ($this->tab === 'forms' && !$draft) {
            $this->tab = $own ? 'mine' : 'waiting';
            $this->search = '';
        }

        $this->shared = null;

        return true;
    }

    #[On('form-submitted')]
    public function showSubmission(int $id): void
    {
        $this->tab = 'mine';
        $this->search = '';
        unset($this->submissions);
        $this->focusRecord($id);
    }

    #[On('forms-changed')]
    public function refreshLists(?int $decided = null): void
    {
        unset($this->forms, $this->submissions, $this->waiting, $this->publishing);

        if (!$decided || $decided !== $this->submissionId || $this->tab !== 'waiting') return;

        $next = $this->waiting->first(fn(FormSubmission $row) => $row->status === FormSubmissionStatus::Submitted && $row->id !== $decided);

        if (!$next) return;

        $this->open = null;
        $this->focusRecord($next->id);
    }

    #[On('form-closed')]
    public function backToList(): void
    {
        $this->formId = $this->submissionId = $this->shared = $this->preview = null;
        $this->listing = false;
        $this->refreshLists();
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.form.placeholder')->extends('layouts.app')->section('content');
    }

    public function render()
    {
        $rows = match ($this->tab) {
            'mine' => $this->submissions,
            'waiting' => $this->waiting,
            default => $this->forms,
        };
        $publishing = $this->tab === 'waiting' ? $this->publishing : collect();
        $hasMore = $rows->count() > $this->perPage || $publishing->count() > $this->perPage;

        return view('livewire.dashboard.form', [
            'workFlow' => FormPresenter::workflowSteps(),
            'rows' => $rows,
            'publishing' => $publishing->take($this->perPage),
            'hasMore' => $hasMore,
            'count' => min($rows->count(), $this->perPage) + min($publishing->count(), $this->perPage) . ($hasMore ? '+' : ''),
        ])->extends('layouts.app')->section('content');
    }

    protected function recordFocusType(): string
    {
        return 'form';
    }

    private function mine(Builder $query): Builder
    {
        return $query->where('user_id', Auth::id());
    }

    private function titled(string $relation): Closure
    {
        return fn(Builder $query) => $query->whereRelation($relation, 'title', 'like', $this->term());
    }

    private function term(): string
    {
        return '%' . addcslashes($this->search, '\\%_') . '%';
    }
}
