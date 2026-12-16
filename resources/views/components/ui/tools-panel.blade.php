@props([
    'title' => 'ابزارها',
    'icon' => 'tune',
    'hint' => null,
    'hintShort' => null,
    'open' => false,
    'tone' => 'primary',
])

<div {{ $attributes->merge(['class' => 'group relative shrink-0 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm']) }}
     x-data="{ toolsOpen: {{ $open ? 'true' : 'false' }} }">
    <x-ui.card-bar/>
    <div class="flex items-center">
        <button type="button"
                class="group/tp flex-1 min-w-0 flex items-center justify-between gap-3 p-4 sm:p-5 text-start"
                x-bind:aria-expanded="toolsOpen"
                @click="toolsOpen = !toolsOpen">
            <span class="flex items-center gap-3 min-w-0">
                <span @class([
                    'flex items-center justify-center w-10 h-10 rounded-xl shrink-0 transition-transform duration-300 group-hover/tp:scale-105',
                    'bg-[color-mix(in_srgb,var(--md-sys-color-primary)_10%,transparent)] text-[var(--md-sys-color-primary)]' => $tone === 'primary',
                    'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' => $tone === 'tertiary',
                ])>
                    <span class="material-symbols-rounded text-[20px]" aria-hidden="true">{{ $icon }}</span>
                </span>
                <span class="min-w-0">
                    <span class="block text-[14px] sm:text-[15px] font-bold text-[var(--md-sys-color-on-surface)] truncate tracking-tight">{{ $title }}</span>
                    @if($hint)
                        <span class="block mt-0.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)] truncate {{ $hintShort ? 'max-sm:hidden' : '' }}">{{ $hint }}</span>
                        @if($hintShort)
                            <span class="block mt-0.5 text-[11px] text-[var(--md-sys-color-on-surface-variant)] truncate sm:hidden">{{ $hintShort }}</span>
                        @endif
                    @endif
                </span>
            </span>
            <span class="material-symbols-rounded shrink-0 text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-200" aria-hidden="true" :class="toolsOpen ? 'rotate-180' : ''">expand_more</span>
        </button>
        @isset($actions)
            <div class="shrink-0 pe-4 sm:pe-5">{{ $actions }}</div>
        @endisset
    </div>
    <div x-show="toolsOpen" x-collapse x-cloak class="px-4 sm:px-5 pb-4 sm:pb-5 flex flex-col gap-4">
        {{ $slot }}
    </div>
</div>
