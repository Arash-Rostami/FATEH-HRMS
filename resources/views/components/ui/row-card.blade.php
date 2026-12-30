@props(['title', 'selected' => false, 'needsAction' => false, 'badgeKey' => 'row-action-badge', 'head' => null, 'meta' => null, 'footer' => null])

<div
    role="button" tabindex="0"
    {{ $attributes->class('relative overflow-hidden w-full text-start rounded-xl p-4 cursor-pointer bg-[var(--md-sys-color-surface-container-highest)]') }}
>
    <x-ui.card-bar :active="$selected || $needsAction" :tone="$needsAction && !$selected ? 'error' : 'primary'"/>

    @if($needsAction)
        <div wire:key="{{ $badgeKey }}" class="absolute top-2 left-3 z-10">
            <x-ui.notification-badge />
        </div>
    @endif

    @if($head)
        <div class="flex justify-between items-start gap-3 mb-2">
            {{ $head }}
        </div>
    @endif

    <h3 title="{{ $title }}"
        class="font-bold text-sm mb-2 line-clamp-1 text-[var(--md-sys-color-on-surface)]"
    >
        {{ $title }}
    </h3>

    @if($meta)
        <div class="flex items-center gap-2 text-[11px]
                    text-[var(--md-sys-color-on-surface-variant)] mb-3">
            {{ $meta }}
        </div>
    @endif

    @if($footer)
        <div class="flex justify-between items-center pt-2
                    border-t border-[var(--md-sys-color-outline-variant)]/50 text-xs">
            {{ $footer }}
        </div>
    @endif

</div>
