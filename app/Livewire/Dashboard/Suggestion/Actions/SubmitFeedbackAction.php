<?php

namespace App\Livewire\Dashboard\Suggestion\Actions;

use App\Livewire\Dashboard\Suggestion\Forms\FeedbackForm;
use App\Models\Suggestion;
use App\Services\Menu\StateService;
use App\Support\SuggestionAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SubmitFeedbackAction
{
    public function execute(FeedbackForm $form, Suggestion $suggestion): void
    {
        abort_unless(SuggestionAccessPolicy::canView($suggestion) && SuggestionAccessPolicy::canGiveFeedback($suggestion), 403);

        $form->validate();

        DB::transaction(function () use ($form, $suggestion): void {
            $locked = Suggestion::with('reviews')->lockForUpdate()->findOrFail($suggestion->id);
            abort_unless(SuggestionAccessPolicy::canView($locked) && SuggestionAccessPolicy::canGiveFeedback($locked), 403);

            $deptId = Auth::user()->profile->department_id;
            $attributes = [
                'feedback' => $form->feedback,
                'comments' => $form->comment,
                'user_id'  => Auth::id(),
                'complete' => false,
            ];

            if ($review = SuggestionAccessPolicy::departmentReview($locked, $deptId)) {
                $review->update($attributes);
            } else {
                $locked->reviews()->create($attributes + ['department_id' => $deptId]);
            }

            $ceoReview = SuggestionAccessPolicy::ceoReview($locked);

            if ($locked->stage === 'under_review' && $ceoReview?->feedback === 'incomplete') {
                $ceoReview->update(['feedback' => 'unknown']);
            }

            $locked->load('reviews')->syncStage();
        });

        StateService::flush();
    }
}
