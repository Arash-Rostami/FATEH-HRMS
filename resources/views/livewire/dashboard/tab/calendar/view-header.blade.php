<div class="flex items-center justify-between w-full mb-4 md:mb-5"
     :class="$wire.view === 'month' ? 'p-0' : 'p-4'"
>
    <div class="flex items-center min-w-0 slide-up">
    <div
        class="relative min-w-0"
        x-data="{ pickerOpen: false }"
        @click.outside="pickerOpen = false"
        @keydown.escape.window="pickerOpen = false"
    >
        <button
            type="button"
            @click="pickerOpen = !pickerOpen"
            class="flex items-center gap-1 md:gap-1.5 h-10 md:h-12 max-w-full px-3 md:px-5 rounded-xl shadow-sm text-base sm:text-lg md:text-xl font-black text-[var(--md-sys-color-on-surface)] tracking-tight hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_8%,transparent)] transition-colors bg-[var(--md-sys-color-surface-container-highest)]"
        >
            <span class="truncate">{{ convertToPersian($this->rangeLabel) }}</span>
            <span class="material-symbols-rounded text-[20px] md:text-[24px] text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-200" :class="pickerOpen ? 'rotate-180' : ''">expand_more</span>
        </button>

        <div
            x-show="pickerOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="absolute top-full right-0 mt-2 w-[280px] bg-[var(--md-sys-color-surface-container)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] rounded-2xl shadow-lg z-50"
        >
            @include('livewire.dashboard.tab.calendar.mini-month')
        </div>
    </div>

    </div>

    <div class="flex items-center gap-2 md:gap-3 shrink-0 slide-up" style="animation-delay: 0.05s">
        <div class="flex items-center h-10 md:h-12 bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-high)_70%,transparent)] rounded-xl shadow-sm p-1">
            <button
                type="button"
                @click="$wire.view !== 'day' && $dispatch('calendar-nav'); $wire.prevPeriod()"
                title="روز قبل"
                aria-label="روز قبل"
                class="flex items-center justify-center w-8 h-8 md:w-10 md:h-10 text-[var(--md-sys-color-on-surface-variant)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] hover:text-[var(--md-sys-color-primary)] rounded-lg transition-all duration-200 active:scale-95"
            >
                <span class="material-symbols-rounded text-[20px] md:text-[24px]">chevron_right</span>
            </button>

            <button
                type="button"
                wire:click="goToToday" @click="$wire.view !== 'day' && $dispatch('calendar-nav')"
                class="flex items-center justify-center h-8 md:h-10 px-3 md:px-4 mx-0.5 text-xs md:text-sm font-bold text-[var(--md-sys-color-primary)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] rounded-lg transition-all duration-200 active:scale-95"
            >
                امروز
            </button>

            <button
                type="button"
                @click="$wire.view !== 'day' && $dispatch('calendar-nav'); $wire.nextPeriod()"
                title="روز بعد"
                aria-label="روز بعد"
                class="flex items-center justify-center w-8 h-8 md:w-10 md:h-10 text-[var(--md-sys-color-on-surface-variant)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] hover:text-[var(--md-sys-color-primary)] rounded-lg transition-all duration-200 active:scale-95"
            >
                <span class="material-symbols-rounded text-[20px] md:text-[24px]">chevron_left</span>
            </button>
        </div>

        <x-ui.modals.maximize-button size="responsive" class="max-md:!hidden"/>
    </div>
</div>
