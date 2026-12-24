@props([
    'state',
    'icon',
    'title' => '',
    'action' => null,
    'iconClass' => '',
    'tone' => null,
])

@php
    [$toneClass, $on, $off, $iconSize] = match ($tone) {
        'on-primary' => [
            'shrink-0 focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-on-primary)] focus-visible:outline-none',
            'bg-[var(--md-sys-color-on-primary)] text-[var(--md-sys-color-primary)] shadow-md',
            'bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_15%,transparent)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_25%,transparent)] text-[var(--md-sys-color-on-primary)]',
            'text-[16px]',
        ],
        default => [
            '',
            'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]',
            'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]',
            'text-[18px]',
        ],
    };
@endphp

<button
    type="button"
    @click="{{ $action ?? $state . ' = !' . $state }}"
    title="{{ $title }}"
    {{ $attributes->merge(['class' => trim('hidden md:flex items-center justify-center w-8 h-8 rounded-lg transition-all duration-200 ' . $toneClass)]) }}
    :class="{{ $state }} ? '{{ $on }}' : '{{ $off }}'">
    @if($slot->isEmpty())
        <span class="material-symbols-rounded {{ $iconSize }} {{ $iconClass }}">{{ $icon }}</span>
    @else
        {{ $slot }}
    @endif
</button>