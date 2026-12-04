<div wire:key="taskboard-tools-today" class="contents">
    <x-ui.modals.popover alignment="top-0 left-0 origin-top-left" width="w-72 max-w-[calc(100vw-1rem)]">
        <x-slot:trigger>
            <button type="button" @click="if (!open) $wire.loadToday()" title="امروز چه کنم؟" aria-label="امروز چه کنم؟"
                    class="inline-flex items-center justify-center p-1 rounded-lg transition-colors normal-case text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)]">
                <span class="material-symbols-rounded text-[18px] leading-none">today</span>
            </button>
        </x-slot:trigger>
        <x-slot:content>
            @if($todayTasks === null)
                <div wire:key="taskboard-today-loading" class="flex flex-col gap-3 px-4 py-3">
                    <x-ui.loaders.skeleton.bar/>
                    <x-ui.loaders.skeleton.bar/>
                    <x-ui.loaders.skeleton.bar/>
                </div>
            @elseif($todayTasks === [] && $approvalTasks === [])
                <div wire:key="taskboard-today-empty" class="h-40">
                    <x-ui.empty icon="task_alt" title="وظیفهٔ بازی ندارید" fill/>
                </div>
            @else
                <div wire:key="taskboard-today-list" class="contents">
                    @foreach([['key' => 'today', 'title' => null, 'tone' => '', 'rows' => $todayTasks], ['key' => 'approval', 'title' => 'منتظر تأیید شما', 'tone' => 'bg-[var(--md-sys-color-primary-container)]/30', 'rows' => $approvalTasks]] as $section)
                        @continue($section['rows'] === [])
                        <div wire:key="taskboard-today-section-{{ $section['key'] }}" class="{{ $section['tone'] }}">
                        @if($section['title'])
                            <p wire:key="taskboard-today-approval-title" class="px-4 pt-3 pb-1 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)] {{ $todayTasks === [] ? '' : 'border-t border-[var(--md-sys-color-outline-variant)]/20' }}">{{ $section['title'] }}</p>
                        @endif
                        @foreach($section['rows'] as $row)
                            <button type="button" wire:key="taskboard-today-{{ $section['key'] }}-{{ $row['id'] }}" wire:click="openTask({{ $row['id'] }})"
                                    class="flex w-full flex-col gap-1.5 px-4 py-3 text-right transition-colors hover:bg-[var(--md-sys-color-primary)]/10 {{ $loop->last ? '' : 'border-b border-[var(--md-sys-color-outline-variant)]/20' }}">
                                <span class="truncate text-sm text-[var(--md-sys-color-on-surface)]">{{ $row['title'] }}</span>
                                <span class="flex flex-wrap items-center gap-1.5">
                                    <span class="{{ $row['chip'] }}">{{ $row['why'] }}</span>
                                    @if($row['priority'])
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg text-[10px] font-bold {{ $row['priority']['class'] }}">{{ $row['priority']['label'] }}</span>
                                    @endif
                                    @if($row['project'])
                                        <span class="truncate text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ $row['project'] }}</span>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                        </div>
                    @endforeach
                </div>
            @endif
        </x-slot:content>
    </x-ui.modals.popover>
</div>
