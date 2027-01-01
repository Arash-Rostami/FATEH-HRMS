<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WithdrawPublishAction
{
    public function execute(Form $root, User $actor, int $expectedLockVersion): Form
    {
        return DB::transaction(function () use ($root, $actor, $expectedLockVersion) {
            $fresh = Form::query()->whereKey($root->id)->lockForUpdate()->first();

            if (!$fresh || !FormAccessPolicy::canEditForm($actor) || $fresh->root_id !== null) {
                throw new RuntimeException(__('resources/form/strings.errors.not_allowed'));
            }

            if ($fresh->lock_version !== $expectedLockVersion || !$fresh->awaiting) {
                throw new RuntimeException(__('resources/form/strings.errors.stale'));
            }

            $fresh->update([
                'awaiting' => null,
                'history' => [...($fresh->history ?? []), ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => 'publish_withdrawn']],
                'lock_version' => $fresh->lock_version + 1,
            ]);
            $root->setRawAttributes($fresh->getAttributes(), true);

            return $root;
        }, 3);
    }
}
