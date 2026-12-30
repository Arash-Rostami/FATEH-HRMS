<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Support\FormAccessPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SaveDraftAction
{
    public function __construct(private readonly AnswerEngine $engine)
    {
    }

    public function execute(Form $root, ?FormSubmission $draft, array $answers, ?int $lockVersion, User $user, ?string $openedAt = null): FormSubmission
    {
        if (!FormAccessPolicy::canFill($root, $user)) throw FillRules::fail('not_allowed');

        $live = FillRules::root($root->getKey())->live;

        $this->engine->assertRowLimit($live->definition, $answers);

        try {
            [$saved, $before] = DB::transaction(function () use ($root, $draft, $answers, $lockVersion, $user, $live, $openedAt) {
                $current = $draft ? FillRules::lockDraft($draft, $user) : new FormSubmission();

                if (!$draft && $openedAt && FormSubmission::query()->where('user_id', $user->id)->where('form_id', $root->getKey())->where('submitted_at', '>=', $openedAt)->exists()) {
                    throw FillRules::fail('sent_elsewhere');
                }

                if ($draft && (int) $current->form_id !== (int) $root->getKey()) throw FillRules::fail('not_allowed');

                $before = $current->answers ?? [];
                $current->transition(FormSubmissionStatus::Draft, [
                    'form_id' => $root->getKey(),
                    'revision_id' => $live->id,
                    'user_id' => $user->id,
                    'slot_key' => "d:{$user->id}",
                    'answers' => FillRules::hydrate($live->definition, $this->engine->normalize($live->definition, $answers), $before),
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
