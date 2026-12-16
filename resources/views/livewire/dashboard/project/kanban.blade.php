@php
    $isPersonalBoard = false;
    $activeTab = null;
    $departmentOptions = $this->departmentOptions;
@endphp

<div wire:key="kanban-{{ $activeProjectId }}" x-data @project-kanban-refresh.window="$wire.loadKanbanBoard()">
    <x-ui.tools-panel wire:key="project-kanban-tools" icon="tune" :hint="$this->kanbanActiveFilterCount > 0 ? 'فیلتر فعال: ' . convertToPersian($this->kanbanActiveFilterCount) : 'برای جست‌وجو، فیلتر و نمای برد، باز کنید'" class="mb-3 !overflow-visible [&>div:first-child]:inset-x-4">
    <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center sm:justify-between gap-2.5 sm:gap-2">
        <div class="flex-1 min-w-[160px] max-sm:w-full">
            <x-ui.forms.search name="kanbanSearch" model="kanbanSearch" placeholder="جست‌وجو در برد…" class="!h-10 !leading-[40px]"/>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2">
            @php
                $onlyMine = (int) $this->kanbanAssigneeFilter === (int) auth()->id();
            @endphp
            <x-ui.buttons.form wire:key="kanban-mine" :variant="$onlyMine ? 'primary' : 'tonal'" size="icon" icon="person_check" wire:click="toggleKanbanMine" title="فقط وظایف محول‌شده به من" aria-label="فقط وظایف محول‌شده به من"/>

            <div class="shrink-0">
                <x-ui.buttons.view-toggle :modes="$taskBoardPresenter->viewModes(['card', 'list'])" state="$wire.viewMode" action="setViewMode" :responsive="true"/>
            </div>

            @if($this->kanbanActiveFilterCount > 0)
                <x-ui.buttons.form wire:key="kanban-clear-filters" variant="tonal" size="icon" icon="filter_alt_off" wire:click="clearKanbanFilters" title="پاک‌سازی فیلترها" aria-label="پاک‌سازی فیلترها"/>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center max-md:justify-center gap-2">
        @foreach($filterDropdowns as $kf)
            <x-ui.forms.filter-dropdown wire:key="kanban-filter-{{ $kf['prop'] }}" :icon="$kf['icon']" :label="$kf['label']" :active="$kf['active']" :clear="$kf['clear']" :options="$kf['options']"/>
        @endforeach
    </div>
    </x-ui.tools-panel>

    @if($viewMode === 'list')
        <div wire:key="project-kanban-view-list" wire:loading.remove wire:target="loadKanbanBoard,setViewMode" class="contents">
            @include('livewire.dashboard.taskboard.list', $list)
        </div>
    @else
    <div wire:key="project-kanban-view-card" wire:loading.remove wire:target="loadKanbanBoard,setViewMode" class="flex flex-row flex-1 min-h-0 items-start overflow-x-auto gap-3 md:gap-4 pb-2 snap-x snap-mandatory md:snap-none">
        @php
            $columnConfigMap = $this->taskBoardPresenter->columnConfig();
        @endphp
        @foreach(['todo', 'in-progress', 'pending', 'done'] as $column)
            <div class="snap-center shrink-0 w-full sm:w-[calc(100%-2rem)] md:w-1/4 md:flex-1 min-w-[240px] sm:min-w-[280px] md:min-w-0 max-w-full">
                @php
                    $columnConfig = $columnConfigMap[$column];
                    $columnTasks = $this->kanbanBoard['tasks'][$column] ?? [];
                    $columnTaskCount = $this->kanbanBoard['totalCount'][$column] ?? 0;
                @endphp

                <div data-column="{{ $column }}"
                     @dragover.prevent="handleDragOver($event)"
                     @drop="handleDrop($event, col($el))"
                     :class="{ 'bg-[var(--md-sys-color-primary-container)]/10 border !border-dashed !border-[var(--md-sys-color-primary)]': dragTask }"
                     wire:loading.class="opacity-60 pointer-events-none"
                     wire:target="reorderTask,updateTaskStatus"
                     class="flex flex-col flex-1 min-w-[240px] min-h-[240px] md:min-h-[520px] md:max-h-[calc(100dvh-360px)] p-2.5 transition-all duration-300 shadow-sm sm:min-w-[280px] md:min-w-0 md:p-3 rounded-2xl bg-[var(--md-sys-color-surface)]">

                    <div class="flex items-center justify-between w-full gap-2 pb-2.5 border-b border-[var(--md-sys-color-outline-variant)]/40">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center justify-center text-base leading-none select-none" role="img" aria-hidden="true">
                                {{ $columnConfig['icon'] }}
                            </span>

                            <h3 class="font-bold tracking-tight leading-none text-[12px] sm:text-[13px] text-[var(--md-sys-color-on-surface)]">
                                {{ $columnConfig['title'] }}
                            </h3>

                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap"
                                  style="background: color-mix(in srgb, var(--md-sys-color-{{ $columnConfig['color'] }}) 12%, transparent); color: var(--md-sys-color-{{ $columnConfig['color'] }});">
                                {{ convertToPersian($columnTaskCount) }}
                            </span>
                        </div>

                        @if($column === 'todo')
                            <x-ui.buttons.form variant="tonal" size="sm-icon" icon="add" title="افزودن وظیفه" aria-label="افزودن وظیفه" @click="Livewire.dispatch('project-open-task-create')"/>
                        @elseif($column === 'done')
                            @include('livewire.dashboard.project.kanban.archive')
                        @endif
                    </div>

                    <div class="flex flex-col flex-1 gap-2 p-1.5 mt-2.5 min-h-0 overflow-x-hidden overflow-y-auto overscroll-contain scroll-smooth rounded-xl taskboard-column-list container-scrollbar custom-scrollbar">
                        @forelse($columnTasks as $task)
                            @include('livewire.dashboard.taskboard.card', ['task' => $task, 'column' => $column, 'isPersonalBoard' => false, 'presenter' => $this->taskBoardPresenter, 'dmsPresenter' => $this->dmsPresenter])
                        @empty
                            <div wire:key="project-kanban-empty" class="contents">
                                <x-ui.empty icon="inbox" title="هیچ موردی وجود ندارد" variant="list" />
                            </div>
                        @endforelse

                        <div x-show="dragTask"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="flex items-center justify-center h-20 gap-1.5 border border-dashed rounded-2xl"
                             style="border-color: var(--md-sys-color-primary); background: color-mix(in srgb, var(--md-sys-color-primary) 8%, transparent);">
                            <span class="text-[16px] animate-bounce material-symbols-rounded text-[var(--md-sys-color-primary)]">south</span>
                            <span class="text-[10px] font-bold tracking-wide text-[var(--md-sys-color-primary)]">اینجا رها کنید</span>
                        </div>
                    </div>

                    @include('livewire.dashboard.taskboard.column-pager', [
                        'kp' => 'project-kanban',
                        'taskCount' => $columnTaskCount,
                        'perPage' => $taskBoardPresenter::CARD_PER_PAGE,
                        'pager' => $taskBoardPresenter->columnPagerMeta($columnTaskCount, $taskBoardPresenter::CARD_PER_PAGE, $page[$column] ?? 1),
                        'presenter' => $this->taskBoardPresenter,
                    ])
                </div>
            </div>
        @endforeach
    </div>
    @endif

    <div wire:loading wire:target="loadKanbanBoard,setViewMode" class="w-full overflow-x-auto flex items-start gap-4 pb-4">
        @for($i = 0; $i < 4; $i++)
            <x-ui.loaders.skeleton.column-stack :cards="3"/>
        @endfor
    </div>
</div>
