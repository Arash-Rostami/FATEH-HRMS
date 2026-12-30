<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Laravel\Sanctum\PersonalAccessToken;

class RevokeFeedTokensAction
{
    public function execute(Form $root, User $user): int
    {
        abort_unless(FormAccessPolicy::canExport($user), 403);

        $ability = FormAccessPolicy::feedAbility($root->id);

        return PersonalAccessToken::query()
            ->when(!FormAccessPolicy::canManageResponses($user), fn($query) => $query->whereMorphedTo('tokenable', $user))
            ->where('abilities', 'like', "%\"{$ability}\"%")
            ->delete();
    }
}
