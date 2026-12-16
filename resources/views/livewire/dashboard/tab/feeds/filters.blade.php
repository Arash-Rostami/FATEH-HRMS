@php($categoryLabels = $presenter->categoryLabels())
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
        <div class="flex flex-wrap items-center gap-2 justify-start w-full scale-[0.8] md:scale-[1]">
            <button
                wire:click="filterByCategory(null)"
                class="flex shrink-0 items-center gap-2 h-8 px-4 rounded-lg text-sm font-medium transition-all duration-200"
                :class="$wire.selectedCategory === null ? 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] shadow-sm' : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-low)] bg-[var(--md-sys-color-surface-container-highest)]'"
            >همه
            </button>
            @foreach($this->categories as $category)
                <button
                    wire:click="filterByCategory('{{ $category }}')"
                    class="flex shrink-0 items-center gap-2 h-8 px-4 rounded-lg text-sm font-medium transition-all duration-200"
                    :class="$wire.selectedCategory === '{{ $category }}' ? 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] shadow-sm' : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-low)] bg-[var(--md-sys-color-surface-container-highest)]'"
                >{{ $categoryLabels[$category] ?? $category }}</button>
            @endforeach
        </div>
    </div>
</x-ui.forms.filters>
