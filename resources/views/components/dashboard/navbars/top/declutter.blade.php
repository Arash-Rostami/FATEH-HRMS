@inject('tabPresenter', \App\Livewire\Dashboard\Tab\Presentation\TabPresenter::class)

@php
    $btn = 'w-10 h-10 rounded-xl hover:bg-[var(--md-sys-color-on-primary)]/10 active:bg-[var(--md-sys-color-on-primary)]/20 active:scale-95 transition-all duration-200 flex items-center justify-center';
    $homeAction = request()->routeIs('dashboard') ? "\$dispatch('switch-tab', { tab: 'home' })" : "Livewire.navigate('" . route('dashboard') . "')";
@endphp

<nav aria-label="نوار حالت خلوت" dir="rtl" x-data="shortcut(@js($tabPresenter->shortcuts()), { recent: 8, track: false })"
     :class="$store.focus.active && 'focus-dim'"
     class="hidden [.declutter_&]:flex h-14 flex-row-reverse items-center justify-start px-3 bg-[var(--toolbar-bg,var(--md-sys-color-primary))] text-[var(--md-sys-color-on-primary)]">

    <div class="flex items-center gap-1">
        <button type="button" @click="{{ $homeAction }}" aria-label="خانه" class="{{ $btn }}">
            <span class="material-symbols-rounded text-[24px]">home</span>
        </button>
        <button type="button" @click="$dispatch('open-command-palette')" aria-label="جست‌وجو" class="{{ $btn }}">
            <span class="material-symbols-rounded text-[24px]">search</span>
        </button>
        <button type="button" @click="history.back()" aria-label="صفحهٔ قبل" class="{{ $btn }}">
            <span class="material-symbols-rounded text-[24px]">arrow_forward</span>
        </button>

        <x-ui.modals.popover alignment="top-full left-0 origin-top-left" width="w-64" surface="elevated">
            <x-slot:trigger>
                <button type="button" @click="reload()" aria-label="ادامه از همان‌جا که بودید" class="{{ $btn }}" :class="open && 'bg-[var(--md-sys-color-on-primary)]/10'">
                    <span class="material-symbols-rounded text-[24px]">history</span>
                </button>
            </x-slot:trigger>
            <x-slot:content>
                <div class="max-h-[70svh] overflow-y-auto overscroll-contain"><div class="px-3 pt-1 pb-1">
                    <p class="text-[11px] font-bold text-[var(--md-sys-color-on-surface)]">ادامه از همان‌جا که بودید</p>
                </div>
                <p wire:key="declutter-history-empty" x-show="!recent.length" x-cloak class="px-3 py-2 text-[11px] text-[var(--md-sys-color-on-surface-variant)]">هنوز بخشی را ندیده‌اید</p>

                <template x-for="item in recent" :key="'rc-' + item.key">
                    <x-ui.modals.menu-row icon="" label="" icon-expr="item.icon" label-expr="item.title" pilot-expr="item.pilot" click="go(item)" x-bind:data-module="item.module"/>
                </template>
                <div x-show="recent.length" class="mt-1 pt-1 mx-1 border-t border-[var(--md-sys-color-outline-variant)]/30 flex justify-end [&>button]:!w-auto [&>button]:px-3">
                    <x-ui.modals.menu-row icon="delete_sweep" label="پاک کردن سابقه" click="clearRecent()"/>
                </div>
                </div>
            </x-slot:content>
        </x-ui.modals.popover>
        <button type="button" x-show="$store.focus.active" x-cloak @click="$dispatch('set-focus', { on: false })" aria-label="پایان حالت تمرکز" title="پایان حالت تمرکز" class="{{ $btn }} bg-[var(--md-sys-color-on-primary)]/20">
            <span class="material-symbols-rounded text-[24px]">self_improvement</span>
        </button>
        @auth
            <x-dashboard.navbars.top.notification class="!w-10 !h-10 !rounded-xl"/>
        @endauth
    </div>

    <div aria-hidden="true" :class="$store.focus.active && 'invisible'" class="ml-auto flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[var(--md-sys-color-on-primary)]/10">
        <span class="relative flex h-1.5 w-1.5">
            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[color-mix(in_srgb,var(--header-border-color)_60%,white)] opacity-75"></span>
            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-[color-mix(in_srgb,var(--header-border-color)_60%,white)]"></span>
        </span>
        <span class="text-[10px] font-bold text-[color-mix(in_srgb,var(--header-border-color)_60%,white)] leading-none tracking-wide">حالت خلوت</span>
    </div>

    <div class="w-px h-6 bg-[var(--md-sys-color-on-primary)]/15 mx-1"></div>

    <button type="button" @click="$dispatch('menu-sheet')" aria-label="منو" class="{{ $btn }}">
        <span class="material-symbols-rounded text-[24px]">menu</span>
    </button>
</nav>
