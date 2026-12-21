@php
    $taskId = $task['id'];
    $isArchived = (bool) ($task['is_archived'] ?? false);
    $canChangeStatus = (bool) ($task['can_change_status'] ?? false);
    $ticketId = $task['ticket_id'] ?? null;
    $canEdit = $canChangeStatus && !$isArchived && empty($task['is_frozen']);

    $card = $presenter->cardMeta($task, $isPersonalBoard, $departmentOptions);
    extract($card + [
        'unit' => null, 'section' => null, 'projectLabel' => null, 'projectHasLink' => false,
        'isPendingApproval' => false, 'canApprove' => false, 'metaChips' => [],
        'actionSourceChip' => null, 'lastTouchedBy' => null,
    ], EXTR_SKIP);

    extract($presenter->cardChrome($task, $card, $isPersonalBoard, $activeTab ?? null, $column ?? 'todo'), EXTR_SKIP);
@endphp

<div
    wire:key="task-card-{{ $taskId }}"
    data-rf="task-{{ $taskId }}"
    data-ver="{{ $task['version'] ?? '' }}"
    draggable="{{ $canEdit ? 'true' : 'false' }}"
    x-on:dragstart="{{ $canEdit ? 'handleDragStart($event, ' . $taskId . ')' : 'event.preventDefault()' }}"
    x-on:dragend="handleDragEnd($event)"
    x-on:dragover.prevent
    x-on:drop.stop="handleCardDrop($event, {{ $taskId }}, @js($column))"
    x-show="{{ $showTaskExpression }}"
    x-bind:class="{ 'order-first': {{ $isFavoriteExpression }} }"
    x-bind:style="(! @js($isUrgent || $isPending || $isArchived) && $store.tagged.tagBg(@js($taskId), @js('task'))) ? { backgroundColor: $store.tagged.tagBg(@js($taskId), @js('task')) } : {}"
    class="group relative flex flex-col p-4 md:p-5 pt-6 taskboard-card rounded-2xl animate-bubble-in [content-visibility:auto] [contain-intrinsic-size:auto_260px] transition-all duration-300 active:scale-[0.98] select-none
        {{ $isPending ? 'bg-[var(--md-sys-color-error-container)]/30 shadow-[0_0_15px_color-mix(in_srgb,var(--md-sys-color-error)_40%,transparent)] animate-pulse-slow' : 'bg-[var(--md-sys-color-primary-container)]/70 shadow-sm' }}
        {{ $isArchived ? 'cursor-default opacity-70 grayscale' : ($canEdit ? 'cursor-grab active:cursor-grabbing' : 'cursor-default opacity-80') }}
        {{ !$isArchived && $isPendingApproval ? 'opacity-50' : '' }} {{ $isUrgent ? 'taskboard-card--urgent' : '' }}"
    dir="rtl"
    style="{{ $isUrgent ? '--urgency:' . $urgency['score'] . ';' : '' }}"
