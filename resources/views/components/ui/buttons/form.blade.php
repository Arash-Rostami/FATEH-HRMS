@props([
    'type'    => 'button',
    'variant' => 'primary',
    'icon'    => null,
    'loading' => null,
    'loadingText' => null,
    'showSpinner' => true,
    'size'    => null,
    'href'    => null,
])

@php
    $baseClasses = match($variant) {
        'primary'   => 'md3-btn',
        'danger'    => 'bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)] md3-btn [--btn-glow:var(--md-sys-color-error)]',
        'ghost'     => 'bg-transparent not-disabled:hover:bg-[var(--md-sys-color-on-surface)]/10 text-[var(--md-sys-color-on-surface)] rounded-xl px-4 h-10',
        'neutral'   => 'bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface-variant)] not-disabled:hover:bg-[var(--md-sys-color-secondary-container)] not-disabled:hover:text-[var(--md-sys-color-primary)] rounded-xl h-10 px-4',
        'tonal'     => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-surface-variant)] not-disabled:hover:bg-[var(--md-sys-color-surface-container-highest)] not-disabled:hover:-translate-y-px motion-reduce:hover:translate-none rounded-xl h-10 px-4 text-sm font-bold',
        'ai'        => 'bg-[var(--ai-bg)] text-[var(--ai-text)] not-disabled:hover:bg-[color-mix(in_srgb,var(--ai-bg)_78%,var(--ai-color))] rounded-xl h-10 px-4 text-sm font-bold',
        'none'      => '',
        default     => 'md3-btn',
    };

    $icon ??= $variant === 'ai' ? 'auto_awesome' : null;

    $focusRing = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--md-sys-color-primary)]';

    $structuralClasses = $variant === 'none'
        ? "relative inline-flex items-center justify-center disabled:cursor-not-allowed group $focusRing"
        : "relative inline-flex items-center justify-center shrink-0 transition-all duration-200 motion-reduce:transition-none disabled:opacity-50 disabled:cursor-not-allowed transform motion-reduce:transform-none active:scale-95 group $focusRing";

    $isIcon = $size === 'icon';
    $isSmIcon = $size === 'sm-icon';
    $isSm = $size === 'sm';
    $isXsIcon = $size === 'xs-icon';
    $spinnerSize = $isSm ? 'h-3.5 w-3.5' : ($isSmIcon ? 'h-[18px] w-[18px]' : 'h-5 w-5');

    $tag = $href ? 'a' : 'button';

    if ($href) {
        $disabledLink = (bool) $attributes->get('disabled');
        $attributes = $attributes->except('disabled');
    }
@endphp

<{{ $tag }}
    @if($href)
        href="{{ $href }}"
        @if($disabledLink) aria-disabled="true" tabindex="-1" @endif
    @else
        type="{{ $type }}"
    @endif
    @if($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif
    {{ $attributes->merge([
        'class' => "$structuralClasses $baseClasses" . ($isIcon ? ' w-10 h-10 p-0 rounded-xl gap-0' : ($isSmIcon ? ' !w-8 !h-8 !p-0 !rounded-lg gap-0' : ($isSm ? ' !h-7 !px-2 !rounded-lg !text-[11px] gap-1 font-bold' : ($isXsIcon ? ' w-6 h-6 p-0 rounded-lg gap-0' : ' gap-2'))))
    ]) }}
>
    @if($loading && $showSpinner)
        <svg wire:loading wire:target="{{ $loading }}" class="animate-spin {{ $spinnerSize }} text-current shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    @endif

    @if($icon)
        <span
            @if($loading) wire:loading.remove wire:target="{{ $loading }}" @endif
        class="material-symbols-rounded {{ $isSm ? '!text-[14px]' : ($isSmIcon ? 'text-[18px]' : ($isXsIcon ? 'text-[14px] scale-75' : 'text-[20px]')) }} leading-none shrink-0{{ ($isIcon || $isSmIcon || $isXsIcon) ? '' : ' transition-transform group-not-disabled:group-hover:-translate-x-0.5 motion-reduce:translate-none motion-reduce:transition-none' }}"
        >
            {{ $icon }}
        </span>
    @endif

    @if($loadingText && $loading)
        <span wire:loading.remove wire:target="{{ $loading }}">{{ $slot }}</span>
        <span wire:loading wire:target="{{ $loading }}">{{ $loadingText }}</span>
    @else
        {{ $slot }}
    @endif
</{{ $tag }}>
