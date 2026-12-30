<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;

class IssueFeedTokenAction
{
    public const DAYS = 365;

    public function execute(Form $root, User $user): string
    {
        abort_unless(FormAccessPolicy::canExport($user), 403);

        $ability = FormAccessPolicy::feedAbility($root->id);

        return DB::transaction(function () use ($root, $user, $ability): string {
            $user->tokens()->where('abilities', 'like', "%\"{$ability}\"%")->delete();

            return $user->createToken("forms-feed-{$root->id}", [$ability], now()->addDays(self::DAYS))->plainTextToken;
        });
    }
}
