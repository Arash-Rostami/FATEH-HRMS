@php $picker = $pickerTaskId === $taskId ? $this->userPickerResults : null; @endphp
<div wire:key="{{ $kp }}-assign-dropdown" class="contents">
    <x-ui.modals.popover :alignment="$assignAlign">
        <x-slot:trigger>
            <button type="button" wire:click="resetUserPicker({{ $taskId }})" class="{{ $hov }} {{ $btn }} {{ $btnTone['pri'] }}" title="محول کردن" aria-label="محول کردن">
                <span class="material-symbols-rounded !text-[14px] !scale-100">person_add</span>
            </button>
        </x-slot:trigger>
        <x-slot:content>
            <div class="p-2 border-b border-[var(--md-sys-color-outline-variant)]/40 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">انتخاب مسئول انجام</div>
            <div class="relative flex items-center px-1.5 pt-1.5 pb-1 border-b border-[var(--md-sys-color-outline-variant)]/40" @click.stop>
                <span class="material-symbols-rounded absolute top-1/2 -translate-y-1/2 right-3 text-[13px] text-[var(--md-sys-color-outline)] pointer-events-none">search</span>
                <input type="text" wire:model.live.400ms="userSearch" placeholder="جست‌وجوی نام…"
                       class="md3-fill w-full h-7 pr-7 pl-2 rounded-lg text-[10px] text-[var(--md-sys-color-on-surface)] placeholder-[var(--md-sys-color-on-surface-variant)] border-0 outline-none focus:ring-2 focus:ring-[var(--md-sys-color-primary)]"/>
            </div>
            <ul class="max-h-40 overflow-y-auto custom-scrollbar">
                <li>
                    <button wire:click="assignTask({{ $taskId }}, null)"
                            class="w-full text-right px-3 py-2 text-xs hover:bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface)] transition-colors">بدون مسئول (خودم)</button>
                </li>
                @if($pickerTaskId === $taskId)
                    <div wire:key="{{ $kp }}-up-list" class="contents">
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
                    </div>
                @else
                    <li wire:key="{{ $kp }}-up-wait" class="px-3 py-2">
                        <x-ui.loaders.skeleton.bar height="h-24"/>
                    </li>
                @endif
            </ul>
            @if($pickerTaskId === $taskId && $picker['hasMore'])
                <x-ui.buttons.load-more wire:key="{{ $kp }}-up-load-more" action="loadMoreUsers" @click.stop="" compact/>
            @endif
        </x-slot:content>
    </x-ui.modals.popover>
</div>
