<x-ui.forms.filters
    placeholder="جستجو بر اساس عنوان، کد یا نسخه..."
    searchModel="search"
    filterTitle="فیلترها"
    :declutterHide="true"
    activeCondition='this.$wire.get("activeFilter").length > 0'
    clearAction='this.$wire.set("activeFilter", []); this.$wire.set("search", "");'
>
    <div class="flex flex-col gap-4 pt-2 border-t border-[var(--md-sys-color-outline-variant)]/30">
        @foreach($this->filterGroups as $key => $values)
            <div class="flex flex-col gap-2">
                <span class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">
                    {{ $this->filterGroupLabel($key) }}
                </span>
                <div class="flex flex-wrap gap-2">
                    @foreach($values as $value)
                        <button
                            wire:key="dms-filter-chip-{{ $key }}-{{ $loop->index }}"
                            wire:click="toggleFilter(@js($key . '|' . $value))"
                            class="whitespace-nowrap px-2.5 py-1 rounded-lg text-[11px] font-medium transition-colors"
                            :class="$wire.activeFilter.includes(@js($key . '|' . $value))
                                ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                                : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)] bg-[var(--md-sys-color-surface-container-highest)]'"
                        >{{ $value }}</button>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</x-ui.forms.filters>
