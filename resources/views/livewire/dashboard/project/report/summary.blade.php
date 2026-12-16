@php($percent = (int) floor($summary['percent']))
<div class="flex flex-wrap items-center gap-3 justify-between">
    @if($summary['total'] === 0)
        <div wire:key="report-summary-empty" class="contents">
            <p class="text-xs text-[var(--md-sys-color-on-surface-variant)]">هنوز وظیفه‌ای ثبت نشده</p>
            <x-ui.decor.progress-ring :percent="0" :size="36" :stroke="4" :color="'var(--md-sys-color-on-surface-variant)'"/>
        </div>
    @else
        <div wire:key="report-summary-populated" class="contents">
        <div class="flex items-center flex-wrap max-md:grid max-md:grid-cols-2 max-md:w-full gap-2">
            @foreach($projectPresenter->reportStatusChips($statusCounts, $reportStatusFilter) as $chip)
                <button type="button" wire:key="report-status-chip-{{ $chip['key'] }}" wire:click="setReportStatusFilter('{{ $chip['key'] }}')" aria-pressed="{{ $chip['active'] ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $chip['class'] }} hover:brightness-110 active:scale-95 transition {{ $chip['active'] ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : '' }}">
                    <span class="material-symbols-rounded text-[14px]">{{ $chip['icon'] }}</span>
                    <span>{{ convertToPersian($chip['count']) }}</span>
                    <span>{{ $chip['label'] }}</span>
                </button>
            @endforeach
            @if($summary['overdue'] > 0)
                <span wire:key="report-overdue-chip" class="inline-flex items-center gap-1.5 max-md:col-start-1 whitespace-nowrap px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $projectPresenter::REPORT_OVERDUE_CHIP_CLASS }} hover:brightness-110 active:scale-95 transition">
                    <span class="material-symbols-rounded text-[14px]">notification_important</span>
                    <span>{{ convertToPersian((int) $summary['overdue']) }}</span>
                    <span>سررسید گذشته</span>
                </span>
            @endif
            @if($activeWorkflowCount > 0)
                <button type="button" wire:key="report-workflow-chip" x-on:click="Livewire.dispatch('project-switch-tab', { tab: 'workflow' })"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $projectPresenter::REPORT_WORKFLOW_CHIP_CLASS }} hover:brightness-110 active:scale-95 transition">
                    <span class="material-symbols-rounded text-[14px]">conversion_path</span>
                    <span>{{ convertToPersian($activeWorkflowCount) }}</span>
                    <span>چرخه فعال</span>
                </button>
            @endif
        </div>
        <div class="flex items-center gap-3">
            <x-ui.decor.progress-ring :percent="$percent" :size="36" :stroke="4" :color="$percent >= 100 ? 'var(--md-sys-color-tertiary)' : 'var(--md-sys-color-primary)'"/>
            <div class="leading-tight">
                <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">{{ convertToPersian($percent) }}٪</p>
                <p class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ convertToPersian((int) $summary['done']) }} از {{ convertToPersian((int) $summary['total']) }} وظیفه</p>
            </div>
        </div>
        </div>
    @endif
</div>
