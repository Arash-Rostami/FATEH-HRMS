@props([
    'placeholder'     => 'جستجو...',
    'searchModel'     => 'search',
    'activeCondition' => 'this.$wire.get("activeFilter") !== "all"',
    'clearAction'     => 'this.$wire.set("activeFilter", "all"); this.$wire.set("search", "");',
    'filterTitle'     => 'فیلترها',
    'open'            => false,
    'filters'         => true,
    'declutterHide'   => true,
    'island'          => null,
])

<div
    x-data="filters(@js($open), '{{ $searchModel }}', function() { return {{ $activeCondition }}; }, function() { {{ $clearAction }}; })"
    dir="rtl"
    class="relative w-full"
>
    <template x-teleport="body">
        <div dir="rtl">
            <div
                x-show="isDocked{{ $declutterHide ? ' && (typeof headerDeclutter === \'undefined\' || !headerDeclutter) && !$store.focus.hideTools' : '' }}"
                @if($declutterHide) data-declutter-hide @endif
                x-transition:enter="animate-pop"
                x-transition:leave="animate-fade-out"
                class="fixed bottom-10 left-6 md:bottom-10 md:left-13 z-50 group flex items-center justify-center"
                x-cloak
            >
                <button
                    @click="isDocked = false"
                    class="h-10 w-10 md:h-12 md:w-12 rounded-xl bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-sm hover:shadow-[0_12px_28px_rgba(0,0,0,0.2)] hover:-translate-y-1 transition-transform duration-300 flex items-center justify-center outline-none focus:ring-4 focus:ring-[var(--md-sys-color-primary)]/30 will-change-transform relative"
                >
                    <span class="material-symbols-rounded text-[22px] md:text-[24px]">manage_search</span>
                    <span x-show="hasActiveFilters" x-cloak
                          class="absolute top-2.5 right-2.5 w-3 h-3 rounded-full bg-[var(--md-sys-color-error)] border-2 border-[var(--md-sys-color-primary)] animate-pulse-ring"></span>
                </button>
                <x-ui.modals.tooltip text="جستجو و فیلتر" position="right"/>
            </div>

            <div
                x-show="!isDocked"
                x-layer="!isDocked"
                x-layer-close="isDocked = true"
                x-transition:enter="animate-slide-scale"
                x-transition:leave="animate-fade-out"
                :class="compact ? 'py-1.5' : 'py-3'"
                class="fixed inset-x-0 top-0 z-[60] bg-[var(--md-sys-color-surface)] rounded-b-2xl border-b border-[var(--md-sys-color-outline-variant)]/30 px-4 flex flex-col gap-3 shadow-xl will-change-transform max-h-screen overflow-y-auto"
                style="padding-top: max(1rem, env(safe-area-inset-top))"
                x-cloak
            >
                <div class="flex items-center gap-2 w-full max-w-7xl mx-auto">
                    <x-ui.buttons.form variant="tonal" size="icon" icon="close_fullscreen" title="بستن" aria-label="بستن" @click="isDocked = true"/>

                    @if($filters)
                    <button
                        @click="showFilters = !showFilters"
                        class="h-10 px-4 sm:px-6 shrink-0 rounded-xl transition-colors duration-200 relative flex items-center justify-center gap-2 font-medium text-sm outline-none focus:ring-2 focus:ring-[var(--md-sys-color-primary)]/50"
                        :class="showFilters || hasActiveFilters
                            ? 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]'
                            : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-low)] hover:text-[var(--md-sys-color-on-surface)] bg-[var(--md-sys-color-surface-container-highest)]'"
                    >
                        <span class="material-symbols-rounded text-[20px]">manage_search</span>
                        <span
                            class="hidden sm:inline overflow-hidden transition-[max-width,opacity] duration-200 whitespace-nowrap"
                            :style="compact ? 'max-width:0;opacity:0' : 'max-width:100px;opacity:1'">جستجو و فیلتر</span>
                        <span x-show="hasActiveFilters" x-cloak
                              class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-[var(--md-sys-color-error)] border-2 border-[var(--md-sys-color-surface)]"></span>
                    </button>
                    @endif

                    <div class="relative flex-1 group">
                        <span
                            class="material-symbols-rounded absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none z-10 text-[var(--md-sys-color-on-surface-variant)] group-focus-within:text-[var(--md-sys-color-primary)] transition-colors text-[20px]">search</span>
                        <input
                            dir="rtl"
                            type="text"
                            wire:model.live.debounce.500ms="{{ $searchModel }}"
                            @if($island) wire:island="{{ $island }}" @endif
                            placeholder="{{ $placeholder }}"
                            class="md3-input md3-noring w-full h-10 leading-[40px] py-0 pl-12 pr-10 shadow-sm text-base outline-none transition-all text-[var(--md-sys-color-on-surface)] placeholder:text-[var(--md-sys-color-on-surface-variant)]"
                        >
                        <button
                            x-show="hasSearchQuery"
                            @click="clearSearchOnly"
                            x-transition:enter="animate-pop"
                            x-transition:leave="animate-fade-out"
                            x-cloak
                            class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-variant)] transition-all flex items-center justify-center p-1.5 rounded-lg outline-none"
                        >
                            <span class="material-symbols-rounded text-[18px]">close</span>
                        </button>
                    </div>
                </div>

                @if($filters)
                <div
                    x-show="showFilters"
                    x-transition:enter="animate-slide-down"
                    x-transition:leave="animate-slide-down-out"
                    class="overflow-hidden w-full max-w-7xl mx-auto"
                    x-cloak
                >
                    <div class="pt-1 pb-2 flex flex-col gap-3 w-full">
                        <div class="flex items-center gap-4 px-1 w-full">
                            <button
                                x-show="hasActiveFilters"
                                @click="clearFilters"
                                x-transition:enter="animate-fade"
                                x-transition:leave="animate-fade-out"
                                x-cloak
                                class="text-xs font-medium text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error)]/10 px-2.5 py-1 rounded-lg flex items-center gap-1.5 transition-colors shrink-0 outline-none bg-[var(--md-sys-color-surface-container-highest)]"
                            >
                                <span class="material-symbols-rounded text-[14px]">close</span>
                                حذف فیلترها
                            </button>
                            <span
                                class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $filterTitle }}</span>
                        </div>
                        <div class="w-full flex flex-col gap-3 max-h-[40vh] overflow-y-auto pl-1">
                            {{ $slot }}
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </template>
</div>
