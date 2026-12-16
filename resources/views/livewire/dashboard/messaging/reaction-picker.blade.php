<template x-teleport="body">
    <div x-show="String($store.activityReactionPicker.entryId ?? '').startsWith('{{ $pickerPrefix ?? 'ch' }}')" x-cloak
         x-transition:enter="animate-pop motion-reduce:!animate-none"
         @click.outside="$store.activityReactionPicker.close()"
         @keydown.escape.window="if (String($store.activityReactionPicker.entryId ?? '').startsWith('{{ $pickerPrefix ?? 'ch' }}')) { $event.preventDefault(); $store.activityReactionPicker.close() }"
         :style="{ top: $store.activityReactionPicker.top + 'px', right: $store.activityReactionPicker.right + 'px' }"
         class="reaction-picker fixed z-30 max-h-[50vh] overflow-y-auto p-2 rounded-2xl bg-[var(--md-sys-color-surface-container-high)] border border-[var(--md-sys-color-outline-variant)]/50 shadow-[0_12px_32px_color-mix(in_srgb,var(--md-sys-color-scrim)_22%,transparent)]">
        <div class="grid grid-cols-6 gap-1 md:grid-cols-7 md:gap-0.5 max-w-[260px]">
            <template x-for="emoji in $store.activityReactionPicker.reactions" :key="emoji">
                <button type="button"
                        @click="const pk = String($store.activityReactionPicker.entryId).slice(0, 2); const rid = Number(String($store.activityReactionPicker.entryId).slice(2)); $store.activityReactionPicker.close(); {{ $pickerAction ?? 'react(rid, emoji)' }}"
                        class="flex items-center justify-center w-9 h-9 text-xl md:w-8 md:h-8 md:text-base rounded-lg hover:bg-[var(--md-sys-color-primary-container)]/40 hover:scale-110 active:scale-90 transition">
                    <span x-text="emoji"></span>
                </button>
            </template>
        </div>
    </div>
</template>
