<div wire:key="{{ $kp }}-tag-palette" x-data="{ tagOpen: false }" class="relative" x-on:click.away="tagOpen = false" x-on:keydown.escape.window="tagOpen = false">
    <button type="button" x-on:click.stop="tagOpen = !tagOpen" x-show="!$store.focus.hideTools" x-cloak :aria-expanded="tagOpen" data-tagpal
            :class="$store.tagged.isTagged(@js($taskId), @js('task')) ? '!opacity-100' : '{{ $hov }}'"
            class="{{ $btn }} {{ $btnTone['neu'] }}" title="رنگ‌آمیزی وظیفه" aria-label="رنگ‌آمیزی وظیفه">
        <span class="material-symbols-rounded !text-[14px] !scale-100"
              :style="$store.tagged.isTagged(@js($taskId), @js('task')) ? { color: $store.tagged.solid($store.tagged.getTag(@js($taskId), @js('task'))) } : null">palette</span>
    </button>
    <div x-show="tagOpen && !$store.focus.hideTools" x-cloak x-transition style="display: none;"
         class="absolute {{ $paletteAlign }} z-50 flex items-center gap-1 p-1 rounded-lg bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] shadow-lg">
        <template x-for="(col, i) in $store.tagged.palette" :key="i">
            <button type="button"
                    x-on:click.stop="$store.tagged.setTag(@js($taskId), i, @js('task')); tagOpen = false"
                    :aria-label="'رنگ ' + (i + 1)"
                    class="w-5 h-5 rounded-lg border-2 transition-transform hover:scale-110"
                    :class="$store.tagged.getTag(@js($taskId), @js('task')) === i ? 'border-[var(--md-sys-color-on-surface)]' : 'border-transparent'"
                    :style="{ 'background-color': col }"></button>
        </template>
        <button type="button" x-on:click.stop="$store.tagged.clearTag(@js($taskId), @js('task')); tagOpen = false"
                aria-label="برداشتن رنگ" title="برداشتن رنگ"
                class="w-5 h-5 rounded-lg flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-error)]">
            <span class="material-symbols-rounded text-[14px]">close</span>
        </button>
    </div>
</div>
