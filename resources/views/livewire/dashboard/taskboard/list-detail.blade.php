@php $d = $detailPresenter->detailData($task, $r, $dmsPresenter); $lh = $d['lh']; $priorityChip = $r['priorityChip']; @endphp
<div id="taskboard-list-panel-{{ $taskId }}" x-data="{ more: false }" x-show="open" class="grid grid-cols-1 gap-x-6 gap-y-4 bg-[var(--md-sys-color-surface-container-low)] px-4 py-5 shadow-[inset_0_0_0_1px_color-mix(in_srgb,var(--md-sys-color-primary)_15%,transparent)] max-sm:px-3 sm:grid-cols-2">
    <div wire:key="taskboard-list-detail-title" class="sm:col-span-full">
        <p class="text-sm font-bold leading-relaxed text-[var(--md-sys-color-on-surface)]" dir="auto">{{ $r['title'] }}</p>
        <div wire:key="taskboard-list-detail-chips" class="mt-2 flex flex-wrap items-center gap-1.5"
             x-show="['status', 'priority'].some(k => $store.colVisibility.isHidden(k, '{{ $detailScope ?? 'taskboard-list' }}'))">
            <span x-show="$store.colVisibility.isHidden('status', '{{ $detailScope ?? 'taskboard-list' }}')" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}">
                <span class="material-symbols-rounded text-[12px]">{{ $rowCfg['tabIcon'] }}</span>
                <span>{{ $rowCfg['title'] }}</span>
            </span>
            @if($priorityChip)
                <span x-show="$store.colVisibility.isHidden('priority', '{{ $detailScope ?? 'taskboard-list' }}')" class="{{ $c['cb'] }} {{ $c['bd'] }} {{ $priorityChip['class'] }}">
                    <span class="material-symbols-rounded text-[12px] {{ $priorityChip['isUrgent'] ? 'font-fill' : '' }}">flag</span>
                    <span>{{ $priorityChip['label'] }}</span>
                </span>
            @endif
        </div>
    </div>
    @if($d['descText'] !== '')
        <div wire:key="taskboard-list-detail-description" class="sm:col-span-full">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">notes</span>توضیحات</div>
            <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--md-sys-color-on-surface)]" :class="more ? '' : 'line-clamp-4'" dir="rtl">{{ $d['descText'] }}</p>
            @if($d['descLong'])
                <button wire:key="taskboard-list-detail-description-more" type="button" x-on:click="more = !more" x-text="more ? 'کمتر' : 'بیشتر'"
                        class="mt-1 text-[10px] font-bold text-[var(--md-sys-color-primary)] hover:brightness-110 transition"></button>
            @endif
        </div>
    @endif
    <div wire:key="taskboard-list-detail-columns" class="sm:col-span-full sm:columns-2 sm:gap-x-6">
    @if($m['checklistTotal'] > 0)
        <div wire:key="taskboard-list-detail-checklist" class="mb-4 break-inside-avoid">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">checklist</span>چک‌لیست</div>
            <x-ui.quota-meter class="mb-1.5" label="انجام‌شده" :used="$m['checklistDone']" :cap="$m['checklistTotal']" :pct="$task['progress_percent']"
                              :tone="$rowCfg['bar']" icon="checklist" aria="پیشرفت چک‌لیست"/>
            <div class="flex flex-col divide-y divide-[var(--md-sys-color-outline-variant)]/30">
                @foreach($d['checklistItems'] as $item)
                    <div wire:key="taskboard-list-detail-check-{{ $loop->index }}" class="flex items-center gap-2 py-1.5 text-xs {{ $item['done'] ? 'text-[var(--md-sys-color-on-surface-variant)] line-through' : 'text-[var(--md-sys-color-on-surface)]' }}">
                        <span class="material-symbols-rounded text-[14px] shrink-0 {{ $item['done'] ? 'text-[var(--md-sys-color-tertiary)]' : 'text-[var(--md-sys-color-outline)]' }}">{{ $item['done'] ? 'check_box' : 'check_box_outline_blank' }}</span>
                        <span class="min-w-0 truncate" dir="auto">{{ $item['text'] }}</span>
                    </div>
                @endforeach
            </div>
            @if($d['checklistMore'] > 0)
                <p wire:key="taskboard-list-detail-check-more" class="pt-1 text-[10px] text-[var(--md-sys-color-on-surface-variant)]/70">+{{ convertToPersian($d['checklistMore']) }} مورد دیگر</p>
            @endif
        </div>
    @endif
    @if($d['hasPeople'])
        <div wire:key="taskboard-list-detail-people">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">group</span>افراد</div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($c['assignee'])
                    <span class="{{ $c['cb'] }} {{ $c['tone'][$c['assignee'][2]] }}">
                        <span class="material-symbols-rounded text-[12px]">{{ $c['assignee'][1] }}</span>
                        <span class="max-w-[160px] truncate" dir="auto">{{ $c['assignee'][3] }}</span>
                    </span>
                @endif
                @if($d['creatorName'])
                    <span class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}" title="ایجادکننده: {{ $d['creatorName'] }}">
                        <span class="material-symbols-rounded text-[12px]">person</span>
                        <span class="max-w-[160px] truncate" dir="auto">ایجاد: {{ $d['creatorName'] }}</span>
                    </span>
                @endif
                @if($m['responsibleUser'])
                    <span class="{{ $c['cb'] }} {{ $c['tone']['sec'] }}" title="مسئول پیگیری: {{ $m['responsibleUser']['name'] }}">
                        <span class="material-symbols-rounded text-[12px]">support_agent</span>
                        <span class="max-w-[160px] truncate" dir="auto">{{ $m['responsibleUser']['name'] }}</span>
                    </span>
                @endif
            </div>
            @if(!empty($m['collaboratorUsers']))
                <div class="mt-1.5 flex items-center gap-2">
                    <x-ui.decor.avatar-stack :users="$m['collaboratorUsers']" title="همکاران: {{ $r['collabNames'] }}"/>
                    <span class="min-w-0 text-xs text-[var(--md-sys-color-on-surface-variant)]" dir="auto">{{ $r['collabNames'] }}</span>
                </div>
            @endif
        </div>
    @endif
    <div wire:key="taskboard-list-detail-times" class="mb-4 break-inside-avoid">
        <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">schedule</span>زمان‌بندی</div>
        <dl class="flex flex-col gap-1 text-xs text-[var(--md-sys-color-on-surface)]">
            @if($d['showDeadlineRow'])
                <div class="flex flex-wrap items-center gap-1.5">
                    <dt class="text-[var(--md-sys-color-on-surface-variant)]">مهلت</dt>
                    @if($m['hasDeadline'])
                        <dd class="font-bold {{ $overdue ? 'text-[var(--md-sys-color-error)]' : '' }}">{{ $task['deadline_formatted'] }}</dd>
                    @endif
                    @if($c['urgencyChip'])
                        <dd class="{{ $c['cb'] }} {{ $c['tone'][$c['urgencyChip'][1]] }}">
                            <span class="material-symbols-rounded text-[12px]">{{ $c['urgencyChip'][0] }}</span>
                            <span>{{ $m['urgency']['label'] }}</span>
                        </dd>
                    @elseif($d['urgencyNote'])
                        <dd class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ $d['urgencyNote'] }}</dd>
                    @endif
                </div>
            @endif
            @foreach($d['dates'] as $dateLabel => $dateValue)
                <div class="flex flex-wrap items-center gap-1.5">
                    <dt class="text-[var(--md-sys-color-on-surface-variant)]">{{ $dateLabel }}</dt>
                    <dd>{{ $dateValue }}</dd>
                </div>
            @endforeach
        </dl>
        @if($m['lastTouchedBy'])
            <p wire:key="taskboard-list-detail-touched" class="mt-1 text-[10px] text-[var(--md-sys-color-on-surface-variant)]/70">ویرایش توسط {{ $m['lastTouchedBy']['user_name'] }} · {{ $m['lastTouchedBy']['ago'] }}</p>
        @endif
    </div>
    @if($d['hasLinks'])
        <div wire:key="taskboard-list-detail-links" class="mb-4 break-inside-avoid">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">hub</span>ارتباط‌ها</div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($m['projectLabel'])
                    @if($m['projectHasLink'])
                        <a wire:key="taskboard-list-detail-project-link" href="{{ route('projects', ['open' => $task['project_id'], 'tab' => 'report']) }}" wire:navigate
                           class="{{ $c['cb'] }} {{ $c['tone']['pri'] }} hover:brightness-110 transition" title="پروژه: {{ $m['projectLabel'] }}">
                            <span class="material-symbols-rounded text-[12px]">workspaces</span>
                            <span class="max-w-[160px] truncate" dir="auto">{{ $m['projectLabel'] }}</span>
                        </a>
                    @else
                        <span wire:key="taskboard-list-detail-project-plain" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}" title="برچسب پروژه (بدون پروژهٔ متصل): {{ $m['projectLabel'] }}">
                            <span class="material-symbols-rounded text-[12px]">workspaces</span>
                            <span class="max-w-[160px] truncate" dir="auto">{{ $m['projectLabel'] }}</span>
                        </span>
                    @endif
                @endif
                @if($ticketId)
                    <a wire:key="taskboard-list-detail-ticket" href="{{ route('ths', ['open' => $ticketId]) }}" wire:navigate title="مشاهده تیکت مرتبط" class="{{ $c['cb'] }} {{ $c['tone']['pri'] }} hover:brightness-110 transition">
                        <span class="material-symbols-rounded text-[12px]">support_agent</span>
                        <span>از تیکت</span>
                    </a>
                @endif
                @if($asc = $d['actionSource'])
                    <{{ $asc['tag'] }} wire:key="taskboard-list-detail-action-source{{ $asc['url'] ? '-cycle' : '' }}" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}"
                          @if($asc['url']) href="{{ $asc['url'] }}" wire:navigate @endif
                          title="{{ $asc['title'] }}">
                        <span class="material-symbols-rounded text-[12px]">{{ $asc['icon'] }}</span>
                        <span class="max-w-[120px] truncate" dir="auto">{{ $asc['label'] }}</span>
                    </{{ $asc['tag'] }}>
                @endif
                @if($m['departmentLabel'])
                    <span wire:key="taskboard-list-detail-department" class="{{ $c['cb'] }} {{ $c['tone']['ter'] }}">
                        <span class="material-symbols-rounded text-[12px]">corporate_fare</span>
                        <span class="max-w-[140px] truncate">{{ $m['departmentLabel'] }}</span>
                    </span>
                @endif
                @if($m['unit'])
                    <span wire:key="taskboard-list-detail-unit" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}">
                        <span class="material-symbols-rounded text-[12px]">account_tree</span>
                        <span class="max-w-[140px] truncate" dir="auto">واحد: {{ $m['unit'] }}</span>
                    </span>
                @endif
                @if($m['section'])
                    <span wire:key="taskboard-list-detail-section" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}">
                        <span class="material-symbols-rounded text-[12px]">segment</span>
                        <span class="max-w-[140px] truncate" dir="auto">بخش: {{ $m['section'] }}</span>
                    </span>
                @endif
            </div>
        </div>
    @endif
    @if($d['hasSpecial'])
        <div wire:key="taskboard-list-detail-special" class="mb-4 break-inside-avoid">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">info</span>وضعیت ویژه</div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($m['stateChip'])
                    <span wire:key="taskboard-list-detail-state" title="نتیجهٔ کار: {{ $m['stateChip']['label'] }}" class="{{ $c['cb'] }} {{ $c['bd'] }} {{ $m['stateChip']['class'] }}">
                        <span class="material-symbols-rounded text-[12px]">{{ $m['stateChip']['icon'] }}</span>
                        <span>{{ $m['stateChip']['label'] }}</span>
                    </span>
                @endif
                @if($m['isPendingApproval'])
                    <span wire:key="taskboard-list-detail-pending-approval" class="{{ $c['cb'] }} {{ $c['tone']['sec'] }}">
                        <span class="material-symbols-rounded text-[12px]">verified_user</span>
                        <span>منتظر تأیید مدیر پروژه</span>
                    </span>
                @endif
                @if($isArchived)
                    <span wire:key="taskboard-list-detail-archived" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}">
                        <span class="material-symbols-rounded text-[12px]">archive</span>
                        <span>آرشیوشده</span>
                    </span>
                @endif
                @if($d['isFrozen'])
                    <span wire:key="taskboard-list-detail-frozen" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}">
                        <span class="material-symbols-rounded text-[12px]">lock</span>
                        <span>شما دسترسی ویرایش ندارید.</span>
                    </span>
                @endif
            </div>
        </div>
    @endif
    </div>
    @if($d['hasTags'])
        <div wire:key="taskboard-list-detail-tags" class="sm:col-span-full">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">sell</span>برچسب‌ها و اطلاعات دلخواه</div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($d['labels'] as $label)
                    <button wire:key="taskboard-list-detail-label-{{ $label['hash'] }}" type="button" title="{{ $label['text'] }}"
                            wire:click="{{ $m['labelFilterMethod'] }}({{ $label['js'] }})"
                            class="{{ $c['cb'] }} {{ $c['bd'] }} hover:brightness-110 active:scale-95 transition"
                            style="background: var(--tool-{{ $label['tone'] }}-bg); color: var(--tool-{{ $label['tone'] }}-text);">
                        <span class="material-symbols-rounded text-[12px]">sell</span>
                        <span class="max-w-[140px] truncate" dir="auto">{{ $label['text'] }}</span>
                    </button>
                @endforeach
                @foreach($d['metaChips'] as $metaChip)
                    <span wire:key="taskboard-list-detail-meta-{{ $metaChip['hash'] }}" title="{{ $metaChip['label'] }}: {{ $metaChip['value'] }}" class="{{ $c['cb'] }} {{ $c['tone']['neu'] }}">
                        <span class="material-symbols-rounded text-[12px]">database</span>
                        <span class="max-w-[100px] truncate" dir="auto">{{ $metaChip['label'] }}</span>
                        <span class="max-w-[120px] truncate" dir="auto">{{ $metaChip['value'] }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif
    @if($d['hasFiles'])
        <div wire:key="taskboard-list-detail-files" class="sm:col-span-full">
            <div class="{{ $lh }}"><span class="material-symbols-rounded text-[12px]">attach_file</span>پیوست‌ها و گفتگو</div>
            <div class="flex flex-wrap items-center gap-1.5">
                @if($d['repliesCount'] > 0)
                    <span wire:key="taskboard-list-detail-replies" class="{{ $c['cb'] }} {{ $c['tone']['ter'] }}">
                        <span class="material-symbols-rounded text-[12px]">forum</span>
                        <span>{{ convertToPersian($d['repliesCount']) }} پاسخ</span>
                    </span>
                @endif
                @foreach($d['attachments'] as $attachment)
                    <a wire:key="taskboard-list-detail-attachment-{{ $attachment['hash'] }}" href="{{ $attachment['url'] }}"
                       @if($attachment['isImage']) data-fancybox="task-{{ $taskId }}-attachments" data-caption="{{ $attachment['caption'] }}" @else target="_blank" @endif
                       class="{{ $c['cb'] }} {{ $c['tone']['neu'] }} hover:brightness-110 transition">
                        <span class="material-symbols-rounded text-[12px] {{ $attachment['icon']['text'] }}">{{ $attachment['icon']['icon'] }}</span>
                        <span class="max-w-[160px] truncate" dir="auto">{{ $attachment['name'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
