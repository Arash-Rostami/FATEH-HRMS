@props(['variant' => 'neutral', 'compact' => false])

@php
    $classes = match($variant) {
        'success' => 'bg-green-50 text-green-700 dark:bg-green-500/10 dark:text-green-400',
        'warning' => 'bg-yellow-50 text-yellow-800 dark:bg-yellow-500/10 dark:text-yellow-400',
        'danger' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
        'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
        'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
        'info' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
        'overlay' => 'bg-black/45 text-white',
        'bare' => '',
        default => 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]',
    };

    $size = $compact ? 'px-2 py-0.5 text-[10px] whitespace-nowrap' : 'px-2.5 py-1 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-lg $size font-medium $classes"]) }}>
    {{ $slot }}
</span>
