<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;

class ApproveSubmissionAction
{
    public function execute(FormSubmission $submission, int $lockVersion, User $actor, ?array $confirmed = null): FormSubmission
    {
        return DB::transaction(function () use ($submission, $lockVersion, $actor, $confirmed) {
            if (!FormAccessPolicy::isEligible($actor)) throw FillRules::fail('not_allowed');

            [$current] = FillRules::lock($submission);

            if (!FormAccessPolicy::canDecide($current, $actor)) {
                if ($current->wasApprovedBy($actor->id)) return $current;

                throw FillRules::fail($current->lock_version === $lockVersion ? 'not_allowed' : 'stale');
            }

            $clear = FormAccessPolicy::clearableSeats($current, $actor);
            $vacant = array_values(array_diff($clear, [$actor->id]));
            if ($confirmed !== null && $confirmed !== $vacant) throw FillRules::fail('stale');

            $left = array_values(array_diff($current->awaiting, $clear));
            $note = null;

            if ($vacant) {
                $names = User::query()->whereKey($vacant)->pluck('name', 'id');
                $note = __('resources/form/strings.history.vacant', [
                    'names' => collect($vacant)->map(fn(int $id) => $names[$id] ?? FormPresenter::DEPARTED)->implode('، '),
                ]);
            }

            return $current->transition($left ? FormSubmissionStatus::Submitted : FormSubmissionStatus::Approved, [
                'awaiting' => $left,
                'decided_at' => $left ? null : now(),
            ], $actor, $lockVersion, $note);
        });
    }
}
