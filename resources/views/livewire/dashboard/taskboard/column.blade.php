@php
    $config = $presenter->columnConfig()[$column];
    $columnTasks = $tasks[$column] ?? [];
    $taskCount = $totalCount[$column] ?? 0;
    $pager = $presenter->columnPagerMeta($taskCount, $perPage, $page[$column] ?? 1);

    $isDoneColumn = $column === 'done';
    $isTodoColumn = $column === 'todo';
@endphp

<div
    data-column="{{ $column }}"
    @dragover.prevent="handleDragOver($event)"
    @drop="handleDrop($event, col($el))"
    :class="{
        'bg-[var(--md-sys-color-primary-container)]/10 border !border-dashed !border-[var(--md-sys-color-primary)] scale-[1.01]': dragTask,
        'max-widget-column': maximizedColumn === $el.dataset.column
    }"
    class="flex-1 min-w-[280px] sm:min-w-[320px] md:min-w-0 max-h-[calc(100vh-220px)] min-h-[320px] md:min-h-[520px] flex flex-col rounded-2xl bg-[var(--md-sys-color-surface)] p-3 md:p-4 shadow-sm transition-all duration-300"
    wire:loading.class="opacity-60 pointer-events-none"
    wire:target="reorderTask,updateTaskStatus"
>
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--md-sys-color-outline-variant)]/40 w-full">
        <div class="flex items-center gap-2.5">
            <div class="flex items-center justify-center w-8 h-8 shrink-0 animate-rotate-in animate-delay-3000">
                <span class="inline-flex items-center justify-center text-lg leading-none select-none" role="img" aria-hidden="true">
                    {{ $config['icon'] }}
                </span>
            </div>

            <div class="flex flex-col gap-0.5">
                <div class="flex items-center gap-1.5">
                    <h3 class="font-bold text-[var(--md-sys-color-on-surface)] text-[13px] sm:text-sm tracking-tight leading-none">
                        {{ ($showArchived && $isDoneColumn) ? 'آرشیو' : $config['title'] }}
                    </h3>
                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap"
                          style="background: color-mix(in srgb, var(--md-sys-color-{{ $config['color'] }}) 12%, transparent); color: var(--md-sys-color-{{ $config['color'] }});">
                        {{ convertToPersian($taskCount) }}
                    </span>
                    <span class="md:hidden px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]"
                          title="موقعیت این ستون در برد">
                        {{ convertToPersian((string) $colIndex) }}/{{ convertToPersian((string) $colTotal) }}
                    </span>
                </div>
                <div class="flex items-center">
                    @if($isDoneColumn && $search === '')
                        <span wire:key="taskboard-column-subtitle-done" class="text-[9px] font-medium leading-none">
                            @if($showArchived)
                                <span wire:key="taskboard-subtitle-archived" class="text-[var(--md-sys-color-tertiary)]">آرشیو شده‌ها</span>
                            @elseif(!$showAllDone)
                                <span wire:key="taskboard-subtitle-recent" class="text-[var(--md-sys-color-primary)]">۴۵ روز اخیر</span>
                            @endif
                        </span>
                    @else
                        <span wire:key="taskboard-column-subtitle-generic" class="text-[9px] font-medium text-[var(--md-sys-color-on-surface-variant)]/70 leading-none">
                            وظایف ستون
                        </span>
                    @endif
                </div>
            </div>
        </div>

        @if($isTodoColumn)
            <div wire:key="taskboard-todo-create" class="flex flex-1 items-center justify-center">
                <button type="button" wire:click="openCreateModal"
                        title="افزودن وظیفه جدید" aria-label="افزودن وظیفه جدید"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] transition-all duration-200 hover:-translate-y-0.5 active:scale-95">
                    <span class="material-symbols-rounded text-[22px] leading-none">add</span>
                </button>
            </div>
        @endif

        <div class="flex items-center gap-0.5">
            @if($isDoneColumn)
                @include('livewire.dashboard.taskboard.done-tools', ['kp' => 'taskboard-column'])
            @endif

            <x-ui.modals.maximize-button toggle="toggleMaximize(col($el))" state="maximizedColumn === col($el)" size="sm" class="ripple-effect hidden md:flex"/>

            <button
                class="{{ $presenter->columnButtonBase() }} {{ $presenter->columnButtonIcon() }}"
                @click="toggleSpotlight(col($el))"
                :title="spotlightColumn === col($el) ? 'خروج از حالت تمرکز' : 'تمرکز روی این ستون'"
                :class="{ '!bg-[var(--md-sys-color-primary-container)] !text-[var(--md-sys-color-on-primary-container)]': spotlightColumn === col($el) }"
            >
                <span class="material-symbols-rounded text-[16px]">center_focus_strong</span>
            </button>

            <button
                class="{{ $presenter->columnButtonBase() }} {{ $presenter->columnButtonIcon() }}"
                @click="toggleCollapsed(col($el))"
                title="جمع/باز کردن ستون"
                :aria-expanded="!isCollapsed(col($el))"
            >
                <span
                    class="material-symbols-rounded text-[16px] transition-transform duration-300"
                    :class="isCollapsed(col($el)) ? 'rotate-180' : ''"
                >expand_more</span>
            </button>

        </div>
    </div>

    <div x-show="!isCollapsed(col($el))" class="flex-1 flex flex-col min-h-0 w-full mt-3">
        <div class="flex-1 min-h-0 overflow-y-auto overflow-x-hidden rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-2 flex flex-col gap-3 taskboard-column-list scroll-smooth container-scrollbar custom-scrollbar">
            @forelse($columnTasks as $task)
                @include('livewire.dashboard.taskboard.card', ['task' => $task, 'column' => $column, 'isPersonalBoard' => true])
            @empty
                @php
                    $empty = $presenter->emptyStateFlags($column, $showAllDone, $showArchived, $search, $doneTotalCount);
                @endphp

                @if($empty['archiveEmpty'])
                    <div wire:key="taskboard-empty-archive" class="contents">
                        <x-ui.empty icon="archive" title="وظیفهٔ بایگانی‌شده‌ای نیست" variant="list" />
                    </div>
                @elseif($empty['olderExist'])
                    <div wire:key="taskboard-empty-window" class="contents">
                        <x-ui.empty icon="history" title="هیچ موردی در ۴۵ روز اخیر نیست" description="برای دیدن وظایف انجام‌شدهٔ قدیمی‌تر، دکمهٔ زیر را بزنید" variant="list">
                            <x-slot:slot>
                                @include('livewire.dashboard.taskboard.empty-action', ['kp' => 'taskboard-column-older', 'action' => $presenter->showOlderAction()])
                            </x-slot:slot>
                        </x-ui.empty>
                    </div>
                @else
                    <div wire:key="taskboard-empty-none" class="contents">
                        <x-ui.empty icon="inbox" title="هیچ موردی وجود ندارد" description="با افزودن وظیفه، کارت‌ها اینجا نمایش داده می‌شوند" variant="list" />
                    </div>
                @endif
            @endforelse

            <div
                x-show="dragTask"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="h-28 rounded-2xl border border-dashed flex items-center justify-center gap-1.5"
                style="border-color: var(--md-sys-color-primary); background: color-mix(in srgb, var(--md-sys-color-primary) 8%, transparent);"
            >
                <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)] animate-bounce">south</span>
                <span class="text-[11px] font-bold text-[var(--md-sys-color-primary)] tracking-wide">اینجا رها کنید</span>
            </div>
        </div>

        @include('livewire.dashboard.taskboard.column-pager', ['kp' => 'taskboard'])
    </div>
</div>
