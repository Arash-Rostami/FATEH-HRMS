<?php

namespace App\Livewire\Dashboard\TaskBoard\Presentation;

class TaskTablePresenter extends TaskPresenter
{
    public function __construct(private TaskBoardPresenter $board) {}

    private const TH_CLASS = 'whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 text-right font-bold';

    private const TD_CLASS = 'border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-right align-middle';

    public function view(
        array $columns,
        array $totalCount,
        string $tableTab,
        array $tableTasks,
        bool $selectionMode,
        array $selectedTasks,
        bool $showAllDone,
        bool $showArchived,
        string $search,
        array $doneTotalCount,
    ): array {
        $config = $this->columnConfig();
        $total = (int) array_sum($totalCount);
        $done = (int) ($totalCount['done'] ?? 0);
        $allTab = $tableTab === '';

        $meterKey = $allTab ? 'done' : $tableTab;
        $meterUsed = (int) ($totalCount[$meterKey] ?? 0);
        $meter = $config[$meterKey];

        $tabs = [$this->tab('all', '', 'dashboard', 'همه', $total)];

        foreach ($columns as $col) {
            $tabs[] = $this->tab($col, $col, $config[$col]['tabIcon'], $config[$col]['title'], (int) ($totalCount[$col] ?? 0));
        }

        $emptyColumn = $allTab && $total - $done === 0 ? 'done' : $tableTab;

        return [
            'tabs' => $tabs,
            'meterLabel' => $allTab ? 'انجام‌شده از کل' : 'سهم از کل وظایف',
            'meterUsed' => $meterUsed,
            'meterTotal' => $total,
            'meterPct' => $this->percent($meterUsed, $total),
            'meterTone' => $meter['bar'],
            'meterIcon' => $meter['tabIcon'],
            'thClass' => self::TH_CLASS,
            'tdClass' => self::TD_CLASS,
            'allSelected' => $selectionMode
                && $tableTasks !== []
                && array_diff(array_column($tableTasks, 'id'), $selectedTasks) === [],
            'empty' => $this->board->emptyStateFlags($emptyColumn, $showAllDone, $showArchived, $search, $doneTotalCount),
        ];
    }

    private function tab(string $id, string $value, string $icon, string $label, int $count): array
    {
        return [
            'id' => $id,
            'icon' => $icon,
            'label' => $label,
            'alpine' => "\$wire.setTableTab('{$value}')",
            'activeExpr' => "\$wire.tableTab === '{$value}'",
            'countExpr' => $count,
        ];
    }
}
