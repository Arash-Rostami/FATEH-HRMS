<div class="flex items-center justify-between mb-3">
    <label
        class="text-[11px] uppercase tracking-widest font-bold text-[var(--md-sys-color-primary)] flex items-center gap-2">
        <span class="material-symbols-rounded text-[16px] font-fill">calendar_month</span>
        تاریخ رزرو
    </label>

    <div class="flex items-center gap-2">
        @php($isToday = $this->date === now()->toDateString())
        <x-ui.buttons.form variant="tonal" size="sm" icon="today" wire:click="goToday" :disabled="$isToday" :title="$isToday ? 'همین امروز' : 'بازگشت به امروز'">امروز</x-ui.buttons.form>
    </div>
</div>

<div class="flex w-full items-center gap-2">
    <x-ui.buttons.form variant="none" size="icon" icon="chevron_right" x-on:click="scrollPrev($el)" title="تاریخ‌های قبلی" aria-label="تاریخ‌های قبلی" class="max-md:hidden shrink-0 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:brightness-95 transition-all"/>

    <div
        @scroll-to-selected.window="$el.querySelector('[data-selected]')?.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' })"
        class="flex gap-3 overflow-x-auto pb-4 pt-1 px-1 -mx-1 snap-x scrollbar-hide no-scrollbar min-w-0 flex-1"
        dir="rtl">
        @foreach($this->availableDates as $dt)
            <button
                wire:key="date-{{ $dt['value'] }}"
                wire:click="setDate('{{ $dt['value'] }}')"
                {{ $date === $dt['value'] ? 'data-selected aria-current=date' : '' }}
                aria-pressed="{{ $date === $dt['value'] ? 'true' : 'false' }}"
                @class([
                        'relative shrink-0 w-[85px] h-[105px] flex flex-col items-center justify-center gap-1 rounded-xl transition-all duration-300 snap-center outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--md-sys-color-primary)]',
                        'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] scale-102 relative top-2 z-10' => $date === $dt['value'],
                        'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-variant)]' => $date !== $dt['value'],
                    ])
            >
                <span class="text-[11px] font-medium opacity-80">{{ $dt['day'] }}</span>
                <span
                    class="text-3xl font-black tracking-tighter">{{ convertToPersian($dt['date']) ?? $dt['date'] }}</span>
                <span class="text-xs font-bold">{{ $dt['month'] }}</span>

                @isset($this->dayFreeCounts[$dt['value']])
                    @if($this->dayFreeCounts[$dt['value']] === 0)
                        <x-ui.badge wire:key="date-booked-{{ $dt['value'] }}" variant="danger" compact class="absolute bottom-1.5 left-1.5">تکمیل</x-ui.badge>
                    @else
                        <x-ui.badge wire:key="date-free-{{ $dt['value'] }}" variant="info" compact class="absolute bottom-1.5 left-1.5">{{ convertToPersian((string) $this->dayFreeCounts[$dt['value']]) }}</x-ui.badge>
                    @endif
                @endisset

                @if($dt['isToday'])
                    <div
                        class="absolute top-2 right-2 w-2 h-2 rounded-full {{ $date === $dt['value'] ? 'bg-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-primary)]' }} animate-pulse"></div>
                @endif
            </button>
        @endforeach
    </div>

    <x-ui.buttons.form variant="none" size="icon" icon="chevron_left" x-on:click="scrollNext($el)" title="تاریخ‌های بعدی" aria-label="تاریخ‌های بعدی" class="max-md:hidden shrink-0 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:brightness-95 transition-all"/>
</div>
