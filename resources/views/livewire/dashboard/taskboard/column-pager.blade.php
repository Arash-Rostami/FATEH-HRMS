@if($taskCount > $perPage)
    <div wire:key="{{ $kp }}-column-pager" class="flex items-center justify-between gap-3 pt-3 mt-3 border-t border-[var(--md-sys-color-outline-variant)]/40 w-full px-1">
        <button
            wire:click="prevPage('{{ $column }}')"
            class="{{ $presenter->columnButtonBase() }} {{ $presenter->columnButtonIcon() }} disabled:opacity-30 disabled:pointer-events-none"
            {{ $pager['isFirstPage'] ? 'disabled' : '' }}
        >
            <span class="material-symbols-rounded text-[16px]">chevron_right</span>
        </button>

        <div
            x-data="{ editing: false, val: {{ $page[$column] ?? 1 }} }"
            class="text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)] tracking-widest px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-surface-container-highest)]"
        >
            <button
                x-show="!editing"
                @click="editing = true; val = {{ $page[$column] ?? 1 }}; $nextTick(() => $refs.jump.select())"
                type="button"
                title="رفتن به صفحه"
                class="cursor-pointer transition-colors hover:text-[var(--md-sys-color-primary)] flex items-center gap-1"
            >
                <span>{{ convertToPersian($page[$column] ?? 1) }}</span>
                <span class="opacity-50">/</span>
                <span>{{ convertToPersian($pager['lastPage']) }}</span>
            </button>

            <div x-show="editing" x-cloak class="flex items-center gap-1">
                <input
                    x-ref="jump"
                    type="number"
                    min="1"
                    max="{{ $pager['lastPage'] }}"
                    x-model.number="val"
                    @keydown.enter.prevent="editing = false; $wire.jumpToPage('{{ $column }}', val)"
                    @keydown.escape.prevent="editing = false"
                    @blur="editing = false"
                    class="md3-fill w-8 rounded-lg text-center outline-none border-0 focus:ring-2 focus:ring-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-surface)] [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                />
                <span class="opacity-50">/ {{ convertToPersian($pager['lastPage']) }}</span>
            </div>
        </div>

        <button
            wire:click="nextPage('{{ $column }}')"
            class="{{ $presenter->columnButtonBase() }} {{ $presenter->columnButtonIcon() }} disabled:opacity-30 disabled:pointer-events-none"
            {{ $pager['isLastPage'] ? 'disabled' : '' }}
        >
            <span class="material-symbols-rounded text-[16px]">chevron_left</span>
        </button>
    </div>
@endif
