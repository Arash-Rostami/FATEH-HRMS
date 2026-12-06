<button type="button" wire:key="{{ $kp }}-create" wire:click="openCreateModal"
        title="افزودن وظیفهٔ جدید" aria-label="افزودن وظیفهٔ جدید"
        class="{{ $extra ?? '' }} inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_6px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_8px_20px_color-mix(in_srgb,var(--md-sys-color-primary)_50%,transparent)] active:scale-95">
    <span class="material-symbols-rounded text-[22px] leading-none">add</span>
</button>
