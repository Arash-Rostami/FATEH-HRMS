<button type="button" wire:key="{{ $kp }}-empty-action" x-on:click="{{ $action['click'] }}"
        class="ripple-effect px-3 py-1.5 rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] text-xs font-bold transition-all duration-200 active:scale-95 inline-flex items-center gap-1">
    <span class="material-symbols-rounded text-[14px]">{{ $action['icon'] }}</span>
    {{ $action['label'] }}
</button>
