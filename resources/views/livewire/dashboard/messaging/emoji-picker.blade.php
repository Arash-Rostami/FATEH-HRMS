<div x-show="emojiOpen" x-on:click.outside="emojiOpen = false"
     class="absolute bottom-full end-4 mb-2 p-3 rounded-xl z-40 w-[26.875rem] max-w-[calc(100%-1rem)] bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]"
     role="dialog" aria-label="ایموجی">
    <div class="grid grid-cols-12 gap-0.5 mb-2.5 pb-2 border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_20%,transparent)]">
        <template x-for="(cat, idx) in emojis" :key="idx">
            <button x-on:click="activeCat=idx" x-text="cat.cat"
                    class="aspect-square w-full min-w-0 rounded-lg flex items-center justify-center text-[clamp(0.8rem,4vw,1rem)] transition-all duration-150"
                    :class="activeCat===idx ? 'bg-[var(--md-sys-color-primary-container)] scale-110' : 'opacity-50 hover:opacity-80'"></button>
        </template>
    </div>
    <div class="grid grid-cols-12 gap-0.5">
        <template x-for="(e, i) in emojis[activeCat].items" :key="i">
            <button x-on:click="insertEmoji(e)" x-text="e"
                    class="aspect-square w-full min-w-0 rounded-lg flex items-center justify-center text-[clamp(0.9rem,4.5vw,1.125rem)] hover:bg-[var(--md-sys-color-surface-variant)] transition-colors"></button>
        </template>
    </div>
</div>
