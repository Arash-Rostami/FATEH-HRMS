<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReturnPublishAction
{
    public const REASON_LIMIT = 500;

    public function execute(int $formId, string $token, string $reason, User $actor): Form
    {
        $reason = trim($reason);

        if ($reason === '') throw FillRules::fail('reason_required', 'reason');
        if (mb_strlen($reason) > self::REASON_LIMIT) throw FillRules::fail('reason_long', 'reason');

        return DB::transaction(function () use ($formId, $token, $reason, $actor) {
            $root = FillRules::lockPublishRequest($formId, $token, $actor);

            $root->update([
                'awaiting' => null,
                'history' => [...($root->history ?? []), ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => 'publish_returned', 'note' => $reason]],
                'lock_version' => $root->lock_version + 1,
            ]);

            return $root;
        }, 3);
    }
}
