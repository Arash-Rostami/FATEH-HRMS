<?php

namespace App\Livewire\Dashboard\Suggestion\Actions;

use App\Livewire\Dashboard\Suggestion\Forms\DecisionForm;
use App\Models\Review;
use App\Models\Suggestion;
use App\Models\User;
use App\Services\Menu\StateService;
use App\Support\SuggestionAccessPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitDecisionAction
{
    public function execute(DecisionForm $form, Suggestion $suggestion): void
    {
        abort_unless(SuggestionAccessPolicy::canView($suggestion) && SuggestionAccessPolicy::canDecide($suggestion), 403);

        $form->validate();

        $rankedByDept = User::highestRankingInDepartments($form->referralDepts)
            ->reject(fn (User $user) => $user->isTopExecutive());
        if ($form->decision === 'accepted' && array_diff($form->referralDepts, $rankedByDept->keys()->all())) {
            throw ValidationException::withMessages([
                'decisionForm.referralDepts' => 'به یک یا چند واحد انتخاب‌شده نمی‌توان کار ارجاع داد. فقط واحدی را انتخاب کنید که سرپرست فعال دارد و سرپرست آن مدیرعامل یا رئیس هیئت‌مدیره نیست.',
            ]);
        }

        DB::transaction(function () use ($form, $suggestion, $rankedByDept): void {
            $locked = Suggestion::with('reviews')->lockForUpdate()->findOrFail($suggestion->id);
            abort_unless(SuggestionAccessPolicy::canView($locked) && SuggestionAccessPolicy::canDecide($locked), 403);

            $locked->comments = $form->decisionComment;
            $locked->save();

            $isAccepted = $form->decision === 'accepted';

            $attributes = [
                'feedback' => match ($form->decision) {
                    'accepted'     => 'agree',
                    'rejected'     => 'disagree',
                    'under_review' => 'incomplete',
                },
                'comments' => $form->decisionComment,
                'referral' => $isAccepted ? $form->referralDepts : null,
                'actions'  => $isAccepted ? $form->referralActions : null,
                'user_id'  => Auth::id(),
                'complete' => false,
            ];

            if ($ceoReview = SuggestionAccessPolicy::ceoReview($locked)) {
                $ceoReview->update($attributes);
            } else {
                $locked->reviews()->create($attributes + ['department_id' => 'MA']);
            }

            if ($isAccepted && !empty($form->referralDepts)) {
                $this->ensureReferralReviews($locked, $form, $rankedByDept);
            }

            $locked->load('reviews')->syncStage();
        });

        StateService::flush();
    }

    private function ensureReferralReviews(Suggestion $suggestion, DecisionForm $form, Collection $rankedByDept): void
    {
        $existingDeptIds = $suggestion->reviews->pluck('department_id')->all();

        $now = now();
        $rows = [];

        foreach ($form->referralDepts as $deptId) {
            if (in_array($deptId, $existingDeptIds, true)) {
                continue;
            }

            $rows[] = [
                'suggestion_id' => $suggestion->id,
                'department_id' => $deptId,
                'feedback' => 'unknown',
                'comments' => null,
                'complete' => false,
                'user_id' => $rankedByDept->get($deptId)->id,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) Review::insert($rows);
    }
}
