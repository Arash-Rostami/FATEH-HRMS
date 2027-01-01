<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ToggleIntakeAction
{
    public function execute(Form $root, User $actor, bool $open): Form
    {
        return DB::transaction(function () use ($root, $actor, $open) {
            $fresh = Form::query()->whereKey($root->id)->lockForUpdate()->first();

            if (!$fresh || !FormAccessPolicy::canEditForm($actor) || $fresh->root_id !== null || $fresh->is_template || !$fresh->live_id) {
                throw new RuntimeException(__('resources/form/strings.errors.not_allowed'));
            }

            if ((bool) $fresh->closed_at === $open) {
                $fresh->update([
                    'closed_at' => $open ? null : now(),
                    'history' => [...($fresh->history ?? []), ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => $open ? 'open' : 'close']],
                ]);
            }

            $root->setRawAttributes($fresh->getAttributes(), true);

            return $root;
        });
    }
}
