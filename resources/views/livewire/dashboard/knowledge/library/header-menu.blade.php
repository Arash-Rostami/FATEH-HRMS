<x-ui.modals.popover alignment="top-full left-0 origin-top-left">
    <x-slot:trigger>
        <button
            type="button"
            aria-label="ابزارهای بیشتر"
            title="ابزارهای بیشتر"
            aria-haspopup="menu"
            :aria-expanded="open"
            x-on:close-title-more.window="open = false"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
        >
            <span class="material-symbols-rounded text-lg">apps</span>
        </button>
    </x-slot:trigger>
    <x-slot:content>
        <div class="px-2 pt-1.5 pb-1" x-on:click.stop>
            <p class="mb-1 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">اندازهٔ آیکون‌ها و دکمه‌ها</p>
            <x-ui.buttons.chat-scale spread/>
        </div>
        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="$dispatch('close-title-more'); showBadgeLegend()"/>
        <x-ui.modals.menu-row icon="help" label="راهنمای رسانه" click="$dispatch('close-title-more'); showLegend()"/>
        <x-ui.video-guide module="knowledge" variant="row"/>
    </x-slot:content>
</x-ui.modals.popover>
