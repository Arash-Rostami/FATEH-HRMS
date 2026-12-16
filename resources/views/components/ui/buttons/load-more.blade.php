@props([
    'action' => null,
    'click' => null,
    'text' => 'نمایش بیشتر',
    'loadingText' => 'در حال بارگذاری...',
    'icon' => null,
    'iconSize' => 'text-lg',
    'iconHoverClass' => 'group-hover:translate-y-0.5',
    'island' => null,
    'keepPlace' => false,
    'wrap' => null,
    'page' => false,
    'compact' => false,
    'rail' => false,
    'wrapperClass' => '',
])

@php
    $clickExpr = $island ? "\$wire.\$island('{$island}').{$action}()" : "\$wire.{$action}()";
    $clickExpr = $keepPlace ? "loadOlderKeepingPlace(() => {$clickExpr})" : ($wrap ? "{$wrap}(() => {$clickExpr})" : $clickExpr);
    $clickExpr = $click ?? $clickExpr;
    $wireAttributes = $action ? ['wire:loading.attr' => 'disabled', 'wire:target' => $action] : [];
    $icon = ($page || $rail) ? ($icon ?? 'expand_more') : $icon;
    $pageButton = 'font-medium text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-surface-container-highest)] px-5 py-2.5 rounded-xl hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] shadow-sm hover:shadow-md';
    $compactButton = 'mx-auto my-1 px-4 py-2 rounded-lg text-xs font-medium bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] disabled:opacity-50';
    $wrapperAttributes = $attributes->only(['wire:key', 'x-show'])->merge(['class' => trim('flex justify-center py-6 w-full ' . $wrapperClass)]);
    $attributes = ($page ? $attributes->except(['wire:key', 'x-show']) : $attributes)
        ->merge(['class' => 'group flex items-center justify-center gap-2 transition-all outline-none ' . ($page ? $pageButton : ($rail ? 'whitespace-nowrap ' . $pageButton : ($compact ? $compactButton : '')))] + $wireAttributes);
@endphp

@if($page)
<div {{ $wrapperAttributes }}>
@endif
<x-ui.buttons.form
    variant="none"
    x-on:click="{{ $clickExpr }}"
    {{ $attributes }}
>
    @if($icon)
        <span class="material-symbols-rounded {{ $iconSize }} {{ $iconHoverClass }} transition-transform"
              @if($action) wire:loading.remove wire:target="{{ $action }}" @endif>
            {{ $icon }}
        </span>
    @endif

    @if($action)
        <span class="material-symbols-rounded {{ $iconSize }} animate-spin"
              wire:loading
              wire:target="{{ $action }}">
            progress_activity
        </span>
    @endif

    <span @if($action) wire:loading.remove wire:target="{{ $action }}" @endif>{{ $text }}</span>

    @if($loadingText && $action)
        <span wire:loading wire:target="{{ $action }}">{{ $loadingText }}</span>
    @endif
</x-ui.buttons.form>
@if($page)
</div>
@endif
