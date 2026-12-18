<x-ui.scroll-panel
    x-data="feed"
    @record-focus.window="if ($event.detail.type === 'feeds') activeId = $event.detail.id"
    @confirmation-confirmed.window="if ($event.detail.method === 'delete-comment-confirmed') $wire.dispatch('delete-comment-confirmed', {commentId: $event.detail.params})"
    @keydown.escape.window="onEscape($event)"
    class="animate-fade-page"
    gap="gap-0"
    dir="rtl"
>
    <x-ui.title
        icon="rss_feed"
        title="اخبار و فیدها" short="اخبار"
        :count="$this->totalFeeds">
        <x-slot:actions>
            <x-ui.buttons.module-links :tabs="[
                ['id' => 'post', 'icon' => 'campaign', 'label' => 'اعلانات', 'condition' => !tenantOff('announce'), 'click' => '$dispatch(\'switch-tab\', { tab: \'post\' })'],
            ]"/>
            <x-ui.buttons.title-more guide="feed">
            <x-slot:actions>
            @php
                $months = $presenter->months($this->feeds, 'created_at');
                $viewModes = [
                    ['value' => 'filmstrip', 'icon' => 'view_carousel', 'title' => 'نوار فیلم'],
                    ['value' => 'magazine', 'icon' => 'dashboard', 'title' => 'نمای مجله'],
                ];
            @endphp
            <x-ui.buttons.view-toggle module="feed" :modes="$viewModes" />
            <x-ui.month-filter :months="$months" />
            <x-ui.buttons.icon-toggle state="showTimeline" icon="timeline" title="نمایش یا پنهان‌کردن نوار تاریخ" x-show="view === 'filmstrip'" x-cloak/>

            <button
                type="button"
                @click="$dispatch('open-modal', { name: 'feeds-badge-legend' })"
                title="راهنمای نشانگر اعلان"
                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
            >
                <span class="material-symbols-rounded text-lg">notifications</span>
            </button>
            <button
                type="button"
                @click="$dispatch('open-modal', { name: 'feeds-legend' })"
                title="راهنمای اخبار و فیدها"
                class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
            >
                <span class="material-symbols-rounded text-lg">help</span>
            </button>
            </x-slot:actions>
            <x-slot:menu>
                @unless(tenantOff('announce'))
                    <div wire:key="feeds-menu-links" class="hidden" data-declutter-menu-links>
                        <x-ui.modals.menu-row icon="campaign" label="اعلانات" click="open = false; $dispatch('switch-tab', { tab: 'post' })"/>
                    </div>
                @endunless
                <div class="max-md:hidden">
                    <div x-on:click.stop>
                        @unless(tenantOff('feed:filmstrip') || tenantOff('feed:magazine'))
                            <x-ui.modals.menu-row icon="view_carousel" label="نوار فیلم" role="menuitemradio" checked="view === 'filmstrip'" click="if (view !== 'filmstrip') { view = 'filmstrip'; $wire.toggleView('filmstrip') }"/>
                            <x-ui.modals.menu-row icon="dashboard" label="نمای مجله" role="menuitemradio" checked="view === 'magazine'" click="if (view !== 'magazine') { view = 'magazine'; $wire.toggleView('magazine') }"/>
                        @endunless
                        <x-ui.modals.menu-row icon="timeline" label="نمایش یا پنهان‌کردن نوار تاریخ" checked="showTimeline" x-show="view === 'filmstrip'" click="showTimeline = !showTimeline"/>
                    </div>
                </div>
                <x-ui.month-filter-menu :months="$months"/>
                <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'feeds-badge-legend' })"/>
                <x-ui.modals.menu-row icon="help" label="راهنمای اخبار و فیدها" click="open = false; $dispatch('open-modal', { name: 'feeds-legend' })"/>
            </x-slot:menu>
            </x-ui.buttons.title-more>
        </x-slot:actions>
    </x-ui.title>

    @include('livewire.dashboard.messaging.reaction-picker', ['pickerPrefix' => 'f', 'pickerAction' => 'pk === \'fc\' ? $dispatch(\'feed-emoji\', { id: rid, emoji }) : $wire.toggleReaction(rid, emoji)'])

    <x-dashboard.modal.badge-legend
        name="feeds-badge-legend"
        :items="[\App\Services\Menu\BadgeLegendCatalog::get('feeds')]"
    />

    <x-ui.modals.dialog name="feeds-legend" title="راهنمای اخبار و فیدها">
        @include('livewire.dashboard.tab.feeds.legend')
    </x-ui.modals.dialog>

    <div :class="{ 'hidden': maximizedFeed }" class="flex flex-col gap-6">

        @include('components.dashboard.header.focus-chip')

        @include('livewire.dashboard.tab.feeds.filters')
    </div>


    <div x-show="view === 'filmstrip'" x-cloak class="flex-1 min-h-0 relative">
        <x-ui.buttons.rail-arrows position="plate" />
        @include('livewire.dashboard.tab.feeds.timeline')
    </div>

    <div x-show="view === 'magazine'" x-cloak class="flex-1 min-h-0 md:overflow-y-auto custom-scrollbar pb-6">
        @include('livewire.dashboard.tab.feeds.magazine')
    </div>
</x-ui.scroll-panel>
