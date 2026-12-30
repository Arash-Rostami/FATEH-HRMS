<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SaveDraftAction
{
    public function __construct(private readonly AnswerEngine $engine)
    {
    }

    public function execute(Form $root, ?FormSubmission $draft, array $answers, ?int $lockVersion, User $user, ?int $lastSent = null, ?int $revisionId = null, ?array $carryState = null): FormSubmission
    {
        try {
            [$saved, $before] = DB::transaction(function () use ($root, $draft, $answers, $lockVersion, $user, $lastSent, $revisionId, $carryState) {
                [$current, $form] = $draft
                    ? FillRules::lockEditable($draft, $user, $revisionId)
                    : FillRules::lockNew($root->getKey(), $user, $revisionId, $lastSent);
                $live = $form->load('live:id,definition,settings')->live;

                if ($draft && (int) $current->form_id !== (int) $root->getKey()) throw FillRules::fail('not_allowed');

                $this->engine->assertRowLimit($live->definition, $answers);
                $before = $current->answers ?? [];
                $current->transition($current->status ?? FormSubmissionStatus::Draft, [
                    ...$draft ? [] : ['form_id' => $root->getKey(), 'user_id' => $user->id, 'slot_key' => "d:{$user->id}"],
                    'revision_id' => $live->id,
                    'answers' => FillRules::hydrate($live->definition, $this->engine->normalize($live->definition, $answers), $before),
                    ...$carryState === null ? [] : ['carry_state' => $carryState],
                ], $user, (int) $lockVersion);

                return [$current, $before];
            });
        } catch (UniqueConstraintViolationException) {
            throw FillRules::fail('draft_exists');
        }

        FillRules::purge($saved->id, $before, $saved->answers);

        return $saved;
    }
}
