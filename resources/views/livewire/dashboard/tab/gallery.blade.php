<x-ui.scroll-panel
    x-data="gallery()"
    ax-load="visible"
    class="animate-fade-page"
    gap="gap-0"
    dir="rtl"
>

    @php
        $months = $presenter->months($this->photos, 'event_date');
        $viewModes = [
            ['value' => 'filmstrip', 'icon' => 'view_carousel', 'title' => 'نوار فیلم'],
            ['value' => 'wall', 'icon' => 'grid_view', 'title' => 'نمای دیوار'],
        ];
    @endphp

    <x-ui.title
        icon="photo_library"
        title="گالری"
        :count="$this->totalPhotos"
        countLabel="مورد">
        <x-slot:actions>
            <x-ui.buttons.title-more guide="gallery">
            <x-slot:actions>
            <x-ui.buttons.view-toggle module="gallery" :modes="$viewModes" />
            <x-ui.buttons.icon-toggle state="onlySaved" icon="bookmark" title="فقط نشان‌شده‌ها" class="!flex"/>
            <x-ui.month-filter :months="$months" />
            <x-ui.buttons.icon-toggle state="showTimeline" icon="timeline" title="نمایش یا پنهان‌کردن نوار تاریخ" x-show="view === 'filmstrip'" x-cloak/>

            <button
                type="button"
                @click="$dispatch('open-modal', { name: 'gallery-badge-legend' })"
                title="راهنمای نشانگر اعلان"
                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
            >
                <span class="material-symbols-rounded text-lg">notifications</span>
            </button>
            <button
                type="button"
                @click="$dispatch('open-modal', { name: 'gallery-legend' })"
                title="راهنمای گالری"
                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
            >
                <span class="material-symbols-rounded text-lg">help</span>
            </button>
            </x-slot:actions>
            <x-slot:menu>
                <div class="max-md:hidden">
                    <div x-on:click.stop>
                        @unless(tenantOff('gallery:filmstrip') || tenantOff('gallery:wall'))
                            <x-ui.modals.menu-row icon="view_carousel" label="نوار فیلم" role="menuitemradio" checked="view === 'filmstrip'" click="if (view !== 'filmstrip') { view = 'filmstrip'; $wire.toggleView('filmstrip') }"/>
                            <x-ui.modals.menu-row icon="grid_view" label="نمای دیوار" role="menuitemradio" checked="view === 'wall'" click="if (view !== 'wall') { view = 'wall'; $wire.toggleView('wall') }"/>
                        @endunless
                        <x-ui.modals.menu-row icon="timeline" label="نمایش یا پنهان‌کردن نوار تاریخ" checked="showTimeline" x-show="view === 'filmstrip'" click="showTimeline = !showTimeline"/>
                    </div>
                </div>
                <x-ui.month-filter-menu :months="$months"/>
                <div x-on:click.stop>
                    <x-ui.modals.menu-row icon="bookmark" label="فقط نشان‌شده‌ها" checked="onlySaved" click="onlySaved = !onlySaved"/>
                </div>
                <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'gallery-badge-legend' })"/>
                <x-ui.modals.menu-row icon="help" label="راهنمای گالری" click="open = false; $dispatch('open-modal', { name: 'gallery-legend' })"/>
            </x-slot:menu>
            </x-ui.buttons.title-more>
        </x-slot:actions>
    </x-ui.title>

    <x-dashboard.modal.badge-legend
        name="gallery-badge-legend"
        :items="[\App\Services\Menu\BadgeLegendCatalog::get('gallery-controller')]"
    />

    <x-ui.modals.dialog name="gallery-legend" title="راهنمای گالری">
        @include('livewire.dashboard.tab.gallery.legend')
    </x-ui.modals.dialog>

    @include('components.dashboard.header.focus-chip')


    <div x-show="view === 'filmstrip'" x-cloak class="flex-1 min-h-0 relative">
        <x-ui.saved-empty scope="gallery"/>
        <x-ui.buttons.rail-arrows position="plate" />
        @include('livewire.dashboard.tab.gallery.timeline')
    </div>

    <div x-show="view === 'wall'" x-cloak class="flex-1 min-h-0 md:overflow-y-auto custom-scrollbar pb-6">
        <x-ui.saved-empty scope="gallery"/>
        @include('livewire.dashboard.tab.gallery.wall')
    </div>
</x-ui.scroll-panel>
