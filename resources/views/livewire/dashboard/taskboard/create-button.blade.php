<button type="button" wire:key="{{ $kp }}-create" @if($createClick ?? null) x-on:click="{{ $createClick }}" @else wire:click="openCreateModal" @endif
        title="افزودن وظیفهٔ جدید" aria-label="افزودن وظیفهٔ جدید"
        class="{{ $extra ?? '' }} inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] transition-all duration-200 hover:-translate-y-0.5 active:scale-95">
    <span class="material-symbols-rounded text-[22px] leading-none">add</span>
</button>
