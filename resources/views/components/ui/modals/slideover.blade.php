@props(['show', 'maxWidth' => 'max-w-3xl'])

<template x-teleport="body">
    <div
        class="fixed inset-0 z-[100] overflow-hidden"
        x-show="{{ $show }}"
        x-layer="{{ $show }}"
        x-cloak
        @keydown.escape.window.capture="if ({{ $show }} && $onTop) { $event.stopImmediatePropagation(); {{ $show }} = false }"
    >
        <div
            class="fixed inset-0 bg-[var(--md-sys-color-primary)]/60"
            x-show="{{ $show }}"
            x-transition:enter="animate-backdrop-in"
            x-transition:leave="animate-backdrop-out"
            @click="{{ $show }} = false"
            aria-hidden="true"
        ></div>

        <div
            class="fixed inset-y-0 left-0 w-full {{ $maxWidth }} bg-[var(--md-sys-color-surface)] shadow-2xl flex flex-col border-r border-[var(--md-sys-color-outline-variant)]/20"
            dir="rtl"
            x-show="{{ $show }}"
            x-transition:enter="animate-slide-from-left"
            x-transition:leave="animate-slide-to-left"
        >
            {{ $slot }}
        </div>
    </div>
</template>
