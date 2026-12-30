<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;

class CancelSubmissionAction
{
    public function execute(FormSubmission $submission, string $reason, int $lockVersion, User $actor): FormSubmission
    {
        $reason = FormSubmission::reason($reason);

        return DB::transaction(function () use ($submission, $reason, $lockVersion, $actor) {
            [$current] = FillRules::lock($submission);

            if (!FormAccessPolicy::canCancel($current, $actor)) {
                throw FillRules::fail($current->lock_version === $lockVersion ? 'not_allowed' : 'stale');
            }

            return $current->transition(FormSubmissionStatus::Cancelled, [
                'awaiting' => [],
                'slot_key' => "x:{$current->id}",
            ], $actor, $lockVersion, $reason);
        });
    }
}
