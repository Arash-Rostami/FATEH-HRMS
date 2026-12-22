<x-ui.modals.popover alignment="top-full left-0 origin-top-left">
    <x-slot:trigger>
        <button
            type="button"
            aria-label="ابزارهای بیشتر"
            title="ابزارهای بیشتر"
            aria-haspopup="menu"
            :aria-expanded="open"
            x-on:close-title-more.window="open = false"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] active:scale-[0.96] transition-all duration-200"
        >
            <span class="material-symbols-rounded text-lg">apps</span>
        </button>
    </x-slot:trigger>
    <x-slot:content>
        <div x-on:click.stop class="py-0.5">
            <button type="button" role="menuitemcheckbox" :aria-checked="onlySaved" x-on:click="onlySaved = !onlySaved"
                    class="w-full flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-xs font-medium text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors duration-200">
                <span class="material-symbols-rounded text-[16px]">bookmark</span>
                <span>فقط نشان‌شده‌ها</span>
                <span class="ms-auto flex h-4 w-4 items-center justify-center rounded-[2px] bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]" x-show="onlySaved" x-cloak>
                    <span class="material-symbols-rounded text-[12px] leading-none font-fill">check</span>
                </span>
            </button>
        </div>

        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="$dispatch('close-title-more'); $dispatch('open-modal', { name: 'reports-badge-legend' })"/>
        <x-ui.modals.menu-row icon="help" label="راهنمای گزارش‌ها" click="$dispatch('close-title-more'); $dispatch('open-modal', { name: 'reports-legend' })"/>
        <x-ui.video-guide module="knowledge" variant="row"/>
    </x-slot:content>
</x-ui.modals.popover>
