<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class RemoveFormFileAction
{
    public function execute(FormSubmission $draft, string $fileId, User $user): void
    {
        [$current, $before] = DB::transaction(function () use ($draft, $fileId, $user) {
            $current = FillRules::lockDraft($draft, $user);

            if (!FormAccessPolicy::canFill(FillRules::root($current->form_id), $user)) throw FillRules::fail('not_allowed');

            $before = $answers = $current->answers ?? [];
            [$slot] = FillRules::files($answers)[$fileId] ?? [null];

            if ($slot === null) throw FillRules::fail('stale');

            $parts = explode('.', $slot);

            if (count($parts) === 3) {
                $parts[1] = array_search($parts[1], array_column($answers[$parts[0]], '_id'), true);
            }

            $path = implode('.', $parts);
            $left = array_values(array_filter(Arr::get($answers, $path), fn(array $file) => $file['id'] !== $fileId));
            $left ? Arr::set($answers, $path, $left) : Arr::forget($answers, $path);

            $current->transition(FormSubmissionStatus::Draft, ['answers' => $answers], $user, $draft->lock_version);

            return [$current, $before];
        });

        FillRules::purge($current->id, $before, $current->answers);
        $draft->setRawAttributes($current->getAttributes(), true);
    }
}
