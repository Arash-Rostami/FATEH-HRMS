<x-ui.tools-panel wire:key="links-recent-panel" icon="history" tone="tertiary" title="اخیراً باز شده" :open="$openDefault ?? false" x-show="recent.length" x-cloak class="mb-6">
    <x-slot:actions>
        <x-ui.buttons.form variant="tonal" size="sm" icon="delete_sweep" @click="clearRecent()">پاک کردن</x-ui.buttons.form>
    </x-slot:actions>

        <div class="flex overflow-x-auto snap-x snap-mandatory gap-3 pb-2 scrollbar-hide">
            <template x-for="item in recent" :key="item.id">
                <a :href="item.url"
                   :target="item.internal ? '_self' : '_blank'"
                   :rel="item.internal ? '' : 'noopener noreferrer'"
                   @click="recordClick(item)"
                   class="snap-start shrink-0 w-32 group group/rc cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-primary)] rounded-xl">
                    <div class="relative overflow-hidden w-full rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-3 py-3 flex flex-col items-center gap-2 shadow-sm transition-all duration-300 group-hover/rc:-translate-y-0.5">
                        <x-ui.card-bar/>
                        <div class="p-2 rounded-lg bg-[var(--md-sys-color-tertiary-container)]/60 text-[var(--md-sys-color-on-tertiary-container)]">
                            <span class="material-symbols-rounded text-xl leading-none">star</span>
                        </div>
                        <span :title="item.title"
                              class="text-xs font-medium text-[var(--md-sys-color-on-surface)] line-clamp-1 text-center w-full"
                              x-text="item.title"></span>
                    </div>
                </a>
            </template>
        </div>
</x-ui.tools-panel>