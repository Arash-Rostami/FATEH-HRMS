<?php

namespace App\Livewire\Dashboard\Suggestion;

use App\Livewire\Dashboard\Suggestion\Actions\SubmitDecisionAction;
use App\Livewire\Dashboard\Suggestion\Actions\SubmitFeedbackAction;
use App\Livewire\Dashboard\Suggestion\Actions\MarkImplementationCompleteAction;
use App\Livewire\Dashboard\Suggestion\Forms\DecisionForm;
use App\Livewire\Dashboard\Suggestion\Forms\FeedbackForm;
use App\Livewire\Dashboard\Suggestion\Presentation\SuggestionPresenter;
use App\Models\Department;
use App\Models\Review;
use App\Models\Suggestion;
use App\Support\SuggestionAccessPolicy;
use App\Traits\Livewire\AnnouncesInvalidForm;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Detail extends Component
{
    use AnnouncesInvalidForm;

    #[Locked]
    public int $suggestionId;

    public FeedbackForm $feedbackForm;
    public DecisionForm $decisionForm;

    #[Computed]
    public function allDepartments(): array
    {
        return Department::getCachedOptions()->except('MA')->toArray();
    }

    #[Computed]
    public function allDepartmentTooltips(): array
    {
        return Department::getCachedModels()->mapWithKeys(fn($d) => [$d->code => $d->tooltipLabel()])->toArray();
    }

    #[Computed]
    public function canDecide(): bool
    {
        return SuggestionAccessPolicy::canDecide($this->suggestion);
    }

    #[Computed]
    public function canMarkComplete(): bool
    {
        return SuggestionAccessPolicy::canMarkComplete($this->suggestion);
    }

    public function markComplete(MarkImplementationCompleteAction $action): void
    {
        $s = $this->suggestion;
        if (!$s) return;
        $action->execute($s);

        unset($this->suggestion, $this->myReview, $this->canMarkComplete);
        $this->dispatch('completion-marked');
        $this->dispatch('toast', message: 'انجام کار واحد شما ثبت شد.', type: 'success');
    }

    #[Computed]
    public function canGiveFeedback(): bool
    {
        return SuggestionAccessPolicy::canGiveFeedback($this->suggestion);
    }

    #[Computed]
    public function myReview(): ?Review
    {
        $dept = Auth::user()?->profile?->department_id;

        return $dept ? $this->suggestion?->reviews->firstWhere('department_id', $dept) : null;
    }

    public function render()
    {
        if (!$this->suggestion) {
            return view('livewire.dashboard.suggestion.detail.gone');
        }

        return view('livewire.dashboard.suggestion.detail', [
            'p' => new SuggestionPresenter($this->suggestion),
        ]);
    }

    protected function announceInvalidOn(): array
    {
        return ['submitFeedback', 'submitDecision'];
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.suggestion.detail.placeholder');
    }

    public function submitDecision(SubmitDecisionAction $action): void
    {
        $s = $this->suggestion;
        if (!$s) return;
        $action->execute($this->decisionForm, $s);

        $this->decisionForm->reset();
        unset($this->suggestion, $this->myReview, $this->canDecide);
        $this->dispatch('decision-made');
        $this->dispatch('toast', message: 'تصمیم ثبت شد.', type: 'success');
    }

    public function submitFeedback(SubmitFeedbackAction $action): void
    {
        $s = $this->suggestion;
        if (!$s) return;
        $action->execute($this->feedbackForm, $s);

        $this->feedbackForm->reset();
        unset($this->suggestion, $this->myReview, $this->canGiveFeedback);
        $this->dispatch('feedback-submitted');
        $this->dispatch('toast', message: 'نظر ثبت شد.', type: 'success');
    }

    #[Computed]
    public function suggestion(): ?Suggestion
    {
        $suggestion = Suggestion::with(['user:id,name', 'reviews'])->find($this->suggestionId);

        return SuggestionAccessPolicy::canView($suggestion) ? $suggestion : null;
    }
}
