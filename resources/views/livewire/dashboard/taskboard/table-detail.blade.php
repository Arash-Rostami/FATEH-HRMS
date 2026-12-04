<tr wire:key="taskboard-table-detail-{{ $taskId }}" x-data="{ shown: true }" x-on:taskboard-detail.window="if ($event.detail.id === {{ $taskId }}) shown = $event.detail.open" x-show="shown && ({{ $m['showTaskExpression'] }})" x-cloak>
    <td colspan="8" class="border-b border-[var(--md-sys-color-outline-variant)] p-0 whitespace-normal">
        <div x-data="{ open: true }">
            @include('livewire.dashboard.taskboard.list-detail', ['rowCfg' => $statusCfg, 'detailScope' => 'taskboard-table'])
        </div>
    </td>
</tr>
