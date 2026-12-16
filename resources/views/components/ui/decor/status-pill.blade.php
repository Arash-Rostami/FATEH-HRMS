@props([
    'state' => [],
    'title' => null,
    'color' => null,
    'icon' => null,
])

@php
    $title = $title ?? ($state['title'] ?? '');
    $color = $color ?: ($state['color'] ?? 'primary');

    $container = match ($color) {
        'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
        'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
        'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
        'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
        default => 'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]',
    };

    $dot = match ($color) {
        'primary' => 'bg-[var(--md-sys-color-primary)]',
        'secondary' => 'bg-[var(--md-sys-color-secondary)]',
        'tertiary' => 'bg-[var(--md-sys-color-tertiary)]',
        'error' => 'bg-[var(--md-sys-color-error)]',
        default => 'bg-[var(--md-sys-color-outline)]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2 py-0.5 text-[10px] font-bold animate-status-morph $container"]) }}>
    @if($icon)
        <span class="material-symbols-rounded text-[12px]">{{ $icon }}</span>
    @else
        <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
    @endif
    {{ $title }}
    {{ $slot }}
</span>