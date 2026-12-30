<?php

namespace App\Livewire\Dashboard\Form;

use App\Livewire\Dashboard\Form\Actions\ApproveSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\CancelSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Livewire\Dashboard\Form\Actions\ReturnSubmissionAction;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Support\FormAccessPolicy;
use App\Traits\Livewire\AnnouncesInvalidForm;
use Closure;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Detail extends Component
{
    use AnnouncesInvalidForm;

    #[Locked]
    public int $submissionId;

    #[Locked]
    public ?int $lockVersion = null;

    #[Locked]
    public array $vacant = [];

    public string $reason = '';

    #[Computed]
    public function submission(): ?FormSubmission
    {
        $submission = FormSubmission::query()
            ->with('revision:id,title,definition,settings')
            ->find($this->submissionId, ['id', 'form_id', 'revision_id', 'user_id', 'status', 'awaiting', 'answers', 'history', 'lock_version', 'report_date', 'submitted_at']);

        return $submission && FormAccessPolicy::canView($submission, Auth::user()) ? $submission : null;
    }

    public function approve(ApproveSubmissionAction $action): void
    {
        $this->decide(fn(FormSubmission $submission) => $action->execute($submission, (int) $this->lockVersion, Auth::user(), $this->vacant));
    }

    public function sendBack(ReturnSubmissionAction $action): void
    {
        $this->decide(fn(FormSubmission $submission) => $action->execute($submission, $this->reason, (int) $this->lockVersion, Auth::user()));
    }

    public function cancelReport(CancelSubmissionAction $action): void
    {
        $this->decide(fn(FormSubmission $submission) => $action->execute($submission, $this->reason, (int) $this->lockVersion, Auth::user()));
    }

    public function render(AnswerEngine $engine)
    {
        $submission = $this->submission;

        if (!$submission) return view('livewire.dashboard.form.detail', ['items' => []]);

        $definition = $submission->revision->definition;
        $answers = $submission->answers ?? [];
        $user = Auth::user();
        $history = FormPresenter::history($submission->history ?? [], $user);
        $this->lockVersion = $submission->lock_version;
        $canApprove = FormAccessPolicy::canDecide($submission, $user);
        $this->vacant = $canApprove ? array_values(array_diff(FormAccessPolicy::clearableSeats($submission, $user), [$user->id])) : [];
        $names = $this->vacant ? User::getCachedAllOptions() : [];

        return view('livewire.dashboard.form.detail', [
            'history' => $history,
            'notice' => FormPresenter::notice($submission->status, $history),
            'canApprove' => $canApprove,
            'vacantNames' => implode('، ', array_map(fn(int $id) => $names[$id] ?? FormPresenter::DEPARTED, $this->vacant)),
            'canReturn' => FormAccessPolicy::canReturn($submission, $user),
            'canReopen' => FormAccessPolicy::canReopen($submission, $user),
            'canCancel' => FormAccessPolicy::canCancel($submission, $user),
            'items' => FormPresenter::answers(
                $definition['fields'],
                $answers,
                $engine->visibility($definition, $answers),
                FormPresenter::files($answers, $submission->id),
            ),
        ]);
    }

    protected function announceInvalidOn(): array
    {
        return ['approve', 'sendBack', 'cancelReport'];
    }

    private function decide(Closure $write): void
    {
        $this->resetValidation();
        $submission = $this->submission ?? throw FillRules::fail('not_allowed');

        try {
            $decided = $write($submission);
        } finally {
            unset($this->submission);
        }

        $this->reset('reason');
        [$message, $type] = FormPresenter::decisionMessage($decided->status);
        $this->dispatch('toast', message: $message, type: $type);
        $this->dispatch('forms-changed');
    }
}
