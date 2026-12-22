<x-ui.forms.filters
    searchModel="search"
    activeCondition="this.$wire.get('selectedCategory') !== null || this.$wire.get('selectedDepartment') !== null"
    clearAction="this.$wire.$island('faqs').resetFilters()"
    filterTitle=" "
    placeholder="جست‌وجو در پرسش‌ها و پاسخ‌ها…"
    open="{{ false }}"
    island="faqs"
>
    <div class="flex flex-col gap-6 w-full pt-1">
        <div class="flex flex-col gap-3">
            <span class="text-[11px] font-bold tracking-widest text-[var(--md-sys-color-primary)] px-1 uppercase">دسته‌بندی‌ها</span>
            <div class="w-full transform origin-right scale-[0.85] md:scale-100">
                <x-ui.buttons.tab-selector wire:key="faq-category-chips" :bare="true" :tabs="$this->presenter->categoryChips($this->categories)" button-base-class="flex shrink-0 items-center gap-2 h-9 px-5 rounded-xl text-[13px] font-semibold transition-all duration-[var(--theme-transition-duration)] ease-[var(--theme-transition-easing)] hover:-translate-y-[1px]" button-active-class="bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] text-[var(--md-sys-color-primary)] shadow-[0_4px_12px_color-mix(in_srgb,var(--md-sys-color-primary)_20%,transparent)] dark:shadow-[0_4px_12px_rgba(0,0,0,0.6)]" button-inactive-class="text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)] hover:shadow-[0_4px_12px_color-mix(in_srgb,var(--md-sys-color-primary)_5%,transparent)] bg-[var(--md-sys-color-surface-container-highest)] dark:bg-[var(--md-sys-color-surface-container-highest)]"/>
            </div>
        </div>

        <div class="flex flex-col gap-3">
            <span class="text-[11px] font-bold tracking-widest text-[var(--md-sys-color-primary)] px-1 uppercase">واحدها</span>
            <div class="w-full transform origin-right scale-[0.85] md:scale-100">
                <x-ui.buttons.tab-selector wire:key="faq-department-chips" :bare="true" :tabs="$this->presenter->departmentChips($this->departments, $this->departmentTooltips)" button-base-class="flex shrink-0 items-center gap-2 h-9 px-5 rounded-xl text-[13px] font-semibold transition-all duration-[var(--theme-transition-duration)] ease-[var(--theme-transition-easing)] hover:-translate-y-[1px]" button-active-class="bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] text-[var(--md-sys-color-primary)] shadow-[0_4px_12px_color-mix(in_srgb,var(--md-sys-color-primary)_20%,transparent)] dark:shadow-[0_4px_12px_rgba(0,0,0,0.6)]" button-inactive-class="text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)] hover:shadow-[0_4px_12px_color-mix(in_srgb,var(--md-sys-color-primary)_5%,transparent)] bg-[var(--md-sys-color-surface-container-highest)] dark:bg-[var(--md-sys-color-surface-container-highest)]"/>
            </div>
        </div>
    </div>
</x-ui.forms.filters>
