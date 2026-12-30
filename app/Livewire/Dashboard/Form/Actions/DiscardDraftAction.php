<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DiscardDraftAction
{
    public function execute(FormSubmission $draft, User $user): void
    {
        DB::transaction(fn() => FillRules::lockDraft($draft, $user)
            ->transition(FormSubmissionStatus::Cancelled, ['slot_key' => "x:{$draft->id}"], $user, $draft->lock_version));

        Storage::disk('local')->deleteDirectory(FillRules::directory($draft->id));
    }
}
