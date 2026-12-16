@props([
    'checked'      => false,
    'alpine'       => false,
    'alpineState'  => null,
    'icon'         => null,
    'title'        => '',
    'description'  => null,
    'xText'        => null,
    'name'         => null,
    'bordered'     => false,
])

@php
    $isDetailed = $icon !== null;

    $defaultClasses = $isDetailed
        ? 'w-full flex items-center gap-4 p-5 text-right transition-all hover:brightness-95'
        : 'flex items-center gap-3 px-4 py-2 transition-all hover:brightness-95 active:scale-[0.98]';

    if (!$isDetailed && $bordered) {
        $defaultClasses .= ' rounded-xl bg-[var(--md-sys-color-surface-container-highest)]';
    }
@endphp

<button
    type="button"
    {{ $attributes->class([$defaultClasses]) }}
    @if(!$alpine && $name)
        wire:key="toggle-{{ $name }}"
    @endif
>
    {{-- Left content --}}
    @if ($isDetailed)
        <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
            <span class="material-symbols-rounded text-base">{{ $icon }}</span>
        </div>

        <div class="flex-1 text-right">
            <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">
                {{ $title }}
            </p>
            @if ($description)
                <p class="text-[11px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)]">
                    {{ $description }}
                </p>
            @endif
        </div>
    @else
        <span
            class="text-sm font-bold text-[var(--md-sys-color-on-surface)]"
            @if ($xText)
                x-text="{{ $xText }}"
            @endif
        >
            @if (!$xText)
                {{ $title }}
            @endif
        </span>
    @endif

    <x-ui.forms.track :on="$checked" :alpine="$alpine && $alpineState ? $alpineState : null"/>
</button>
