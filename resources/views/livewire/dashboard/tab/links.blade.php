<div
        x-data="links"
        @keydown.window="handleHotkey($event)"
        class="animate-fade-page w-full max-w-[88rem] shell-wide mx-auto relative space-y-6"
        dir="rtl">

    <x-ui.title icon="open_in_new" title="لینک‌های سازمان" short="لینک‌ها" :count="$this->totalLinks" countLabel="لینک">
        <x-slot:actions>
            <x-ui.buttons.title-more guide="links">
            <x-slot:actions>
            <x-ui.buttons.view-toggle module="links" :modes="$linkPresenter->viewModes()" />
            <x-ui.buttons.legend icon="help" title="راهنمای لینک‌ها" @click="$dispatch('open-modal', { name: 'links-legend' })"/>
            </x-slot:actions>
            <x-slot:menu>
                @unless(tenantOff('links:rail') || tenantOff('links:launch'))
                    <div x-on:click.stop>
                        <x-ui.modals.menu-row icon="view_carousel" label="نمای ریلی" role="menuitemradio" checked="view === 'rail'" click="if (view !== 'rail') { view = 'rail'; $wire.toggleView('rail') }"/>
                        <x-ui.modals.menu-row icon="apps" label="نمای شبکه‌ای" role="menuitemradio" checked="view === 'launch'" click="if (view !== 'launch') { view = 'launch'; $wire.toggleView('launch') }"/>
                    </div>
                @endunless
                <x-ui.modals.menu-row icon="help" label="راهنمای لینک‌ها" click="open = false; $dispatch('open-modal', { name: 'links-legend' })"/>
            </x-slot:menu>
            </x-ui.buttons.title-more>
        </x-slot:actions>
    </x-ui.title>

    <x-ui.modals.dialog name="links-legend" title="راهنمای لینک‌ها">
        @include('livewire.dashboard.tab.links.legend')
    </x-ui.modals.dialog>

    @include('livewire.dashboard.tab.links.filters')

    <div x-show="view === 'rail'" x-cloak class="space-y-6">
        @include('livewire.dashboard.tab.links.smart')

        <div class="md:hidden">
            <x-ui.buttons.tab-selector :tabs="$linkPresenter->sectionTabs()" />
        </div>
    </div>

    @island(name: 'links', always: true)
    @php
        $linkPresenter = new \App\Livewire\Dashboard\Tab\Presentation\LinkPresenter();
    @endphp

    @include('components.dashboard.header.focus-chip')

    <div x-show="view === 'rail'" x-cloak class="space-y-6">
        <div :class="{ 'max-md:hidden': mobileSection !== 'internal' }">
            @include('livewire.dashboard.tab.links.internal')
        </div>

        <div :class="{ 'max-md:hidden': mobileSection !== 'external' }">
            @include('livewire.dashboard.tab.links.external')
        </div>
    </div>

    <div x-show="view === 'launch'" x-cloak>
        @include('livewire.dashboard.tab.links.launch')
    </div>
    @endisland

</div>
