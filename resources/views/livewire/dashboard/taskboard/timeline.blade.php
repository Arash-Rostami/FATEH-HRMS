<div wire:key="taskboard-timeline-root" class="flex flex-col gap-3 pt-2">
    <div class="flex flex-wrap items-center gap-2 px-1">
        <button type="button" wire:click="ganttPrev" class="ripple-effect w-9 h-9 rounded-lg flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-highest)] transition-colors" title="ماه قبل" aria-label="ماه قبل">
            <span class="material-symbols-rounded text-xl">chevron_right</span>
        </button>
        <div class="w-28 md:w-32 text-center text-sm font-bold text-[var(--md-sys-color-on-surface)]">
            {{ $this->ganttLabel }}
        </div>
        <button type="button" wire:click="ganttNext" class="ripple-effect w-9 h-9 rounded-lg flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-highest)] transition-colors" title="ماه بعد" aria-label="ماه بعد">
            <span class="material-symbols-rounded text-xl">chevron_left</span>
        </button>
        <div class="w-px h-5 md:h-6 bg-[var(--md-sys-color-outline-variant)]/30 mx-1 md:mx-2"></div>
        <button type="button" wire:click="ganttToday" class="ripple-effect h-9 px-3 rounded-lg text-xs font-bold bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,var(--md-sys-color-primary-container))] transition-all shadow-sm">
            امروز
        </button>
        @include('livewire.dashboard.taskboard.create-button', ['kp' => 'taskboard-timeline', 'extra' => 'ms-auto'])
    </div>

    <div wire:loading.class="opacity-60" wire:target="ganttPrev,ganttNext,ganttToday">
        @include('livewire.dashboard.project.calendar.gantt', [
            'ganttEmptyAction' => $presenter->emptyAction($activeFilterCount > 0 || $search !== '', '', $this->ganttRows['hasAnyTask'] && $this->ganttRows['todayIndex'] === null),
            'gantt' => $this->ganttRows,
            'ganttPresenter' => $presenter,
            'rowClick' => '$wire.openTask(:id)',
            'rowRf' => 'task-',
            'ganttEmptyTitle' => 'وظیفه‌ای برای نمایش نیست',
        ])
    </div>

    @php $t = $timelinePresenter->view($this->ganttRows, $ganttLimit); @endphp
    @if($t['truncated'])
        <div wire:key="taskboard-timeline-truncated" class="flex flex-col items-center gap-1">
            <span class="text-center text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">
                نمایش {{ convertToPersian($t['shown']) }} وظیفهٔ جدیدتر{{ $t['note'] }}
            </span>
        </div>
        @if($t['canLoadMore'])
            <div wire:key="taskboard-timeline-load-more" class="flex justify-center pb-6 w-full mt-4">
                <x-ui.buttons.load-more
                    action="loadMoreGantt"
                    text="بارگذاری بیشتر"
                    loading-text="در حال دریافت..."
                    icon="expand_more"
                    class="font-medium text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-surface)] px-5 py-2.5 rounded-xl border border-[var(--md-sys-color-outline-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] hover:border-[var(--md-sys-color-primary)] shadow-sm hover:shadow-md"
                />
            </div>
        @endif
    @endif
</div>
