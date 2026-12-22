<div
        class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page"
       
        dir="rtl">

    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        <x-ui.title
                icon="work"
                title="فرصت‌های شغلی" short="فرصت‌ها"
                :count="$this->stats['active']"
                countLabel="فرصت فعال"
        >
            <x-slot:actions>
                <x-ui.buttons.title-more guide="ads">
                    <x-slot:actions>
                        <x-ui.buttons.legend icon="notifications" title="راهنمای نشانگر اعلان" @click="$dispatch('open-modal', { name: 'ads-badge-legend' })"/>
                        <x-ui.buttons.legend icon="help" title="راهنمای فرصت‌های شغلی" @click="$dispatch('open-modal', { name: 'ads-legend' })"/>
                    </x-slot:actions>
                    <x-slot:menu>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'ads-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای فرصت‌های شغلی" click="open = false; $dispatch('open-modal', { name: 'ads-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="ads-badge-legend"
            :items="[\App\Services\Menu\BadgeLegendCatalog::get('ads-controller')]"
        />

        <x-ui.modals.dialog name="ads-legend" title="راهنمای فرصت‌های شغلی">
            @include('livewire.dashboard.ads.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        <div class="mb-6">
            @include('livewire.dashboard.ads.filters')
        </div>

        @include('livewire.dashboard.ads.grid')
    </div>
</div>
