@props(['alignment' => 'bottom-full left-0 origin-bottom-left', 'surface' => 'plain', 'width' => 'w-48'])

@php
    $surfaceClasses = match ($surface) {
        'elevated' => 'bg-[var(--md-sys-color-surface-container-low)] rounded-2xl shadow-[0_12px_32px_color-mix(in_srgb,var(--md-sys-color-scrim)_22%,transparent)] border border-[var(--md-sys-color-outline-variant)]/40 overflow-hidden',
        default => 'bg-[var(--md-sys-color-surface)] rounded-xl shadow-[0_8px_24px_color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)] border border-[var(--md-sys-color-outline-variant)]/20 overflow-hidden',
    };
    $above = str_contains($alignment, 'bottom-full');
    $side = str_contains($alignment, 'right-0') ? 'right' : 'left';
    $origin = collect(explode(' ', $alignment))->first(fn ($c) => str_starts_with($c, 'origin-')) ?? 'origin-bottom-left';
@endphp

<div class="relative"
     x-data="{ open: false, pos: {}, w: 0, above: {{ $above ? 'true' : 'false' }}, side: '{{ $side }}' }">
    <div x-ref="trigger" class="cursor-pointer"
         @click="open = !open; if (open) { pos = $refs.trigger.getBoundingClientRect().toJSON(); $nextTick(() => { w = $refs.panel.offsetWidth }) }">
        {{ $trigger }}
    </div>

    <template x-teleport="body">
        <div
            x-ref="panel"
            x-layer.mobile="open"
            x-show="open" x-cloak dir="rtl"
            @click.away="if (!$refs.trigger.contains($event.target)) open = false"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-1"
            :style="side === 'right'
                ? { position: 'fixed', [above ? 'bottom' : 'top']: above ? 'calc(100% - ' + (pos.top - 8) + 'px)' : (pos.bottom + 8) + 'px', right: Math.max(8, Math.min(window.innerWidth - pos.right, window.innerWidth - w - 8)) + 'px' }
                : { position: 'fixed', [above ? 'bottom' : 'top']: above ? 'calc(100% - ' + (pos.top - 8) + 'px)' : (pos.bottom + 8) + 'px', left: Math.max(8, Math.min(pos.left, window.innerWidth - w - 8)) + 'px' }"
            class="{{ $width }} {{ $surfaceClasses }} {{ $origin }} z-[110] will-change-transform"
        >
            <div class="flex flex-col py-1" @click="open = false">
                {{ $content }}
            </div>
        </div>
    </template>
</div>
