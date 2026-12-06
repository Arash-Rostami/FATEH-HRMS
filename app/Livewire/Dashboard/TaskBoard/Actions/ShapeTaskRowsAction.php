<?php

namespace App\Livewire\Dashboard\TaskBoard\Actions;

use App\Models\Task;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class ShapeTaskRowsAction
{
    public function execute(EloquentCollection $tasks, array $collaboratorLookup, array $lastTouchLookup, array $cycleLookup): array
    {
        return $tasks->map(function (Task $task) use ($collaboratorLookup, $lastTouchLookup, $cycleLookup) {
            $data = $task->toArray();

            if ($data['detail'] !== null) {
                $data['detail']['collaborator_users'] = array_values(array_filter(array_map(
                    static fn($id) => $collaboratorLookup[$id] ?? null,
                    $task->detail->collaborators ?? []
                )));
            }

            $data['last_touched'] = $lastTouchLookup[$task->id] ?? null;
            $data['cycle'] = $cycleLookup[$task->id] ?? null;

            return $data;
        })->all();
    }
}
