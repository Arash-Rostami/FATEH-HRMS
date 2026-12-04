@php
    $v = $tablePresenter->view($columns, $totalCount, $tableTab, $tableTasks, $selectionMode, $selectedTasks, $showAllDone, $showArchived, $search, $doneTotalCount);
    $thClass = $v['thClass'];
    $tdClass = $v['tdClass'];
@endphp

<div wire:key="taskboard-table-tabs-row" class="flex items-center justify-between gap-2">
    <x-ui.buttons.tab-selector wire:key="taskboard-table-tabs" :tabs="$v['tabs']" class="!mb-0"/>
    @include('livewire.dashboard.taskboard.create-button', ['kp' => 'taskboard-table'])
</div>

<x-ui.quota-meter wire:key="taskboard-table-meter" :label="$v['meterLabel']"
                  :used="$v['meterUsed']" :cap="$v['meterTotal']" :pct="$v['meterPct']"
                  :tone="$v['meterTone']" :icon="$v['meterIcon']"
                  :aria="$v['meterLabel']"/>

<div wire:key="taskboard-table-body" wire:loading.remove wire:target="setTableTab" class="flex flex-col gap-3">
    <x-ui.table
        wire:loading.class="opacity-60" wire:target="updateTaskStatus,cyclePriority,sortBy,resetSort,toggleShowArchived,toggleShowAllDone"
        tableClass="taskboard-table min-w-full w-full border-separate border-spacing-0 text-sm"
    >
        <x-slot:head>
            <tr>
                @if($selectionMode)
                    <th wire:key="taskboard-table-select-th" scope="col" class="{{ $thClass }} w-10 first:rounded-tr-2xl">
                        <x-ui.forms.checkbox :checked="$v['allSelected']"
                                             x-on:click.prevent.stop="$wire.toggleSelectAll()" title="انتخاب همهٔ ردیف‌های نمایش‌داده‌شده" aria-label="انتخاب همهٔ ردیف‌های نمایش‌داده‌شده"/>
                    </th>
                @endif
                <th scope="col" class="{{ $thClass }} {{ $selectionMode ? '' : 'first:rounded-tr-2xl' }}"><x-ui.table.sort-label column="title" :sort="$sort" :sortDir="$sortDir">عنوان</x-ui.table.sort-label></th>
                <th scope="col" data-col="status" class="{{ $thClass }}">وضعیت</th>
                <th scope="col" data-col="priority" class="{{ $thClass }} hidden md:table-cell"><x-ui.table.sort-label column="priority" :sort="$sort" :sortDir="$sortDir">اولویت</x-ui.table.sort-label></th>
                <th scope="col" data-col="deadline" class="{{ $thClass }} hidden md:table-cell"><x-ui.table.sort-label column="deadline" :sort="$sort" :sortDir="$sortDir">مهلت</x-ui.table.sort-label></th>
                <th scope="col" data-col="checklist" class="{{ $thClass }} hidden lg:table-cell">چک‌لیست</th>
                <th scope="col" data-col="people" class="{{ $thClass }} hidden md:table-cell">افراد</th>
                <th scope="col" class="{{ $thClass }} text-center last:rounded-tl-2xl">
                    <x-ui.table.tools :maximize="false" :collapse="false" wire:key="taskboard-table-tools">
                        <x-slot:extra>
                        <span wire:key="taskboard-table-archive" class="relative inline-flex">
                            <button type="button" wire:click="toggleShowArchived" wire:loading.attr="disabled" wire:target="toggleShowArchived,toggleShowAllDone"
                                    @class([
                                        $presenter->columnButtonBase(),
                                        'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' => $showArchived,
                                        $presenter->columnButtonIcon() => !$showArchived,
                                    ])
                                    title="{{ $showArchived ? 'نمایش انجام‌شده‌ها' : 'نمایش آرشیو' }}" aria-label="{{ $showArchived ? 'نمایش انجام‌شده‌ها' : 'نمایش آرشیو' }}">
                                <span class="material-symbols-rounded text-[16px]">{{ $showArchived ? 'unarchive' : 'archive' }}</span>
                            </button>
                            <span class="absolute -top-1 -left-1 flex h-4 w-4 min-w-[16px] items-center justify-center rounded-sm bg-[var(--md-sys-color-tertiary)] px-1 text-[9px] font-bold leading-none text-[var(--md-sys-color-on-tertiary)] shadow ring-2 ring-[var(--md-sys-color-surface)]">{{ convertToPersian($archivedCount > 99 ? '99+' : $archivedCount) }}</span>
                        </span>
                        @if(!$showArchived)
                            <button type="button" wire:key="taskboard-table-history" wire:click="toggleShowAllDone" wire:loading.attr="disabled" wire:target="toggleShowArchived,toggleShowAllDone"
                                    @class([
                                        $presenter->columnButtonBase(),
                                        'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $showAllDone,
                                        $presenter->columnButtonIcon() => !$showAllDone,
                                    ])
                                    title="{{ ($showAllDone || $search !== '') ? 'نمایش ۴۵ روز اخیر' : 'نمایش تمام موارد قدیمی‌تر' }}" aria-label="{{ ($showAllDone || $search !== '') ? 'نمایش ۴۵ روز اخیر' : 'نمایش تمام موارد قدیمی‌تر' }}">
                                <span class="material-symbols-rounded text-[16px]">{{ ($showAllDone || $search !== '') ? 'history_toggle_off' : 'history' }}</span>
                            </button>
                        @endif
                        </x-slot:extra>
                        <x-ui.table.density-toggle/>
                        <x-ui.table.sort-popover :options="['created' => 'تاریخ ایجاد', 'updated' => 'آخرین به‌روزرسانی', 'deadline' => 'مهلت', 'priority' => 'اولویت', 'title' => 'عنوان']"
                                                 :sort="$sort" :sortDir="$sortDir" :isDefault="$sort === ''"/>
                        <x-ui.table.col-toggle scope="taskboard-table" :columns="['status' => 'وضعیت', 'priority' => 'اولویت', 'deadline' => 'مهلت', 'checklist' => 'چک‌لیست', 'people' => 'افراد']"/>
                    </x-ui.table.tools>
                </th>
            </tr>
        </x-slot:head>

        @forelse($tableTasks as $task)
            @php
                ['m' => $m, 'c' => $c, 'taskId' => $taskId, 'isArchived' => $isArchived, 'ticketId' => $ticketId, 'canEdit' => $canEdit, 'statusCfg' => $statusCfg, 'statusChip' => $statusChip, 'hov' => $hov,'isDone' => $isDone, 'mainBtn' => $mainBtn, 'selected' => $selected, 'overdue' => $overdue] = $r = $detailPresenter->row($task, $selectionMode, $selectedTasks, $departmentOptions, $activeTab ?? null);
            @endphp
            <tr wire:key="taskboard-table-row-{{ $taskId }}"
                data-rf="task-{{ $taskId }}"
                data-ver="{{ $task['version'] ?? '' }}"
                @if($mainBtn) wire:click="{{ $mainBtn[2] }}" role="button" tabindex="0" x-on:keydown.enter.self.prevent="$el.click()" @endif
                x-show="{{ $m['showTaskExpression'] }}"
                x-bind:style="(! @js($m['isPending'] || $isArchived) && $store.tagged.tagBg(@js($taskId), @js('task'))) ? { backgroundColor: $store.tagged.tagBg(@js($taskId), @js('task')) } : {}"
                class="group relative isolate transition-colors hover:bg-[var(--md-sys-color-surface-container-low)] {{ $r['cursor'] }}
                    {{ $m['isPending'] ? 'bg-[var(--md-sys-color-error-container)]/30' : '' }}
                    {{ $r['dim'] }}">
                @if($selectionMode)
                    <td wire:key="taskboard-table-select-td" class="{{ $tdClass }} w-10" x-on:click.stop>
                        <x-ui.forms.checkbox :checked="$selected" x-on:click.prevent.stop="$wire.toggleTaskSelection({{ $taskId }})" aria-label="انتخاب وظیفه"/>
                    </td>
                @endif
                <td class="{{ $tdClass }} relative max-w-[22rem]">
                    <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 start-0 w-0.5 {{ $r['edge'] }}"></span>
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" x-data="{ open: {{ isset($openDetails[$taskId]) ? 'true' : 'false' }} }" x-on:click.stop="open = !open; $dispatch('taskboard-detail', { id: {{ $taskId }}, open }); $wire.toggleDetail({{ $taskId }}).then(() => { open = !! $wire.openDetails[{{ $taskId }}]; $dispatch('taskboard-detail', { id: {{ $taskId }}, open }) })" :aria-expanded="open" title="جزئیات بیشتر" aria-label="جزئیات بیشتر"
                                class="{{ $c['btn'] }} {{ $c['btnTone']['neu'] }} shrink-0">
                            <span class="material-symbols-rounded text-[18px] transition-transform duration-300" :class="open ? '' : 'rotate-90'">expand_more</span>
                        </button>
                        <span x-on:click.stop class="shrink-0">
                            <x-ui.forms.checkbox :checked="$isDone" :disabled="!$canEdit"
                                                 x-on:click.prevent.stop="$wire.updateTaskStatus({{ $taskId }}, '{{ $isDone ? 'todo' : 'done' }}', '{{ $task['version'] }}')"
                                                 title="{{ $isDone ? 'بازگرداندن به «انجام‌نشده»' : 'علامت‌گذاری به‌عنوان انجام‌شده' }}" aria-label="{{ $isDone ? 'بازگرداندن به «انجام‌نشده»' : 'علامت‌گذاری به‌عنوان انجام‌شده' }}"/>
                        </span>
                        <div class="flex flex-col gap-0.5 min-w-0">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="font-bold text-sm whitespace-normal line-clamp-2 md:line-clamp-1 {{ $overdue ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface)]' }}" dir="auto" title="{{ $r['title'] }}">{{ $r['title'] }}</span>
                                <span x-show="isFavorite({{ $taskId }})" x-cloak class="material-symbols-rounded text-[14px] shrink-0 text-[var(--md-sys-color-tertiary)] font-fill">push_pin</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 min-w-0 text-[10px] text-[var(--md-sys-color-on-surface-variant)]/70">
                                <span class="shrink-0 tabular-nums">#{{ $taskId }}</span>
                                @if($m['projectLabel'])
                                    @if($m['projectHasLink'])
                                        <a wire:key="taskboard-table-project-link" href="{{ route('projects', ['open' => $task['project_id'], 'tab' => 'report']) }}" wire:navigate x-on:click.stop
                                           class="inline-flex items-center gap-0.5 min-w-0 text-[var(--md-sys-color-primary)] hover:brightness-110 transition" title="پروژه: {{ $m['projectLabel'] }}">
                                            <span class="material-symbols-rounded text-[12px] shrink-0">workspaces</span>
                                            <span class="max-w-[120px] truncate" dir="auto">{{ $m['projectLabel'] }}</span>
                                        </a>
                                    @else
                                        <span wire:key="taskboard-table-project-plain" class="inline-flex items-center gap-0.5 min-w-0" title="برچسب پروژه (بدون پروژهٔ متصل): {{ $m['projectLabel'] }}">
                                            <span class="material-symbols-rounded text-[12px] shrink-0">workspaces</span>
                                            <span class="max-w-[120px] truncate" dir="auto">{{ $m['projectLabel'] }}</span>
                                        </span>
                                    @endif
                                @endif
                                @if($ticketId)
                                    <a wire:key="taskboard-table-ticket" href="{{ route('ths', ['open' => $ticketId]) }}" wire:navigate x-on:click.stop title="مشاهده تیکت مرتبط" class="{{ $c['cb'] }} {{ $c['tone']['pri'] }} hover:brightness-110 transition">
                                        <span class="material-symbols-rounded text-[12px]">support_agent</span>
                                        <span>از تیکت</span>
                                    </a>
                                @endif
                                @if(($task['replies_count'] ?? 0) > 0)
                                    <span wire:key="taskboard-table-replies" title="پاسخ‌ها" class="inline-flex shrink-0 items-center gap-0.5 text-[var(--md-sys-color-tertiary)]">
                                        <span class="material-symbols-rounded text-[12px]">forum</span>{{ convertToPersian($task['replies_count']) }}
                                    </span>
                                @endif
                                @if($m['attachmentsCount'] > 0)
                                    <span wire:key="taskboard-table-attachments" title="پیوست‌ها" class="inline-flex shrink-0 items-center gap-0.5 text-[var(--md-sys-color-tertiary)]">
                                        <span class="material-symbols-rounded text-[12px]">attach_file</span>{{ convertToPersian($m['attachmentsCount']) }}
                                    </span>
                                @endif
                                @include('livewire.dashboard.taskboard.row-hints', ['kp' => 'taskboard-table', 'hideStale' => true])
                            </div>
                        </div>
                    </div>
                </td>
                <td data-col="status" class="{{ $tdClass }}" x-on:click.stop>
                    @include('livewire.dashboard.taskboard.status-cell', ['kp' => 'taskboard-table'])
                    @if($m['stateChip'])
                        <span wire:key="taskboard-table-state" title="نتیجهٔ کار: {{ $m['stateChip']['label'] }}" class="mt-1 {{ $c['cb'] }} {{ $c['bd'] }} {{ $m['stateChip']['class'] }}">
                            <span class="material-symbols-rounded text-[12px]">{{ $m['stateChip']['icon'] }}</span>
                            <span>{{ $m['stateChip']['label'] }}</span>
                        </span>
                    @endif
                </td>
                <td data-col="priority" class="{{ $tdClass }} hidden md:table-cell" x-on:click.stop>
                    @if($chip = $r['priorityChip'])
                        <button wire:key="taskboard-table-priority" type="button"
                                title="{{ $m['canCyclePriority'] ? 'تغییر اولویت' : $chip['label'] }}"
                                x-on:click="{{ $m['canCyclePriority'] ? '$wire.cyclePriority(' . $taskId . ')' : 'event.preventDefault()' }}"
                                class="{{ $c['cb'] }} {{ $c['bd'] }} {{ $chip['class'] }} {{ $m['canCyclePriority'] ? 'hover:brightness-110 active:scale-95 transition cursor-pointer' : 'cursor-default' }}">
                            <span class="material-symbols-rounded text-[12px] {{ $chip['isUrgent'] ? 'font-fill' : '' }}">flag</span>
                            <span class="{{ $chip['isUrgent'] ? 'animate-alert-soft' : '' }}">{{ $chip['label'] }}</span>
                        </button>
                    @else
                        <span wire:key="taskboard-table-priority-none" class="text-[var(--md-sys-color-on-surface-variant)]/60">—</span>
                    @endif
                </td>
                <td data-col="deadline" class="{{ $tdClass }} hidden md:table-cell">
                    <div class="flex flex-col items-start gap-1">
                        @if($m['hasDeadline'])
                            <span wire:key="taskboard-table-deadline" title="{{ $m['deadlineTitle'] }}" class="{{ $c['cb'] }} {{ $overdue ? $c['tone']['over'] : $c['tone']['neu'] }}">
                                <span class="material-symbols-rounded text-[12px]">schedule</span>
                                <span class="tracking-wide">{{ $r['deadlineText'] }}</span>
                            </span>
                        @else
                            <span wire:key="taskboard-table-deadline-none" class="text-[var(--md-sys-color-on-surface-variant)]/60">—</span>
                        @endif
                        @if($c['urgencyChip'])
                            <span wire:key="taskboard-table-urgency" class="{{ $c['cb'] }} {{ $c['tone'][$c['urgencyChip'][1]] }}">
                                <span class="material-symbols-rounded text-[12px]">{{ $c['urgencyChip'][0] }}</span>
                                <span>{{ $m['urgency']['label'] }}</span>
                            </span>
                        @endif
                    </div>
                </td>
                <td data-col="checklist" class="{{ $tdClass }} hidden lg:table-cell">
                    @if($m['checklistTotal'] > 0)
                        <span wire:key="taskboard-table-checklist" title="چک‌لیست: {{ convertToPersian($m['checklistDone']) }} از {{ convertToPersian($m['checklistTotal']) }}" class="inline-flex items-center">
                            <x-ui.decor.progress-ring :percent="$task['progress_percent']" :size="26" :stroke="3" :label="$m['checklistDone'].'/'.$m['checklistTotal']"
                                                      :color="$r['isComplete'] ?'var(--md-sys-color-on-tertiary-container)' : 'var(--md-sys-color-on-surface-variant)'"/>
                        </span>
                    @else
                        <span wire:key="taskboard-table-checklist-none" class="text-[var(--md-sys-color-on-surface-variant)]/60">—</span>
                    @endif
                </td>
                <td data-col="people" class="{{ $tdClass }} hidden md:table-cell">
                    <div class="flex items-center gap-2">
                        @if($c['assignee'])
                            <span wire:key="taskboard-table-assignee" title="{{ $c['assignee'][3] }}" class="{{ $c['cb'] }} {{ $c['tone'][$c['assignee'][2]] }}">
                                <span class="material-symbols-rounded text-[12px]">{{ $c['assignee'][1] }}</span>
                                <span class="max-w-[120px] truncate" dir="auto">{{ $c['assignee'][3] }}</span>
                            </span>
                        @endif
                        @if(!empty($m['collaboratorUsers']))
                            <x-ui.decor.avatar-stack wire:key="taskboard-table-collaborators" :users="$m['collaboratorUsers']"
                                                     title="همکاران: {{ $r['collabNames'] }}"/>
                        @endif
                        @if(!$c['assignee'] && empty($m['collaboratorUsers']))
                            <span wire:key="taskboard-table-people-none" class="text-[var(--md-sys-color-on-surface-variant)]/60">—</span>
                        @endif
                    </div>
                </td>
                <td class="{{ $tdClass }} align-middle text-center" x-on:click.stop>
                    <div class="inline-flex flex-wrap items-center justify-center gap-1 max-md:w-28">
                        @include('livewire.dashboard.taskboard.row-rail', ['kp' => 'taskboard-table'])
                    </div>
                </td>
            </tr>
            @if(isset($openDetails[$taskId]))
                @include('livewire.dashboard.taskboard.table-detail')
            @else
                <tr wire:key="taskboard-table-detail-loading-{{ $taskId }}" x-data="{ show: false }" x-on:taskboard-detail.window="if ($event.detail.id === {{ $taskId }}) show = $event.detail.open" x-show="show" x-cloak style="display: none;">
                    <td colspan="{{ $selectionMode ? 8 : 7 }}" class="border-b border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-low)] px-4 md:px-6 py-4" role="status" aria-label="در حال بارگذاری...">
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            <x-ui.loaders.skeleton.bar width="w-2/3" height="h-5"/>
                            <x-ui.loaders.skeleton.bar width="w-1/2" height="h-5"/>
                            <x-ui.loaders.skeleton.bar height="h-12"/>
                            <x-ui.loaders.skeleton.bar height="h-12"/>
                        </div>
                    </td>
                </tr>
            @endif
        @empty
            <tr wire:key="taskboard-table-empty-row">
                <td colspan="{{ $selectionMode ? 8 : 7 }}" class="py-8">
                    @if($v['empty']['archiveEmpty'])
                        <div wire:key="taskboard-table-empty-archive" class="contents">
                            <x-ui.empty icon="archive" title="وظیفه‌ای در آرشیو نیست" variant="list"/>
                        </div>
                    @elseif($v['empty']['olderExist'])
                        <div wire:key="taskboard-table-empty-window" class="contents">
                            <x-ui.empty icon="history" title="وظیفهٔ انجام‌شده‌ای در ۴۵ روز اخیر نیست" description="برای دیدن وظایف انجام‌شدهٔ قدیمی‌تر، دکمهٔ زیر را بزنید" variant="list">
                                <x-slot:slot>
                                    <button type="button" wire:click="toggleShowAllDone"
                                            class="ripple-effect px-3 py-1.5 rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1">
                                        <span class="material-symbols-rounded text-[14px]">history</span>
                                        نمایش موارد قدیمی‌تر
                                    </button>
                                </x-slot:slot>
                            </x-ui.empty>
                        </div>
                    @else
                        <div wire:key="taskboard-table-empty-none" class="contents">
                            <x-ui.empty icon="inbox" title="وظیفه‌ای برای نمایش نیست" description="وظیفه‌ای اضافه کنید یا فیلترها را تغییر دهید." variant="list">
                                @if($action = $presenter->emptyAction($activeFilterCount > 0 || $search !== '', $tableTab))
                                    <x-slot:slot>
                                        @include('livewire.dashboard.taskboard.empty-action', ['kp' => 'taskboard-table'])
                                    </x-slot:slot>
                                @endif
                            </x-ui.empty>
                        </div>
                    @endif
                </td>
            </tr>
        @endforelse
    </x-ui.table>

    @if($tableTotal > count($tableTasks))
        <div wire:key="taskboard-table-load-more" class="flex justify-center pb-6 w-full mt-4">
            <x-ui.buttons.load-more
                action="loadMoreTable"
                text="بارگذاری بیشتر"
                loading-text="در حال دریافت..."
                icon="expand_more"
                class="font-medium text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-surface)] px-5 py-2.5 rounded-xl border border-[var(--md-sys-color-outline-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] hover:border-[var(--md-sys-color-primary)] shadow-sm hover:shadow-md"
            />
        </div>
    @endif
</div>

<div wire:key="taskboard-table-skeleton" wire:loading.flex wire:target="setTableTab" class="flex-col gap-2" role="status" aria-label="در حال بارگذاری...">
    <x-ui.loaders.skeleton.table-stripe :columns="7" :rows="6"/>
</div>
