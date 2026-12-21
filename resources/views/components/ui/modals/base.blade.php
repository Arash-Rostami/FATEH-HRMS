@props(['title' => null, 'actions' => null, 'contentClass' => '', 'closable' => true, 'inlineClose' => false])

<template x-teleport="body">
    <div
        x-data="{ show: @entangle($attributes->wire('model')), active: false, uploading: 0 }"
        x-on:attach-busy="uploading = Math.max(0, uploading + ($event.detail.busy ? 1 : -1))"
        x-init="
        if (show) requestAnimationFrame(() => requestAnimationFrame(() => active = true))
        $watch('show', v => {
            if (v) requestAnimationFrame(() => requestAnimationFrame(() => active = true))
            else { active = false; uploading = 0 }
        })"
        x-on:keydown.escape.window.capture="if (show && $onTop && !$el.querySelector('[data-layer-open]')) { $event.stopImmediatePropagation(); if (!uploading) show = false }"
        {{ $attributes->only('wire:key') }}
        x-layer="show" x-layer-close="if (!uploading) show = false"
        class="custom-modal"
        :class="{ 'active': active }"
        style="display: none;"
        x-show="show"
        x-transition:enter="transition duration-0"
        x-transition:leave="transition duration-1000 delay-1000"
    >
        <span class="modal-slats" aria-hidden="true">@foreach(range(0, 6) as $k)<i style="--k: {{ $k }}"></i>@endforeach</span>

        @if($closable || $inlineClose)
            <x-ui.modals.close-button close="show = false" tone="on-primary" size="lg"
                class="{{ $inlineClose ? '!hidden md:!flex md:top-10 md:right-10' : 'top-3 right-3 md:top-10 md:right-10' }} !absolute z-[10002]"
                x-bind:class="active ? 'opacity-100 duration-300 delay-500' : 'opacity-0 duration-300'"/>
        @endif

        <div class="custom-modal-scroll">
            <div class="custom-modal-content {{ $contentClass }}">
                @if($title && $inlineClose)
                    <div wire:key="modal-title-inline" class="relative">
                        <h3 class="modal-title">{{ $title }}</h3>
                        <x-ui.modals.close-button close="show = false" tone="on-primary" size="sm" class="!absolute left-0 top-0 md:!hidden"/>
                    </div>
                @elseif($title)
                    <h3 wire:key="modal-title" class="modal-title">{{ $title }}</h3>
                @endif

                <div class="modal-message">
                    {{ $slot }}
                </div>

                @if($actions && !$inlineClose)
                    <div wire:key="modal-actions" class="modal-actions">
                        {{ $actions }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</template>
