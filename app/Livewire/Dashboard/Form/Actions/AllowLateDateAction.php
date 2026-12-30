<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AllowLateDateAction
{
    public function execute(Form $root, int $personId, string $date, User $actor): Form
    {
        if (Validator::make(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()) {
            throw FillRules::fail('date_invalid', 'date');
        }

        return DB::transaction(function () use ($root, $personId, $date, $actor) {
            $fresh = Form::query()->lockForUpdate()->find($root->getKey());

            if (!$fresh || !FormAccessPolicy::canAllowLateDate($fresh, $personId, $actor)) throw FillRules::fail('not_allowed');
            if (!User::getCachedActiveOptions()->has($personId)) throw FillRules::fail('late_person', 'person');

            if (!$fresh->allowsLateDate($personId, $date)) {
                $fresh->update(['history' => [
                    ...$fresh->history ?? [],
                    ['at' => now()->toIso8601String(), 'by' => $actor->id, 'action' => 'late_date', 'for' => $personId, 'date' => $date],
                ]]);
            }

            return $fresh;
        });
    }
}
