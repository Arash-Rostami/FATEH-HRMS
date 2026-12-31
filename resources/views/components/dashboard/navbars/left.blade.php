@php
    $ease = 'ease-[cubic-bezier(0.22,1,0.36,1)]';
@endphp

<div x-data="sidebar"
     data-declutter-hide
     class="relative max-lg:hidden">

    <aside x-cloak x-ref="rail" wire:ignore.self
           @mouseenter="expand"
           @mouseleave="collapse"
           @resize.window.passive="resize()"
           @declutter.window="resize()"
           @tab-switched.window="settle()"
           @load.window="resize()"
           :class="{'w-[84px]': isExpanded, 'w-[58px]': !isExpanded, 'focus-dim': $store.focus.active}"
           class="fixed left-0 z-50 flex flex-col shrink-0 gap-0.5 top-[148px] will-change-transform transition-[width,opacity] duration-700 {{ $ease }}">

        @foreach($navItems as $item)
            @continue(tenantOff($item['id']))
            <a href="{{ $item['href'] }}"
               wire:navigate.hover
               data-module="{{ $item['module'] }}"
               @mouseenter="setHover('{{ $item['id'] }}')"
               @mouseleave="clearHover()"
               
               class="relative flex flex-col flex-auto shadow-sm items-center justify-center min-h-[80px] px-2 py-2 overflow-hidden cursor-pointer touch-manipulation rounded-r-xl rounded-l-none lg:translate-x-0 will-change-[transform,translate,scale] transition-[transform,translate,scale,background-color,color,box-shadow] duration-500 {{ $ease }} animate-slide-in-left {{ $item['delay'] }} bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[4px_0_16px_var(--md-sys-color-primary)]/15 active:scale-[0.94] active:shadow-none hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] hover:shadow-[6px_0_24px_var(--md-sys-color-primary)]/20">

                <span class="mb-1.5 transition-[transform,scale,rotate,color,filter] duration-500 {{ $ease }} text-[25px] material-symbols-rounded"
                      :class="isHovered('{{ $item['id'] }}') ? 'scale-110 rotate-[8deg]' : 'scale-100'"
                      :style="isActive('{{ $item['id'] }}') ? 'color: var(--md-sys-color-on-primary); filter: drop-shadow(0 0 8px rgba(255,255,255,0.5));' : ''">
                    {{ $item['icon'] }}
                </span>
                <x-ui.pilot-mark :module="$item['id']" class="!top-1 !left-1"/>

                <span class="text-[13.5px] leading-tight text-center uppercase rotate-180 [writing-mode:vertical-rl] transition-[opacity,letter-spacing,font-weight] duration-300 {{ $ease }}"
                      :class="isHovered('{{ $item['id'] }}') || isActive('{{ $item['id'] }}') ? 'font-bold opacity-100 !tracking-[5px] lg:!tracking-[3px]' : 'font-normal opacity-95 !tracking-[4px] lg:!tracking-[2px]'">
                    {{ $item['label'] }}
                </span>

                <div x-show="isActive('{{ $item['id'] }}')"
                     x-transition:enter="transition-[opacity,transform,translate,scale] duration-500 {{ $ease }}"
                     x-transition:enter-start="opacity-0 scale-y-0 translate-x-2"
                     x-transition:enter-end="opacity-100 scale-y-100 translate-x-0"
                     x-transition:leave="transition-[opacity,transform,translate,scale] duration-300 {{ $ease }}"
                     x-transition:leave-start="opacity-100 scale-y-100 translate-x-0"
                     x-transition:leave-end="opacity-0 scale-y-0 translate-x-2"
                     class="absolute left-0 w-1.5 h-12 top-1/2 -translate-y-1/2 rounded-r-full bg-[var(--md-sys-color-on-primary)] shadow-[2px_0_12px_var(--md-sys-color-on-primary)]/60"></div>

                <div x-show="isHovered('{{ $item['id'] }}') && !isActive('{{ $item['id'] }}')"
                     x-transition:enter="transition-opacity duration-300 {{ $ease }}"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity duration-300 {{ $ease }}"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="absolute inset-0 pointer-events-none bg-[var(--md-sys-color-primary-container)]/15"></div>
            </a>
        @endforeach
    </aside>
</div>
