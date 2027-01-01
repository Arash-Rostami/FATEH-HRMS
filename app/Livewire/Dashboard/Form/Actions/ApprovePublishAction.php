<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovePublishAction
{
    public function __construct(private readonly PublishFormAction $publisher)
    {
    }

    public function execute(int $formId, string $token, User $actor): Form
    {
        return DB::transaction(function () use ($formId, $token, $actor) {
            $root = FillRules::lockPublishRequest($formId, $token, $actor);
            $left = array_values(array_diff($root->awaiting['left'], [$actor->id]));
            $entry = ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => 'publish_approved'];

            if ($left) {
                $root->update([
                    'awaiting' => [...$root->awaiting, 'left' => $left],
                    'history' => [...($root->history ?? []), $entry],
                ]);

                return $root;
            }

            try {
                $this->publisher->publish($root, $root->awaiting['by'], [$entry]);
            } catch (ValidationException) {
                throw FillRules::fail('publish_invalid');
            }

            return $root;
        }, 3);
    }
}
