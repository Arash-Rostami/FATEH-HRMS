<?php

namespace App\Livewire\Dashboard\Suggestion\Actions;

use App\Models\Review;
use App\Models\Suggestion;
use App\Services\Menu\StateService;
use App\Support\SuggestionAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MarkImplementationCompleteAction
{
    public function execute(Suggestion $suggestion): ?Review
    {
        abort_unless(SuggestionAccessPolicy::canView($suggestion) && SuggestionAccessPolicy::canMarkComplete($suggestion), 403);

        $deptId = Auth::user()->profile->department_id;
        $review = null;

        DB::transaction(function () use (&$review, $suggestion, $deptId): void {
            $locked = Suggestion::with('reviews')->lockForUpdate()->findOrFail($suggestion->id);
            abort_unless(SuggestionAccessPolicy::canView($locked) && SuggestionAccessPolicy::canMarkComplete($locked), 403);

            $review = SuggestionAccessPolicy::departmentReview($locked, $deptId);
            $review->complete = true;
            $review->save();

            $locked->load('reviews')->syncStage();
        });

        StateService::flush();

        return $review;
    }
}
