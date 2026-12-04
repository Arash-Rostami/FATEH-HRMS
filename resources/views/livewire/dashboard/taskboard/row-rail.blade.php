@foreach($c['rail'] as $a)
    @switch($a['k'] ?? null)
        @case('assign')
            @if($a['show'])
                @php $picker = $this->userPickerResults; @endphp
                <div wire:key="{{ $kp }}-assign-dropdown" class="contents">
                    <x-ui.modals.popover alignment="top-0 left-0 origin-top-left">
                        <x-slot:trigger>
                            <button type="button" wire:click="resetUserPicker" class="{{ $hov }} {{ $c['btn'] }} {{ $c['btnTone']['pri'] }}" title="محول کردن" aria-label="محول کردن">
                                <span class="material-symbols-rounded text-[16px]">person_add</span>
                            </button>
                        </x-slot:trigger>
                        <x-slot:content>
                            <div class="p-2 border-b border-[var(--md-sys-color-outline-variant)]/40 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">انتخاب مسئول انجام</div>
                            <div class="relative flex items-center px-1.5 pt-1.5 pb-1 border-b border-[var(--md-sys-color-outline-variant)]/40" @click.stop>
                                <span class="material-symbols-rounded absolute top-1/2 -translate-y-1/2 right-3 text-[13px] text-[var(--md-sys-color-outline)] pointer-events-none">search</span>
                                <input type="text" wire:model.live.400ms="userSearch" placeholder="جست‌وجوی نام…"
                                       class="w-full h-7 pr-7 pl-2 rounded-md bg-[var(--md-sys-color-surface-variant)] text-[10px] text-[var(--md-sys-color-on-surface)] placeholder-[var(--md-sys-color-outline)] border border-[var(--md-sys-color-outline-variant)]/50 outline-none focus:border-[var(--md-sys-color-primary)] transition-colors"/>
                            </div>
                            <ul class="max-h-40 overflow-y-auto custom-scrollbar">
                                <li>
                                    <button wire:click="assignTask({{ $taskId }}, null)"
                                            class="w-full text-right px-3 py-2 text-xs hover:bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface)] transition-colors">بدون مسئول (خودم)</button>
                                </li>
                                @forelse($picker['candidates'] as $staff)
                                    <li wire:key="{{ $kp }}-up-{{ $staff['id'] }}">
                                        <button wire:click="assignTask({{ $taskId }}, {{ $staff['id'] }})"
                                                class="w-full text-right px-3 py-2 text-xs hover:bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface)] transition-colors {{ $task['assigned_to'] === $staff['id'] ? 'bg-[var(--md-sys-color-primary-container)]/50 text-[var(--md-sys-color-primary)] font-bold' : '' }}">{{ $staff['full_name'] }}</button>
                                    </li>
                                @empty
                                    <li wire:key="{{ $kp }}-up-empty">
                                        <p class="px-3 py-3 text-center text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">کاربری با این نام پیدا نشد.</p>
                                    </li>
                                @endforelse
                            </ul>
                            @if($picker['hasMore'])
                                <x-ui.buttons.load-more wire:key="{{ $kp }}-up-load-more" action="loadMoreUsers" text="بیشتر" icon="expand_more" @click.stop
                                    class="w-full py-1 text-[10px] font-semibold text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)]"/>
                            @endif
                        </x-slot:content>
                    </x-ui.modals.popover>
                </div>
            @endif
            @break

        @case('fav')
            @if($a['show'])
                <button type="button" wire:key="{{ $kp }}-fav-btn" x-on:click="toggleFavorite({{ $taskId }})"
                        :class="isFavorite({{ $taskId }}) ? '!opacity-100' : '{{ $hov }}'"
                        class="{{ $c['btn'] }} {{ $c['btnTone']['pri'] }}" title="سنجاق" aria-label="سنجاق">
                    <span class="material-symbols-rounded text-[16px]" :class="isFavorite({{ $taskId }}) ? 'font-fill' : ''">push_pin</span>
                </button>
            @endif
            @break

        @case('copy')
            <x-ui.buttons.copy wire:key="{{ $kp }}-copy-btn" :text="route('tasks', ['open' => $taskId])" message="پیوند وظیفه کپی شد"
                               class="{{ $hov }} !w-6 !h-6 !p-0 !rounded-xl transition-all duration-200"/>
            @break

        @case('palette')
            @if(! ($m['isPending'] || ($task['is_archived'] ?? false)))
                <div wire:key="{{ $kp }}-tag-palette" x-data="{ tagOpen: false }" class="relative" x-on:click.away="tagOpen = false" x-on:keydown.escape.window="tagOpen = false">
                    <button type="button" x-on:click.stop="tagOpen = !tagOpen" :aria-expanded="tagOpen" data-tagpal
                            :class="$store.tagged.isTagged(@js($taskId), @js('task')) ? '!opacity-100' : '{{ $hov }}'"
                            class="{{ $c['btn'] }} {{ $c['btnTone']['neu'] }}" title="رنگ‌آمیزی وظیفه" aria-label="رنگ‌آمیزی وظیفه">
                        <span class="material-symbols-rounded text-[16px]"
                              :style="$store.tagged.isTagged(@js($taskId), @js('task')) ? { color: $store.tagged.solid($store.tagged.getTag(@js($taskId), @js('task'))) } : null">palette</span>
                    </button>
                    <div x-show="tagOpen" x-cloak x-transition style="display: none;"
                         class="absolute top-full mt-1 left-0 z-50 flex items-center gap-1 p-1 rounded-lg bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] shadow-lg">
                        <template x-for="(col, i) in $store.tagged.palette" :key="i">
                            <button type="button"
                                    x-on:click.stop="$store.tagged.setTag(@js($taskId), i, @js('task')); tagOpen = false"
                                    :aria-label="'رنگ ' + (i + 1)"
                                    class="w-5 h-5 rounded-full border-2 transition-transform hover:scale-110"
                                    :class="$store.tagged.getTag(@js($taskId), @js('task')) === i ? 'border-[var(--md-sys-color-on-surface)]' : 'border-transparent'"
                                    :style="{ 'background-color': col }"></button>
                        </template>
                        <button type="button" x-on:click.stop="$store.tagged.clearTag(@js($taskId), @js('task')); tagOpen = false"
                                aria-label="برداشتن رنگ" title="برداشتن رنگ"
                                class="w-5 h-5 rounded-full flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-error)]">
                            <span class="material-symbols-rounded text-[14px]">close</span>
                        </button>
                    </div>
                </div>
            @endif
            @break

        @case('reminder')
            @break

        @default
            <button wire:key="{{ $kp }}-{{ $a[0] }}-btn" type="button" {{ $a[1] }}="{{ $a[2] }}"
                    class="{{ ($a[6] ?? false) ? '' : $hov }} {{ $c['btn'] }} {{ $c['btnTone'][$a[5]] }}"
                    title="{{ $a[3] }}" aria-label="{{ $a[3] }}">
                <span class="material-symbols-rounded text-[16px]">{{ $a[4] }}</span>
            </button>
    @endswitch
@endforeach
