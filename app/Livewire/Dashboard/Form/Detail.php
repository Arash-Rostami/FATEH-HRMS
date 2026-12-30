<?php

namespace App\Livewire\Dashboard\Form;

use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\FormSubmission;
use App\Services\Form\AnswerEngine;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Detail extends Component
{
    #[Locked]
    public int $submissionId;

    #[Computed]
    public function submission(): ?FormSubmission
    {
        $submission = FormSubmission::query()
            ->with(['form:id,title', 'revision:id,definition,settings'])
            ->find($this->submissionId, ['id', 'form_id', 'revision_id', 'user_id', 'status', 'awaiting', 'answers', 'report_date', 'submitted_at']);

        return $submission && FormAccessPolicy::canView($submission, Auth::user()) ? $submission : null;
    }

    public function render(AnswerEngine $engine)
    {
        $submission = $this->submission;

        if (!$submission) return view('livewire.dashboard.form.detail', ['items' => []]);

        $definition = $submission->revision->definition;
        $answers = $submission->answers ?? [];

        return view('livewire.dashboard.form.detail', [
            'items' => FormPresenter::answers(
                $definition['fields'],
                $answers,
                $engine->visibility($definition, $answers),
                FormPresenter::files($answers, $submission->id),
            ),
        ]);
    }
}
