<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

class DiscardDraftAction
{
    public function execute(FormSubmission $draft, User $user): void
    {
        DB::transaction(fn() => FillRules::lockDraft($draft, $user)
            ->transition(FormSubmissionStatus::Cancelled, ['slot_key' => "x:{$draft->id}"], $user, $draft->lock_version));

        $directory = FillRules::directory($draft->id);
        FillRules::erase($draft->id, $directory, fn(Filesystem $disk) => $disk->deleteDirectory($directory));
    }
}
