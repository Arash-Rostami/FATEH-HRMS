<?php

namespace App\Livewire\Dashboard\TaskBoard\Presentation;

class TaskListPresenter extends TaskPresenter
{
    public function groups(array $columns, array $tasks, array $totalCount): array
    {
        $config = $this->columnConfig();
        $meterTotal = (int) array_sum($totalCount);
        $groups = [];

        foreach ($columns as $col) {
            $used = (int) ($totalCount[$col] ?? 0);
            $groupTasks = $tasks[$col] ?? [];
            $shown = count($groupTasks);

            $groups[$col] = [
                'tasks' => $groupTasks,
                'used' => $used,
                'cfg' => $config[$col],
                'shown' => $shown,
                'hasMore' => $used > $shown,
                'meterTotal' => $meterTotal,
                'pct' => $this->percent($used, $meterTotal),
            ];
        }

        return $groups;
    }
}
