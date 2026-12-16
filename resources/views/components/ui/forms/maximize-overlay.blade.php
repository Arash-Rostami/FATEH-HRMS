@props([
    'icon' => 'edit',
    'title' => null,
    'disabled' => false,
    'submit' => null,
    'single' => false,
    'debounce' => null,
])

@php
    $flush = 'value = $refs.fullscreenInput.value; ';
    $run = $flush . ($submit ?? 'fullscreen = false');
    $plain = ($submit || $single) ? 'true' : 'false';
    $shiftNewline = $single ? 'false' : 'true';
    $touchSend = $submit ? '$store.app.touch' : 'false';
    $hintSets = $submit
        ? [
            ['!$store.app.touch', [['Enter', 'ارسال'], ['Shift + Enter', 'خط جدید'], ['Esc', 'بستن']]],
            ['$store.app.touch', [['Enter', 'خط جدید'], ['دکمهٔ ارسال', 'ارسال'], ['Esc', 'بستن']]],
        ]
        : [[null, $single
            ? [['Enter', 'تأیید'], ['Esc', 'بستن']]
            : [['Enter', 'خط جدید'], ['Ctrl + Enter', 'تأیید'], ['Esc', 'بستن']]]];
@endphp

<template x-teleport="body">
    <div x-show="fullscreen"
         x-layer="fullscreen" x-layer-close="{{ $flush }}fullscreen = false"
         dir="rtl"
         style="display: none;"
         @keydown.window.escape="if (fullscreen) { {{ $flush }}fullscreen = false }"
         x-effect="if (fullscreen) { $el._opened = true } else if ($el._opened) { $el._opened = false; $nextTick(() => { const f = $root.querySelector('textarea:not([disabled]), input:not([type=hidden]):not([disabled])'); (f?.offsetParent ? f : $root.querySelector('[data-maximize-trigger]'))?.focus(); }); }"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95 !bg-[var(--md-sys-color-primary)]/60 "
         class="fixed inset-0 z-[9999] flex flex-col bg-[var(--md-sys-color-surface)]/95">

        <div class="flex items-center justify-between p-4 md:p-6 border-b border-[var(--md-sys-color-outline-variant)]/30">
            <div class="flex items-center gap-3">
                <span class="material-symbols-rounded text-[24px] text-[var(--md-sys-color-primary)]">{{ $icon }}</span>
                <span class="text-[var(--md-sys-color-on-surface)] font-medium">{{ $title }}</span>
                <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-surface-variant)]">fullscreen</span>
            </div>
            <x-ui.modals.close-button close="{{ $flush }}fullscreen = false" size="lg"/>
        </div>

        <div class="flex-1 min-h-0 p-4 md:p-6 md:max-w-5xl md:mx-auto w-full">
            <textarea
                x-ref="fullscreenInput"
                x-model{{ $debounce ? '.debounce.' . $debounce . 'ms' : '' }}="value"
                x-effect="if (fullscreen) $nextTick(() => { const el = $refs.fullscreenInput; el?.focus(); el?.setSelectionRange(el.value.length, el.value.length); })"
                @keydown.enter="if ($event.isComposing || $event.keyCode === 229) return; if (!($event.ctrlKey || $event.metaKey) && (($event.shiftKey && {{ $shiftNewline }}) || !{{ $plain }} || {{ $touchSend }})) return; $event.preventDefault(); {{ $run }}"
                {{ $disabled ? 'disabled' : '' }}
                class="w-full h-full resize-none outline-none bg-transparent text-[var(--md-sys-color-on-surface)] text-lg md:text-xl placeholder:text-[var(--md-sys-color-on-surface-variant)]/50 focus:ring-0 border-none"
                placeholder="{{ $title }}..."
            ></textarea>
        </div>

        <div class="flex items-center justify-between gap-3 px-4 py-3 md:px-6 border-t border-[var(--md-sys-color-outline-variant)]/30 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <div class="hidden md:flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-[var(--md-sys-color-on-surface-variant)] select-none">
                @foreach($hintSets as [$when, $hints])
                    <div class="contents" @if($when) x-show="{{ $when }}" style="display: none;" @endif>
                        @foreach($hints as [$key, $label])
                            <span class="inline-flex items-center gap-1.5">
                                <kbd class="px-1.5 py-0.5 rounded-lg bg-[var(--md-sys-color-surface-container-highest)] font-sans font-semibold">{{ $key }}</kbd>
                                <span>{{ $label }}</span>
                            </span>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <x-ui.buttons.form class="ms-auto" @click="{{ $run }}">{{ $submit ? 'ارسال' : 'تأیید' }}</x-ui.buttons.form>
        </div>
    </div>
</template>
