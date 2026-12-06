<?php

namespace App\Livewire\Dashboard\TaskBoard\Actions;

use Illuminate\Database\Eloquent\Builder;

class OrderTaskQueryAction
{
    public const COLUMNS = [
        'created' => 'created_at',
        'updated' => 'updated_at',
        'deadline' => 'deadline',
        'priority' => 'priority',
        'title' => 'title',
    ];

    public function execute(Builder $query, string $sort, string $dir, bool $isDone, bool $showArchived): void
    {
        if (!array_key_exists($sort, self::COLUMNS)) {
            $isDone
                ? $query->orderBy($showArchived ? 'archived_at' : 'updated_at', 'desc')
                : $query->orderByRaw('`rank` IS NULL, `rank`')->orderBy('created_at', 'desc');

            $query->orderByDesc('id');

            return;
        }

        $expression = $sort === 'priority'
            ? "FIELD(priority, 'low', 'medium', 'high', 'urgent')"
            : self::COLUMNS[$sort];

        $query->when($sort === 'deadline', fn($q) => $q->orderByRaw('`deadline` IS NULL'))
            ->orderByRaw($expression . ($dir === 'desc' ? ' desc' : ' asc'))
            ->orderByDesc('id');
    }
}
