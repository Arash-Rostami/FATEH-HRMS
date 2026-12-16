@props([
    'active' => false,
    'currentBasis' => null,
    'endYear' => \Morilog\Jalali\Jalalian::now()->getYear(),
    'basisOptions' => ['created' => 'ایجاد', 'updated' => 'بروزرسانی'],
    'setBasis' => 'setDateBasis',
    'apply' => 'applyDateSpan',
    'clear' => 'clearDateSpan',
    'zClass' => 'z-50',
])

<div x-data="{ open: false, pos: {}, place() { const r = this.$refs.trigger.getBoundingClientRect(); const w = Math.min(320, window.innerWidth - 16); const h = Math.min(this.$refs.panel?.scrollHeight ?? 0, window.innerHeight - 16); const below = r.bottom + 8; this.pos = { w, left: Math.max(8, Math.min(r.left, window.innerWidth - w - 8)), top: below + h > window.innerHeight - 8 && r.top - 8 - h >= 8 ? r.top - 8 - h : Math.max(8, Math.min(below, window.innerHeight - h - 8)) }; }, toggle() { this.open = !this.open; if (this.open) { this.place(); this.$nextTick(() => this.place()); } } }" :data-layer-open="open ? '1' : null" @keydown.escape.window="open = false" @scroll.window.capture="if (open && !$refs.panel.contains($event.target)) open = false" @resize.window="open = false" class="relative">
    <button type="button" x-ref="trigger"
            @click="toggle()"
            title="فیلتر بازه تاریخ"
            :class="{ 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]': open, 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)]': !open }"
            class="inline-flex h-8 w-8 items-center justify-center p-0 rounded-lg transition-colors normal-case">
        <span class="material-symbols-rounded text-[18px] leading-none">date_range</span>
        @if($active)
            <span class="absolute -left-1 -top-1 h-2 w-2 rounded-full bg-[var(--md-sys-color-error)]"></span>
        @endif
    </button>
    <template x-teleport="body">
        <div x-show="open" x-cloak dir="rtl" x-ref="panel"
             @click.away="if (!$refs.trigger.contains($event.target)) open = false"
             x-transition
             :style="{ position: 'fixed', top: pos.top + 'px', left: pos.left + 'px', width: pos.w + 'px', maxHeight: (window.innerHeight - 16) + 'px' }"
             class="overflow-y-auto custom-scrollbar rounded-2xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface)] p-2.5 shadow-2xl {{ $zClass }}">
            <x-ui.forms.date-basis-filter
                :apply="$apply" :clear="$clear"
                :startYear="\Morilog\Jalali\Jalalian::now()->getYear() - 15"
                :endYear="$endYear"
                :basisOptions="$basisOptions"
                :currentBasis="$currentBasis"
                :setBasis="$setBasis"
            />
        </div>
    </template>
</div>