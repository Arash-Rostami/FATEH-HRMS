@props([
    'icon',
    'title',
])

<button
    type="button"
    title="{{ $title }}"
    aria-label="{{ $title }}"
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center shrink-0 w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--md-sys-color-primary)]']) }}
>
    <span class="material-symbols-rounded text-lg leading-none" aria-hidden="true">{{ $icon }}</span>
</button>
