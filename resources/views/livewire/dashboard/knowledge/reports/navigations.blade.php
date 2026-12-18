@php
    $depts = $this->departments;
@endphp

<x-ui.forms.filters
    searchModel="search"
    activeCondition="this.$wire.get('activeFilter') !== 'all'"
    clearAction="this.$wire.set('activeFilter', 'all'); this.$wire.set('search', '');"
    filterTitle="دپارتمان"
    placeholder="جست‌وجوی گزارش…"
    open="{{ false }}"
>
    @if($depts->isNotEmpty())
        <div role="group" aria-label="فیلتر دپارتمان" class="flex flex-wrap items-center gap-2 w-full justify-start">
            <button type="button" :aria-pressed="$wire.get('activeFilter') === 'all'" @click="$wire.set('activeFilter', 'all')"
                    class="flex shrink-0 items-center gap-2 h-9 px-5 rounded-xl text-[13px] font-semibold transition-colors duration-[var(--theme-transition-duration)] ease-[var(--theme-transition-easing)] whitespace-nowrap"
                    :class="$wire.get('activeFilter') === 'all'
                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                        : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)]'">
                همه
            </button>
            @foreach($depts as $d)
                <button type="button" :aria-pressed="$wire.get('activeFilter') === @js($d->code)"
                    @click="$wire.set('activeFilter', $wire.get('activeFilter') === @js($d->code) ? 'all' : @js($d->code))"
                    class="flex shrink-0 items-center gap-2 h-9 px-5 rounded-xl text-[13px] font-semibold transition-colors duration-[var(--theme-transition-duration)] ease-[var(--theme-transition-easing)] whitespace-nowrap"
                    :class="$wire.get('activeFilter') === @js($d->code)
                            ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                            : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)]'">
                    {{ $d->displayLabel() }}
                </button>
            @endforeach
        </div>
    @endif
</x-ui.forms.filters>
