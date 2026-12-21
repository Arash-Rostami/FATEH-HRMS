@props(['title', 'click' => 'void 0', 'label' => null, 'show' => 'len > 0', 'busy' => 'aiEditBusy', 'place' => 'corner'])

@php
    $position = match ($place) {
        'free' => '!absolute',
        'inline' => '',
        default => '!absolute -top-1 -end-1.5 [[dir=ltr]~&]:end-auto [[dir=ltr]~&]:-start-1.5 z-10 shadow-sm',
    };
@endphp

<x-ui.buttons.form
    type="button"
    variant="ai"
    size="sm-icon"
    x-show="{{ $show }}"
    x-cloak x-bind:disabled="{{ $busy }}"
    title="{{ $title }}"
    aria-label="{{ $label ?? $title }}"
    x-on:click.prevent="{{ $click }}"
        {{ $attributes->merge(['class' => $position . ' scale-80 active:!scale-75 after:absolute after:-inset-1']) }}/>
