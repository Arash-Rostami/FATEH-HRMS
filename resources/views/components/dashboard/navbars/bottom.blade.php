@props(['activeTab', 'tabs'])

@php
    $railTabs = collect($tabs)->map(fn ($tab, $key) => [
        'key' => $key,
        'label' => $tab['label'],
        'icon' => $tab['icon'],
        'pilot' => in_array($key, tenantPilotKeys(), true),
        'badge' => collect((array) ($tab['badge'] ?? []))->contains(fn ($k) => $menuState[$k] ?? false),
    ])->values();
@endphp

<aside
    x-cloak
    x-data="{ activeTab: @entangle('activeTab') }"
    @keydown.window.arrow-right="if (!document.querySelector('.fancybox__container') && !$event.repeat && !/INPUT|TEXTAREA|SELECT/.test($event.target.tagName) && !$event.target.isContentEditable) { $event.preventDefault(); $wire.navigateTab(1) }"
    @keydown.window.arrow-left="if (!document.querySelector('.fancybox__container') && !$event.repeat && !/INPUT|TEXTAREA|SELECT/.test($event.target.tagName) && !$event.target.isContentEditable) { $event.preventDefault(); $wire.navigateTab(-1) }"
    data-rail-tabs="{{ $railTabs->toJson() }}" :data-rail-active="activeTab"
    class="hidden"
></aside>
