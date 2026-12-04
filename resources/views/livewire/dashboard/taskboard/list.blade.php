<div wire:key="taskboard-list-groups" wire:loading.class="opacity-60" wire:target="updateTaskStatus,cyclePriority,sortBy,resetSort,toggleShowArchived,toggleShowAllDone"
     class="taskboard-list flex flex-col gap-3 pt-2">
    @foreach($listPresenter->groups($columns, $tasks, $totalCount) as $col => $g)
        <section wire:key="taskboard-list-group-{{ $col }}" class="rounded-2xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface)] shadow-sm overflow-hidden">
            <div class="flex flex-col gap-2 px-4 py-3 md:flex-row md:items-center md:gap-4 bg-[var(--md-sys-color-surface-container-low)]"
                 :class="isCollapsed('{{ $col }}') ? '' : 'border-b border-[var(--md-sys-color-outline-variant)]'">
                <div class="flex min-w-0 flex-1 items-center gap-2">
                    <button type="button" x-on:click="toggleCollapsed('{{ $col }}')" :aria-expanded="!isCollapsed('{{ $col }}')"
                            class="flex min-w-0 flex-1 items-center gap-2 text-start" title="باز یا جمع کردن گروه" aria-label="باز یا جمع کردن گروه {{ $g['cfg']['title'] }}">
                        <span class="material-symbols-rounded !text-[18px] shrink-0 text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-300"
                              :class="isCollapsed('{{ $col }}') ? 'rotate-90' : ''">expand_more</span>
                        <span class="text-base leading-none shrink-0" aria-hidden="true">{{ $g['cfg']['icon'] }}</span>
                        <span class="truncate text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $g['cfg']['title'] }}</span>
                        <x-ui.badge class="!px-1.5 !py-0.5 !text-[10px] shrink-0">{{ convertToPersian($g['used']) }}</x-ui.badge>
                    </button>
                    @if($col === 'todo')
                        @include('livewire.dashboard.taskboard.create-button', ['kp' => 'taskboard-list'])
                    @endif
                    @if($col === 'done')
                        <div wire:key="taskboard-list-done-tools" class="flex shrink-0 items-center gap-0.5">
                            <span wire:key="taskboard-list-done-archive" class="relative inline-flex">
                                <button type="button" wire:click="toggleShowArchived" wire:loading.attr="disabled" wire:target="toggleShowArchived,toggleShowAllDone"
                                        @class([
                                            $presenter->columnButtonBase(),
                                            'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' => $showArchived,
                                            $presenter->columnButtonIcon() => !$showArchived,
                                        ])
                                        title="{{ $showArchived ? 'نمایش انجام‌شده‌ها' : 'نمایش آرشیو' }}" aria-label="{{ $showArchived ? 'نمایش انجام‌شده‌ها' : 'نمایش آرشیو' }}">
                                    <span class="material-symbols-rounded text-[16px]">{{ $showArchived ? 'unarchive' : 'archive' }}</span>
                                </button>
                                <span class="absolute -top-1 -left-1 flex h-4 w-4 min-w-[16px] items-center justify-center rounded-sm bg-[var(--md-sys-color-tertiary)] px-1 text-[9px] font-bold leading-none text-[var(--md-sys-color-on-tertiary)] shadow ring-2 ring-[var(--md-sys-color-surface)]">{{ $archivedCount > 99 ? '99+' : $archivedCount }}</span>
                            </span>
                            @if(!$showArchived)
                                <button type="button" wire:key="taskboard-list-done-history" wire:click="toggleShowAllDone" wire:loading.attr="disabled" wire:target="toggleShowArchived,toggleShowAllDone"
                                        @class([
                                            $presenter->columnButtonBase(),
                                            'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $showAllDone,
                                            $presenter->columnButtonIcon() => !$showAllDone,
                                        ])
                                        title="{{ ($showAllDone || $search !== '') ? 'نمایش ۴۵ روز اخیر' : 'نمایش تمام موارد قدیمی‌تر' }}" aria-label="{{ ($showAllDone || $search !== '') ? 'نمایش ۴۵ روز اخیر' : 'نمایش تمام موارد قدیمی‌تر' }}">
                                    <span class="material-symbols-rounded text-[16px]">{{ ($showAllDone || $search !== '') ? 'history_toggle_off' : 'history' }}</span>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
                <x-ui.quota-meter wire:key="taskboard-list-meter-{{ $col }}" class="w-full md:w-56 shrink-0" label="سهم از کل وظایف"
                                  :used="$g['used']" :cap="$g['meterTotal']" :pct="$g['pct']"
                                  :tone="$g['cfg']['bar']" :icon="$g['cfg']['tabIcon']" aria="سهم از کل وظایف"/>
            </div>

            <div x-show="!isCollapsed('{{ $col }}')">
                @forelse($g['tasks'] as $task)
                    @php
                        ['m' => $m, 'c' => $c, 'taskId' => $taskId, 'isArchived' => $isArchived, 'ticketId' => $ticketId, 'canEdit' => $canEdit, 'statusCfg' => $rowCfg, 'statusChip' => $statusChip, 'hov' => $hov,'isDone' => $isDone, 'mainBtn' => $mainBtn, 'selected' => $selected, 'overdue' => $overdue] = $r = $detailPresenter->row($task, $selectionMode, $selectedTasks, $departmentOptions, $activeTab ?? null);
                    @endphp
                    <div wire:key="taskboard-list-row-{{ $taskId }}"
                         data-rf="task-{{ $taskId }}"
                         data-ver="{{ $task['version'] ?? '' }}"
                         x-data="{ open: {{ isset($openDetails[$taskId]) ? 'true' : 'false' }} }"
                         x-show="{{ $m['showTaskExpression'] }}"
                         x-bind:style="(! @js($m['isPending'] || $isArchived) && $store.tagged.tagBg(@js($taskId), @js('task'))) ? { backgroundColor: $store.tagged.tagBg(@js($taskId), @js('task')) } : {}"
                         class="group relative border-t border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] [content-visibility:auto] [contain-intrinsic-size:auto_72px]
                            {{ $m['isPending'] ? 'bg-[var(--md-sys-color-error-container)]/30' : '' }}">
                    <div @if($mainBtn) x-on:click="$event.target.closest('button,a,input,label,[data-no-row]') || $wire.{{ $mainBtn[2] }}" tabindex="0" x-on:keydown.enter.self.prevent="$el.click()" @endif
                         class="taskboard-list-row relative flex flex-wrap items-center gap-2 px-4 py-3 transition-colors hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_3%,transparent)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[var(--md-sys-color-primary)]/40 max-md:px-3 lg:[@media(hover:hover)]:flex-nowrap
                            {{ $r['cursor'] }}
                            {{ $r['dim'] }}">
                        <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 start-0 w-0.5 {{ $r['edge'] }}"></span>
                        <div class="flex shrink-0 items-center gap-1">
                            @if($selectionMode)
                                <span wire:key="taskboard-list-select" class="shrink-0">
                                    <x-ui.forms.checkbox :checked="$selected" x-on:click.prevent="$wire.toggleTaskSelection({{ $taskId }})" aria-label="انتخاب وظیفه"/>
                                </span>
                            @endif
                            <button type="button" x-on:click="open = !open; $wire.toggleDetail({{ $taskId }}).then(() => open = !! $wire.openDetails[{{ $taskId }}])" :aria-expanded="open" aria-controls="taskboard-list-panel-{{ $taskId }}" title="جزئیات بیشتر" aria-label="جزئیات بیشتر"
                                    class="{{ $c['btn'] }} {{ $c['btnTone']['neu'] }} shrink-0">
                                <span class="material-symbols-rounded text-[16px] transition-transform duration-200" :class="open ? '-rotate-90' : ''">chevron_left</span>
                            </button>
                            <span class="shrink-0">
                                <x-ui.forms.checkbox :checked="$isDone" :disabled="!$canEdit"
                                                     x-on:click.prevent="$wire.updateTaskStatus({{ $taskId }}, '{{ $isDone ? 'todo' : 'done' }}', '{{ $task['version'] }}')"
                                                     title="{{ $isDone ? 'بازگرداندن به «انجام‌نشده»' : 'علامت‌گذاری به‌عنوان انجام‌شده' }}" aria-label="{{ $isDone ? 'بازگرداندن به «انجام‌نشده»' : 'علامت‌گذاری به‌عنوان انجام‌شده' }}"/>
                            </span>
                        </div>

                        <div class="flex min-w-0 flex-col gap-0.5 max-md:flex-1 max-md:basis-3/5 md:w-[26%] md:min-w-[12rem] md:max-w-[26%] md:flex-none">
                            <div class="flex min-w-0 items-center gap-1">
                                <span x-show="isFavorite({{ $taskId }})" x-cloak class="material-symbols-rounded text-[12px] shrink-0 text-[var(--md-sys-color-tertiary)] font-fill">push_pin</span>
                                <span class="block min-w-0 truncate text-sm font-bold max-md:line-clamp-2 max-md:whitespace-normal {{ $overdue ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface)]' }}" dir="auto" title="{{ $r['title'] }}">{{ $r['title'] }}</span>
                            </div>
                            <div class="flex min-w-0 items-center gap-1.5 overflow-hidden whitespace-nowrap text-[10px] text-[var(--md-sys-color-on-surface-variant)]/70">
                                <span class="shrink-0 tabular-nums">#{{ $taskId }}</span>
                                @if($m['projectLabel'])
                                    @if($m['projectHasLink'])
                                        <a wire:key="taskboard-list-project-link" href="{{ route('projects', ['open' => $task['project_id'], 'tab' => 'report']) }}" wire:navigate
                                           class="inline-flex min-w-0 items-center gap-0.5 text-[var(--md-sys-color-primary)] hover:brightness-110 transition" title="پروژه: {{ $m['projectLabel'] }}">
                                        <span class="material-symbols-rounded text-[12px] shrink-0">workspaces</span>
                                        <span class="max-w-[120px] truncate" dir="auto">{{ $m['projectLabel'] }}</span>
                                    </a>
                                    @else
                                    <span wire:key="taskboard-list-project-plain" class="inline-flex min-w-0 items-center gap-0.5" title="برچسب پروژه (بدون پروژهٔ متصل): {{ $m['projectLabel'] }}">
                                        <span class="material-symbols-rounded text-[12px] shrink-0">workspaces</span>
                                        <span class="max-w-[120px] truncate" dir="auto">{{ $m['projectLabel'] }}</span>
                                    </span>
                                    @endif
                                @endif
                                @if($ticketId)
                                    <a wire:key="taskboard-list-ticket" href="{{ route('ths', ['open' => $ticketId]) }}" wire:navigate title="مشاهده تیکت مرتبط" class="{{ $c['cb'] }} {{ $c['tone']['pri'] }} shrink-0 hover:brightness-110 transition">
                                        <span class="material-symbols-rounded text-[12px]">support_agent</span>
                                        <span>از تیکت</span>
                                    </a>
                                @endif
                                @include('livewire.dashboard.taskboard.row-hints', ['kp' => 'taskboard-list'])
                            </div>
                        </div>

                        <span aria-hidden="true" class="hidden h-6 shrink-0 border-s border-[var(--md-sys-color-outline-variant)] md:[@media(hover:hover)]:block"></span>

                        <div class="flex shrink-0 items-center gap-1.5 max-md:flex-wrap">
                            <div data-col="status" data-no-row class="shrink-0">
                                @include('livewire.dashboard.taskboard.status-cell', ['kp' => 'taskboard-list', 'statusCfg' => $rowCfg])
                            </div>
                            @if($chip = $r['priorityChip'])
                                <div wire:key="taskboard-list-priority" data-col="priority" data-no-row class="shrink-0">
                                    <button type="button"
                                            title="{{ $m['canCyclePriority'] ? 'تغییر اولویت' : $chip['label'] }}"
                                            x-on:click="{{ $m['canCyclePriority'] ? '$wire.cyclePriority(' . $taskId . ')' : 'event.preventDefault()' }}"
                                            class="{{ $c['cb'] }} {{ $c['bd'] }} {{ $chip['class'] }} {{ $m['canCyclePriority'] ? 'hover:brightness-110 active:scale-95 transition cursor-pointer' : 'cursor-default' }}">
                                        <span class="material-symbols-rounded text-[12px] {{ $chip['isUrgent'] ? 'font-fill' : '' }}">flag</span>
                                        <span class="{{ $chip['isUrgent'] ? 'animate-alert-soft' : '' }}">{{ $chip['label'] }}</span>
                                    </button>
                                </div>
                            @endif
                            @if($m['hasDeadline'])
                                <div wire:key="taskboard-list-deadline" data-col="deadline" class="shrink-0">
                                    <span title="{{ $m['deadlineTitle'] }}" class="{{ $c['cb'] }} {{ $overdue ? $c['tone']['over'] : $c['tone']['neu'] }}">
                                        <span class="material-symbols-rounded text-[12px]">schedule</span>
                                        <span class="tracking-wide">{{ $r['deadlineText'] }}</span>
                                    </span>
                                </div>
                            @endif
                            @if($m['checklistTotal'] > 0)
                                <div wire:key="taskboard-list-checklist" data-col="checklist" class="shrink-0">
                                    <span title="چک‌لیست: {{ convertToPersian($m['checklistDone']) }} از {{ convertToPersian($m['checklistTotal']) }}" class="inline-flex items-center px-1 py-0.5 rounded-lg border {{ $r['isComplete'] ? $c['bd'] . ' bg-[var(--md-sys-color-tertiary-container)]' : $c['tone']['neu'] }}">
                                        <x-ui.decor.progress-ring :percent="$task['progress_percent']" :size="26" :stroke="3" :label="$m['checklistDone'].'/'.$m['checklistTotal']"
                                                                  :color="$r['isComplete'] ?'var(--md-sys-color-on-tertiary-container)' : 'var(--md-sys-color-on-surface-variant)'"/>
                                    </span>
                                </div>
                            @endif
                            @if(!empty($m['collaboratorUsers']))
                                <div wire:key="taskboard-list-collaborators" data-col="people" class="shrink-0">
                                    <x-ui.decor.avatar-stack :users="$m['collaboratorUsers']"
                                                             title="همکاران: {{ $r['collabNames'] }}"/>
                                </div>
                            @elseif($c['assignee'])
                                <div wire:key="taskboard-list-assignee" data-col="people" class="shrink-0">
                                    <span title="{{ $c['assignee'][3] }}" class="{{ $c['cb'] }} {{ $c['tone'][$c['assignee'][2]] }}">
                                        <span class="material-symbols-rounded text-[12px]">{{ $c['assignee'][1] }}</span>
                                        <span class="max-w-[140px] truncate" dir="auto">{{ $c['assignee'][3] }}</span>
                                    </span>
                                </div>
                            @endif
                        </div>

                        <div data-no-row class="taskboard-list-rail">
                            @include('livewire.dashboard.taskboard.row-rail', ['kp' => 'taskboard-list'])
                        </div>
                    </div>

                    @if(isset($openDetails[$taskId]))
                        <div wire:key="taskboard-list-detail" class="contents">
                            @include('livewire.dashboard.taskboard.list-detail')
                        </div>
                    @else
                        <div wire:key="taskboard-list-detail-loading" x-show="open" x-cloak style="display: none;" role="status" aria-label="در حال بارگذاری..." class="grid grid-cols-1 gap-3 bg-[var(--md-sys-color-surface-container-low)] px-4 py-4 md:grid-cols-2">
                            <x-ui.loaders.skeleton.bar width="w-2/3" height="h-5"/>
                            <x-ui.loaders.skeleton.bar width="w-1/2" height="h-5"/>
                            <x-ui.loaders.skeleton.bar height="h-12"/>
                            <x-ui.loaders.skeleton.bar height="h-12"/>
                        </div>
                    @endif
                    </div>
                @empty
                    @php($empty = $presenter->emptyStateFlags($col, $showAllDone, $showArchived, $search, $doneTotalCount))
                    <div wire:key="taskboard-list-empty-{{ $col }}" class="contents">
                        <div class="px-4 py-6">
                            @if($empty['archiveEmpty'])
                                <div wire:key="taskboard-list-empty-archive" class="contents">
                                    <x-ui.empty icon="archive" title="وظیفه‌ای در آرشیو نیست" variant="list" fill/>
                                </div>
                            @elseif($empty['olderExist'])
                                <div wire:key="taskboard-list-empty-window" class="contents">
                                    <x-ui.empty icon="history" title="وظیفهٔ انجام‌شده‌ای در ۴۵ روز اخیر نیست" description="برای دیدن وظایف انجام‌شدهٔ قدیمی‌تر، دکمهٔ زیر را بزنید" variant="list" fill>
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
                                <div wire:key="taskboard-list-empty-none" class="contents">
                                    <x-ui.empty icon="inbox" title="وظیفه‌ای برای نمایش نیست" description="وظیفه‌ای اضافه کنید یا فیلترها را تغییر دهید." variant="list" fill>
                                        @if($action = $presenter->emptyAction($activeFilterCount > 0 || $search !== ''))
                                            <x-slot:slot>
                                                @include('livewire.dashboard.taskboard.empty-action', ['kp' => 'taskboard-list'])
                                            </x-slot:slot>
                                        @endif
                                    </x-ui.empty>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforelse

                @if($g['shown'] > 0)
                    <div wire:key="taskboard-list-footer-{{ $col }}" class="flex flex-col items-center gap-1 px-4 py-2">
                        <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">نمایش {{ convertToPersian($g['shown']) }} از {{ convertToPersian($g['used']) }} وظیفه</span>
                        @if($g['hasMore'])
                            <x-ui.buttons.load-more wire:key="taskboard-list-load-more-{{ $col }}" action="loadMoreGroup('{{ $col }}')" click="$wire.loadMoreGroup('{{ $col }}')" text="نمایش بیشتر" loading-text="در حال بارگذاری…"
                                                    class="mx-auto my-1 px-4 py-2 rounded-xl text-xs font-medium bg-[var(--md-sys-color-surface-variant)]/50 text-[var(--md-sys-color-on-surface-variant)]"/>
                        @endif
                    </div>
                @endif
            </div>
        </section>
    @endforeach
</div>
