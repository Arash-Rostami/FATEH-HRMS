<?php

namespace App\Livewire\Dashboard\Form;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Form;
use App\Models\FormSubmission;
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

    #[Url(as: 'tab')]
    public string $tab = 'forms';

    public string $search = '';

    #[Locked]
    public int $perPage = 10;

    #[Locked]
    public ?int $formId = null;

    #[Locked]
    public ?int $submissionId = null;

    #[Locked]
    public bool $listing = false;

    #[Computed]
    public function forms(): Collection
    {
        return Form::query()
            ->select(['id', 'closes_at'])
            ->withLiveTitle()
            ->availableTo(Auth::user())
            ->when($this->search !== '', $this->titled('live'))
            ->orderByDesc('id')
            ->limit($this->perPage + 1)
            ->get();
    }

    #[Computed]
    public function submissions(): Collection
    {
        return FormSubmission::query()
            ->where('user_id', Auth::id())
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

    public function switchTab(string $tab): void
    {
        $this->tab = in_array($tab, ['mine', 'waiting'], true) ? $tab : 'forms';
        $this->perPage = 10;
        $this->search = '';
        $this->listing = true;
    }

    public function updatedSearch(): void
    {
        $this->perPage = 10;
    }

    public function loadMore(): void
    {
        $this->perPage = $this->tab === 'waiting' ? $this->perPage + 10 : min($this->perPage + 10, 100);
    }

    public function openForm(int $id): void
    {
        $this->formId = $id;
        $this->submissionId = null;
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
        $this->listing = false;

        if ($this->tab === 'forms' && !$draft) {
            $this->tab = $own ? 'mine' : 'waiting';
            $this->search = '';
        }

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
    public function refreshLists(): void
    {
        unset($this->forms, $this->submissions, $this->waiting);
    }

    #[On('form-closed')]
    public function backToList(): void
    {
        $this->formId = $this->submissionId = null;
        $this->listing = false;
        $this->refreshLists();
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.form.placeholder')->extends('layouts.app')->section('content');
    }

    public function render()
    {
        return view('livewire.dashboard.form', ['workFlow' => FormPresenter::workflowSteps()])->extends('layouts.app')->section('content');
    }

    protected function recordFocusType(): string
    {
        return 'form';
    }

    private function titled(string $relation): Closure
    {
        $term = '%' . addcslashes($this->search, '\\%_') . '%';

        return fn(Builder $query) => $query->whereHas($relation, fn(Builder $titled) => $titled->where('title', 'like', $term));
    }
}
