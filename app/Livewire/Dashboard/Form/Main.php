<?php

namespace App\Livewire\Dashboard\Form;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Support\FormAccessPolicy;
use App\Traits\Livewire\FocusOnRecord;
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
            ->availableTo(Auth::user())
            ->orderByDesc('id')
            ->limit($this->perPage + 1)
            ->get(['id', 'title', 'closes_at']);
    }

    #[Computed]
    public function submissions(): Collection
    {
        return FormSubmission::query()
            ->where('user_id', Auth::id())
            ->where('status', '!=', FormSubmissionStatus::Cancelled)
            ->with('form:id,title')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($this->perPage + 1)
            ->get(['id', 'form_id', 'status', 'report_date', 'updated_at']);
    }

    public function switchTab(string $tab): void
    {
        $this->tab = $tab === 'mine' ? 'mine' : 'forms';
        $this->perPage = 10;
        $this->listing = true;
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + 10, 100);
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

        if (!$row || $row->status === FormSubmissionStatus::Cancelled || !FormAccessPolicy::canView($row, Auth::user())) return false;

        $draft = $row->status === FormSubmissionStatus::Draft && $row->user_id === Auth::id();
        $this->formId = $draft ? (int) $row->form_id : null;
        $this->submissionId = $draft ? null : $row->id;
        $this->listing = false;

        return true;
    }

    #[On('form-submitted')]
    public function showSubmission(int $id): void
    {
        $this->tab = 'mine';
        unset($this->submissions);
        $this->focusRecord($id);
    }

    #[On('forms-changed')]
    public function refreshLists(): void
    {
        unset($this->forms, $this->submissions);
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
        return view('livewire.dashboard.form')->extends('layouts.app')->section('content');
    }

    protected function recordFocusType(): string
    {
        return 'form';
    }
}
