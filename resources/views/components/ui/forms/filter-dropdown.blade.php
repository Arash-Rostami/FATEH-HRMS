@props(['icon', 'label', 'active' => false, 'clear' => null, 'options' => [], 'heading' => null])

<div x-data="{ open: false }" @click.outside="open = false" {{ $attributes->merge(['class' => 'relative']) }}>
    <x-ui.buttons.form :variant="$active ? 'primary' : 'tonal'" size="icon" :icon="$icon" :title="$label" :aria-label="$label"
            x-bind:aria-expanded="open" @click="open = !open"/>
    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1 scale-[0.97]"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="absolute max-md:fixed max-md:inset-x-3 max-md:w-auto mt-2 w-56 overflow-hidden rounded-2xl bg-[var(--tool-amethyst-bg)] border border-[var(--tool-amethyst-color)]/30 shadow-[0_12px_32px_color-mix(in_srgb,var(--md-sys-color-scrim)_22%,transparent)] z-50">
        <div class="flex items-center justify-between gap-2 px-3 py-1.5 border-b border-[var(--tool-amethyst-color)]/25">
            <span class="flex items-center gap-1.5 text-[11px] font-bold text-[var(--tool-amethyst-color)]">
                <span class="material-symbols-rounded text-[15px]">{{ $icon }}</span>
                {{ $heading ?? $label }}
            </span>
            @if($active && $clear)
                <button type="button" wire:key="filter-dropdown-clear" @click="{{ $clear }}; open = false" class="text-[11px] font-bold text-[var(--tool-amethyst-color)] hover:opacity-70 transition-opacity">پاک کردن</button>
            @endif
        </div>
        <ul class="max-h-40 overflow-y-auto custom-scrollbar">
            @foreach($options as $opt)
                <li>
                    <button type="button" @click="{{ $opt['click'] }}{{ ($opt['close'] ?? true) ? '; open = false' : '' }}"
                            @class([
                                'w-full text-right px-3 py-2 text-xs transition-colors flex items-center gap-2',
                                'bg-[var(--tool-amethyst-color)]/20 text-[var(--tool-amethyst-text)] font-bold' => $opt['selected'],
                                'text-[var(--tool-amethyst-text)] hover:bg-[var(--tool-amethyst-color)]/15' => !$opt['selected'],
                            ])>
                        <span dir="auto">{{ $opt['label'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</div>
