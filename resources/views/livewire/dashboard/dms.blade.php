<div dir="rtl"
     x-data="dms()"
     @keydown.escape.window="onEscape($event)"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade"
    >

    <div class="max-w-[88rem] mx-auto page-wrapper">

        <x-ui.title
            icon="folder_open"
            :title="$activeTab === 'systematic' ? 'مدیریت اسناد' : 'مدیریت اسناد (سوابق)'"
            :count="$this->totalDocs"
            countLabel="سند">
            <x-slot:actions>
                <div wire:key="dms-title-links" class="max-sm:hidden">
                    <x-ui.buttons.module-links :active="$activeTab" :tabs="[
                        ['id' => 'systematic', 'label' => 'اسناد', 'icon' => 'description', 'route' => route('dms', ['tab' => 'systematic'])],
                        ['id' => 'non_systematic', 'label' => 'سوابق', 'icon' => 'history', 'route' => route('dms', ['tab' => 'non_systematic'])],
                    ]"/>
                </div>
                <x-ui.buttons.title-more guide="dms">
                    <x-slot:actions>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="notifications"
                                           title="راهنمای نشانگر اعلان" aria-label="راهنمای نشانگر اعلان"
                                           @click="$dispatch('open-modal', { name: 'dms-badge-legend' })"/>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="help"
                                           title="راهنمای وضعیت سند" aria-label="راهنمای وضعیت سند"
                                           @click="$dispatch('open-modal', { name: 'dms-status-legend' })"/>
                    </x-slot:actions>
                    <x-slot:menu>
                        <div wire:key="dms-menu-links" class="contents sm:hidden">
                            <x-ui.modals.menu-row icon="description" label="اسناد" :href="route('dms', ['tab' => 'systematic'])"/>
                            <x-ui.modals.menu-row icon="history" label="سوابق" :href="route('dms', ['tab' => 'non_systematic'])"/>
                        </div>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'dms-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای وضعیت سند" click="open = false; $dispatch('open-modal', { name: 'dms-status-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="dms-badge-legend"
            :items="[\App\Services\Menu\BadgeLegendCatalog::get('dms-controller')]"
            title="راهنمای نشانگر اسناد"
        />

        <x-ui.modals.dialog name="dms-status-legend" title="راهنمای وضعیت سند">
            @include('livewire.dashboard.dms.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        <div class="mb-6 z-10 relative">

            @include('livewire.dashboard.dms.filters')

        </div>

        @include('livewire.dashboard.dms.recent-docs')

        @include('livewire.dashboard.dms.pdf-viewer')

        <div class="space-y-6 relative z-10">

            @include('livewire.dashboard.dms.pending-banner')

            <x-ui.modals.max-backdrop/>

            <div :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }">
                @include('livewire.dashboard.dms.table')
            </div>

        </div>
    </div>
</div>