>
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-32 md:w-40 h-[3px] rounded-b-full opacity-80 group-hover:opacity-100 transition-opacity bg-gradient-to-r {{ $colState['lightGradient'] }} animate-subtle-pulse"
         style="box-shadow: 0 4px 12px color-mix(in srgb, var(--md-sys-color-{{ $colState['color'] }}) 40%, transparent);"></div>

    @if($isPersonalBoard && $selectionMode)
        @php $selected = in_array($taskId, $selectedTasks); @endphp
        <button
            wire:key="taskboard-selection-btn"
            wire:click="toggleTaskSelection({{ $taskId }})"
            class="absolute top-3 right-3 min-w-[28px] min-h-[28px] rounded-lg flex items-center justify-center transition-all duration-150 {{ $selected ? 'bg-[var(--md-sys-color-primary)]' : 'bg-[var(--md-sys-color-surface-container-highest)]' }}"
        >
            @if($selected)
                <span wire:key="taskboard-selection-check" class="material-symbols-rounded text-sm text-[var(--md-sys-color-on-primary)]">check</span>
            @endif
        </button>
    @endif

    <div class="flex items-center justify-between gap-2 pb-2.5 border-b {{ $bd }} text-[10px] font-medium tracking-wider text-[var(--md-sys-color-on-surface-variant)]/70">
        <div class="flex items-center gap-1 min-w-0">
            <span class="shrink-0 tabular-nums">#{{ $taskId }}</span>
            @if($projectLabel)
                @if($projectHasLink)
                    <a wire:key="taskboard-card-project-link" href="{{ route('projects', ['open' => $task['project_id'], 'tab' => 'report']) }}" wire:navigate
                       class="inline-flex items-center gap-0.5 min-w-0 text-[var(--md-sys-color-primary)] hover:brightness-110 transition" title="پروژه: {{ $projectLabel }}">
                        <span class="material-symbols-rounded !text-[14px] !scale-100 shrink-0">workspaces</span>
                        <span class="max-w-[120px] truncate" dir="auto">{{ $projectLabel }}</span>
                    </a>
                @else
                    <span wire:key="taskboard-card-project-plain" class="inline-flex items-center gap-0.5 min-w-0" title="برچسب پروژه (بدون پیوند): {{ $projectLabel }}">
                        <span class="material-symbols-rounded !text-[14px] !scale-100 shrink-0">workspaces</span>
                        <span class="max-w-[120px] truncate" dir="auto">{{ $projectLabel }}</span>
                    </span>
                @endif
                <span wire:key="taskboard-card-project-dot" class="shrink-0">•</span>
            @endif
            <span class="truncate">{{ $task['created_formatted'] }}</span>
        </div>

        <div class="flex items-center gap-1.5 shrink-0">
            @if(($task['replies_count'] ?? 0) > 0)
                <span wire:key="taskboard-card-replies" class="inline-flex items-center gap-0.5">
                    <span class="material-symbols-rounded !text-[14px] !scale-100">forum</span>{{ convertToPersian($task['replies_count']) }}
                </span>
            @endif
            @if($attachmentsCount > 0)
                <x-ui.hover-popover wire:key="taskboard-card-attachments" :alignment="$pop" width="w-48" surface="tertiary">
                    <x-slot:trigger>
                        <span class="inline-flex items-center gap-0.5"><span class="material-symbols-rounded !text-[14px] !scale-100">attach_file</span>{{ $attachmentsCount }}</span>
                    </x-slot:trigger>
                    <x-slot:body>
                        <div class="max-h-48 overflow-y-auto custom-scrollbar divide-y divide-[var(--md-sys-color-outline-variant)]/30">
                            @foreach($attachments as $attachment)
                                @php
                                    $path = $attachment['path'] ?? '';
                                    $name = $attachment['name'] ?? basename($path);
                                    $isImage = $presenter->isImage($attachment['mime'] ?? null);
                                    $fileIcon = $dmsPresenter->extensionIcon(pathinfo($path, PATHINFO_EXTENSION));
                                @endphp
                                <a wire:key="taskboard-attachment-{{ $isImage ? 'image' : 'file' }}-{{ crc32($path) }}" href="{{ $url($path) }}"
                                   @if($isImage) data-fancybox="task-{{ $taskId }}-attachments" data-caption="{{ $attachment['name'] ?? '' }}" @else target="_blank" @endif
                                   class="flex items-center gap-2 px-3 py-2 text-xs text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-container-highest)] transition-colors">
                                    @if($isImage)
                                        <img src="{{ $url($path) }}" class="w-5 h-5 rounded object-cover shrink-0" alt="">
                                    @else
                                        <span class="material-symbols-rounded text-[14px] {{ $fileIcon['text'] }}">{{ $fileIcon['icon'] }}</span>
                                    @endif
                                    <span class="truncate" dir="auto">{{ $name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </x-slot:body>
                </x-ui.hover-popover>
            @endif
        </div>
    </div>

    <div class="flex flex-col gap-2.5 py-3">
        <x-ui.hover-popover wire:key="taskboard-card-text" class="!block w-full" :alignment="$pop" width="w-64" surface="default">
            <x-slot:trigger>
                <div class="flex flex-col gap-1">
                    <h3 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] leading-snug line-clamp-2" dir="auto">{{ superClean($task['title']) }}</h3>
                    @if(!empty($task['description']))
                        <p data-col="description" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] line-clamp-2 leading-relaxed" dir="auto">{{ superClean($task['description']) }}</p>
                    @endif
                </div>
            </x-slot:trigger>
            <x-slot:body>
                <div class="{{ $popBody }} space-y-1" dir="auto">
                    <div class="font-bold">{{ superClean($task['title']) }}</div>
                    @if(!empty($task['description']))
                        <div class="text-[var(--md-sys-color-on-surface-variant)]">{{ superClean($task['description']) }}</div>
                    @endif
                </div>
            </x-slot:body>
        </x-ui.hover-popover>

        @if($showChips)
            <div wire:key="taskboard-card-chips" class="flex flex-wrap items-center gap-1.5">
                @if($chip = $presenter->priorityChip($task['priority'] ?? null))
                    <button wire:key="taskboard-card-priority" data-col="priority" type="button"
                            title="{{ $canCyclePriority ? 'تغییر اولویت' : $chip['label'] }}"
                            x-on:click="{{ $canCyclePriority ? '$wire.cyclePriority(' . $taskId . ')' : 'event.preventDefault()' }}"
                            class="{{ $cb }} {{ $chip['class'] }} {{ $canCyclePriority ? 'hover:brightness-110 active:scale-95 transition cursor-pointer' : 'cursor-default' }}">
                        <span class="material-symbols-rounded !text-[12px] {{ $chip['isUrgent'] ? 'font-fill' : '' }}">flag</span>
                        <span class="{{ $chip['isUrgent'] ? 'animate-alert-soft' : '' }}">{{ $chip['label'] }}</span>
                    </button>
                @endif

                @if($stateChip)
                    <span wire:key="taskboard-card-state" title="نتیجهٔ کار: {{ $stateChip['label'] }}" class="{{ $cb }} {{ $stateChip['class'] }}">
                        <span class="material-symbols-rounded !text-[12px]">{{ $stateChip['icon'] }}</span>
                        <span>{{ $stateChip['label'] }}</span>
                    </span>
                @endif

                @if($hasDeadline)
                    <x-ui.hover-popover wire:key="taskboard-card-deadline" data-col="deadline" :alignment="$pop" width="w-52" surface="default">
                        <x-slot:trigger>
                            <div class="{{ $cb }} {{ $kind === 'overdue' ? $tone['over'] : $tone['neu'] }}">
                                <span class="material-symbols-rounded !text-[12px]">schedule</span>
                                <span class="tracking-wide">{{ in_array($kind, ['overdue', 'due'], true) ? $urgency['label'] : $task['deadline_formatted'] }}</span>
                            </div>
                        </x-slot:trigger>
                        <x-slot:body>
                            <div class="{{ $popBody }} whitespace-pre-wrap">{{ $deadlineTitle }}</div>
                        </x-slot:body>
                    </x-ui.hover-popover>
                @endif

                @if($urgencyChip)
                    <div wire:key="taskboard-urgency-{{ $kind === 'project-deadline-exceeded' ? 'project' : $kind }}" data-col="deadline" class="{{ $cb }} {{ $tone[$urgencyChip[1]] }}">
                        <span class="material-symbols-rounded !text-[12px]">{{ $urgencyChip[0] }}</span>
                        <span>{{ $urgency['label'] }}</span>
                    </div>
                @endif

                @if($isPendingApproval)
                    <x-ui.hover-popover wire:key="taskboard-card-pending" :alignment="$pop" width="w-44" surface="default">
                        <x-slot:trigger>
                            <div class="{{ $cb }} {{ $tone['sec'] }}">
                                <span class="material-symbols-rounded !text-[12px]">verified_user</span>
                                <span class="animate-subtle-pulse">منتظر تأیید</span>
                            </div>
                        </x-slot:trigger>
                        <x-slot:body>
                            <div class="{{ $popBody }}">وظیفه انجام‌شده است و منتظر تأیید مدیر پروژه می‌ماند.
                                @if($lastTouchedBy)
                                    <span class="block mt-1 text-[var(--md-sys-color-on-surface-variant)]">ویرایش توسط {{ $lastTouchedBy['user_name'] }} · {{ $lastTouchedBy['ago'] }}</span>
                                @endif
                            </div>
                        </x-slot:body>
                    </x-ui.hover-popover>
                @endif

                @if($assignee)
                    <div wire:key="taskboard-assignee-{{ $assignee[0] }}" data-col="people" title="{{ $assignee[3] }}" class="{{ $cb }} {{ $tone[$assignee[2]] }}">
                        <span class="material-symbols-rounded !text-[12px]">{{ $assignee[1] }}</span>
                        <span class="max-w-[140px] truncate" dir="auto">{{ $assignee[3] }}</span>
                    </div>
                @endif

                @if($responsibleUser)
                    <div wire:key="taskboard-card-responsible" data-col="people" title="مسئول پیگیری: {{ $responsibleUser['name'] }}" class="{{ $cb }} {{ $tone['sec'] }}">
                        <span class="material-symbols-rounded !text-[12px]">support_agent</span>
                        <span class="max-w-[140px] truncate" dir="auto">{{ $responsibleUser['name'] }}</span>
                    </div>
                @endif

                @if($departmentLabel)
                    <x-ui.hover-popover wire:key="taskboard-card-department" data-col="context" :alignment="$pop" width="w-56" surface="default">
                        <x-slot:trigger>
                            <div class="{{ $cb }} {{ $tone['ter'] }}">
                                <span class="material-symbols-rounded !text-[12px]">corporate_fare</span>
                                <span class="max-w-[140px] truncate">{{ $departmentLabel }}</span>
                            </div>
                        </x-slot:trigger>
                        <x-slot:body>
                            <div class="{{ $popBody }} space-y-1.5" dir="auto">
                                <div class="flex items-center gap-1.5 font-bold">
                                    <span class="material-symbols-rounded text-[14px]">corporate_fare</span>
                                    <span>{{ $departmentLabel }}</span>
                                </div>
                                @if($unit)
                                    <div class="flex items-center gap-1.5 text-[var(--md-sys-color-on-surface-variant)]">
                                        <span class="material-symbols-rounded !text-[12px]">account_tree</span>
                                        <span>واحد: {{ $unit }}</span>
                                    </div>
                                @endif
                                @if($section)
                                    <div class="flex items-center gap-1.5 text-[var(--md-sys-color-on-surface-variant)]">
                                        <span class="material-symbols-rounded !text-[12px]">segment</span>
                                        <span>بخش: {{ $section }}</span>
                                    </div>
                                @endif
                            </div>
                        </x-slot:body>
                    </x-ui.hover-popover>
                @endif

                @foreach(($task['labels'] ?? []) as $label)
                    @php $t = $presenter->labelTone($label); @endphp
                    <button wire:key="taskboard-card-label-{{ crc32($label) }}" data-col="labels" type="button" title="{{ $label }}"
                            wire:click="{{ $labelFilterMethod }}({{ \Illuminate\Support\Js::from($label) }})"
                            class="{{ $cb }} hover:brightness-110 active:scale-95 transition"
                            style="background: var(--tool-{{ $t }}-bg); color: var(--tool-{{ $t }}-text);">
                        <span class="material-symbols-rounded !text-[12px]">sell</span>
                        <span class="max-w-[140px] truncate" dir="auto">{{ $label }}</span>
                    </button>
                @endforeach

                @foreach($metaChips as $metaChip)
                    <span wire:key="taskboard-meta-chip-{{ crc32($metaChip['label'] . $metaChip['value']) }}" data-col="context" title="{{ $metaChip['label'] }}: {{ $metaChip['value'] }}" class="{{ $cb }} {{ $tone['neu'] }}">
                        <span class="material-symbols-rounded !text-[12px]">database</span>
                        <span class="max-w-[100px] truncate" dir="auto">{{ $metaChip['label'] }}</span>
                        <span class="max-w-[120px] truncate" dir="auto">{{ $metaChip['value'] }}</span>
                    </span>
                @endforeach

                @if($actionSourceChip)
                    <{{ ($actionSourceChip['url'] ?? null) ? 'a' : 'span' }} wire:key="taskboard-card-action-source{{ ($actionSourceChip['url'] ?? null) ? '-cycle' : '' }}" data-col="context" class="{{ $cb }} {{ $tone['neu'] }}"
                          @if($actionSourceChip['url'] ?? null) href="{{ $actionSourceChip['url'] }}" wire:navigate @endif
                          title="{{ collect([
                              ($actionSourceChip['locked'] ?? false) ? 'مرحلهٔ جاری چرخه؛ حذف و انتقال پروژه قفل است' : null,
                              $actionSourceChip['source'] !== '' ? 'منشأ اقدام: ' . $actionSourceChip['source'] : null,
                              $actionSourceChip['domain'] !== '' ? 'حوزهٔ منشأ: ' . $actionSourceChip['domain'] : null,
                          ])->filter()->implode(' — ') }}">
                        <span class="material-symbols-rounded !text-[12px]">{{ ($actionSourceChip['locked'] ?? false) ? 'lock' : 'travel_explore' }}</span>
                        <span class="max-w-[120px] truncate" dir="auto">{{ $actionSourceChip['label'] }}</span>
                    </{{ ($actionSourceChip['url'] ?? null) ? 'a' : 'span' }}>
                @endif

                @if($ticketId)
                    <a href="{{ route('ths', ['open' => $ticketId]) }}" data-col="context" wire:navigate title="مشاهده تیکت مرتبط" class="{{ $cb }} {{ $tone['pri'] }} hover:brightness-110 transition">
                        <span class="material-symbols-rounded !text-[12px]">support_agent</span>
                        <span>از تیکت</span>
                    </a>
                @endif

                @if($checklistTotal > 0)
                    @php $isComplete = $task['progress_percent'] === 100; @endphp
                    <x-ui.hover-popover wire:key="taskboard-card-checklist" data-col="checklist" :alignment="$pop" width="w-56" surface="tertiary">
                        <x-slot:trigger>
                            <div class="inline-flex items-center px-0.5 rounded-lg {{ $tone[$isComplete ? 'ter' : 'neu'] }}">
                                <x-ui.decor.progress-ring
                                    :percent="$task['progress_percent']"
                                    :size="20" :stroke="2" :label="$checklistDone.'/'.$checklistTotal"
                                    :color="$isComplete ? 'var(--md-sys-color-on-tertiary-container)' : 'var(--md-sys-color-on-surface-variant)'"/>
                            </div>
                        </x-slot:trigger>
                        <x-slot:body>
                            <div class="max-h-48 overflow-y-auto custom-scrollbar divide-y divide-[var(--md-sys-color-outline-variant)]/30">
                                @foreach($checklist as $item)
                                    @php $done = $item['done'] ?? false; @endphp
                                    <div class="flex items-center gap-2 px-3 py-2 text-xs {{ $done ? 'text-[var(--md-sys-color-on-surface-variant)] line-through' : 'text-[var(--md-sys-color-on-surface)]' }}">
                                        <span class="material-symbols-rounded text-[14px] shrink-0 {{ $done ? 'text-[var(--md-sys-color-tertiary)]' : 'text-[var(--md-sys-color-outline)]' }}">{{ $done ? 'check_box' : 'check_box_outline_blank' }}</span>
                                        <span class="truncate" dir="auto">{{ $item['text'] ?? '' }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </x-slot:body>
                    </x-ui.hover-popover>
                @endif
            </div>
        @endif
    </div>

    <div class="flex items-center justify-between gap-1 pt-2.5 border-t {{ $bd }}">
        @if(!empty($collaboratorUsers))
            <x-ui.decor.avatar-stack wire:key="taskboard-card-collaborators" data-col="collaborators" :users="$collaboratorUsers"
                                     title="همکاران: {{ implode('، ', array_column($collaboratorUsers, 'name')) }}"/>
        @else
            <span wire:key="taskboard-card-collaborators-empty"></span>
        @endif

        <div class="task-action-rail flex items-center gap-1">
            @foreach($rail as $a)
                @switch($a['k'] ?? null)
                    @case('assign')
                        @if($a['show'])
                            @include('livewire.dashboard.taskboard.assign-popover', ['kp' => 'taskboard-card', 'assignAlign' => 'bottom-full right-0 origin-bottom-right'])
                        @endif
                        @break

                    @case('palette')
                        @if($a['show'])
                            @include('livewire.dashboard.taskboard.tag-palette', ['kp' => 'taskboard-card', 'paletteAlign' => 'bottom-full mb-2 right-0'])
                        @endif
                        @break

                    @case('fav')
                        @if($a['show'])
                            <button type="button" wire:key="taskboard-card-fav-btn" x-show="!$store.focus.hideTools" x-cloak x-on:click="toggleFavorite({{ $taskId }})"
                                    :class="isFavorite({{ $taskId }}) ? '!opacity-100' : '{{ $hov }}'"
                                    class="{{ $btn }} {{ $btnTone['pri'] }}" title="سنجاق" aria-label="سنجاق">
                                <span class="material-symbols-rounded !text-[14px] !scale-100" :class="isFavorite({{ $taskId }}) ? 'font-fill' : ''">push_pin</span>
                            </button>
                        @endif
                        @break

                    @case('copy')
                        <x-ui.buttons.copy wire:key="taskboard-card-copy-btn" :text="route('tasks', ['open' => $taskId])" message="لینک وظیفه کپی شد" x-show="!$store.focus.hideTools" x-cloak
                                           class="{{ $hov }} !w-6 !h-6 !p-0 !rounded-lg [&_span]:!text-[14px] [&_span]:!scale-100 transition-all duration-200"/>
                        @break

                    @case('reminder')
                        @if($a['show'])
                            <span wire:key="taskboard-card-reminder" @click.stop>
                                <x-dashboard.reminder-trigger :for="(new \App\Models\Task)->forceFill(['id' => $taskId])" variant="inline" tooltip-position="right"/>
                            </span>
                        @endif
                        @break

                    @default
                        <button wire:key="taskboard-{{ $a[0] }}-btn" type="button" {{ $a[1] }}="{{ $a[2] }}"
                        class="{{ ($a[6] ?? false) ? '' : $hov }} {{ $btn }} {{ $btnTone[$a[5]] }}"
                        title="{{ $a[3] }}" aria-label="{{ $a[3] }}">
                        <span class="material-symbols-rounded !text-[14px] !scale-100">{{ $a[4] }}</span>
                        </button>
                @endswitch
            @endforeach
        </div>
    </div>
</div>
