<x-ui.forms.filters
    searchModel="search"
    activeCondition="this.$wire.get('selectedCategory') !== null"
    clearAction="this.$wire.resetFilters()"
    filterTitle=" "
    placeholder="جست‌وجو در خبرها…"
    :open="false"
>
    <div class="flex flex-col gap-2">
        <span class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)] px-1">دسته‌بندی‌ها</span>
        <div class="w-full justify-start scale-[0.8] md:scale-[1]">
            <x-ui.buttons.tab-selector :bare="true" :tabs="$presenter->categoryChips($this->categories)" button-base-class="flex shrink-0 items-center gap-2 h-8 px-4 rounded-lg text-sm font-medium transition-colors" button-active-class="bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]" button-inactive-class="bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-low)]"/>
        </div>
    </div>
</x-ui.forms.filters>
