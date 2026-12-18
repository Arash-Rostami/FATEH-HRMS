<div class="animate-fade-page w-full max-w-[88rem] shell-wide mx-auto flex flex-col gap-4"
     x-data="status(@js($view), @js(session('status_view_mode') === 'chart' && ! tenantOff('status:chart')))"
     x-on:keydown.escape.window="openId = null"
     wire:ignore.self>

    <div dir="rtl">
        <x-ui.title
            icon="badge"
            title="وضعیت همکاران" short="همکاران"
            :count="array_sum($this->stats)"
            countLabel="نفر">
            <x-slot:actions>
                <x-ui.buttons.title-more guide="status">
                <x-slot:actions>
                <x-ui.buttons.view-toggle module="status" :modes="[
                    ['value' => 'grid', 'icon' => 'grid_view', 'title' => 'نمای کارتی'],
                    ['value' => 'chart', 'icon' => 'account_tree', 'title' => 'نمای ساختار سازمانی'],
                ]"/>

                @if(count($this->todaysOccasions))
                    <button
                        type="button"
                        x-on:click="$refs.occasions?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        title="مشاهده مناسبت‌های امروز"
                        class="flex items-center gap-1 px-2.5 h-8 rounded-lg text-[11px] font-bold bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)] hover:brightness-95 transition-all animate-pulse-slow"
                    >
                        <span class="material-symbols-rounded text-sm">celebration</span>
                        {{ count($this->todaysOccasions) }}
                    </button>
                @endif
                <button
                    type="button"
                    @click="$dispatch('open-modal', { name: 'status-skill-legend' })"
                    title="راهنمای وضعیت و ساختار سازمانی"
                    class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                >
                    <span class="material-symbols-rounded text-lg">help</span>
                </button>
                </x-slot:actions>
                <x-slot:menu>
                    @unless(tenantOff('status:grid') || tenantOff('status:chart'))
                        <div class="max-md:hidden">
                            <div x-on:click.stop>
                                <x-ui.modals.menu-row icon="grid_view" label="نمای کارتی" role="menuitemradio" checked="view === 'grid'" click="if (view !== 'grid') { view = 'grid'; $wire.toggleView('grid') }"/>
                                <x-ui.modals.menu-row icon="account_tree" label="نمای ساختار سازمانی" role="menuitemradio" checked="view === 'chart'" click="if (view !== 'chart') { view = 'chart'; $wire.toggleView('chart') }"/>
                            </div>
                        </div>
                    @endunless
                    @if(count($this->todaysOccasions))
                        <x-ui.modals.menu-row wire:key="status-menu-occasions" icon="celebration" label="مناسبت‌های امروز" click="open = false; document.getElementById('todays-occasions')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"/>
                    @endif
                    <x-ui.modals.menu-row icon="help" label="راهنمای وضعیت و ساختار سازمانی" click="open = false; $dispatch('open-modal', { name: 'status-skill-legend' })"/>
                </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>
    </div>

    <x-ui.modals.dialog name="status-skill-legend" title="راهنمای وضعیت و ساختار سازمانی">
        @include('livewire.dashboard.tab.status.legend')
    </x-ui.modals.dialog>

    @include('livewire.dashboard.tab.status.occasions')

    @include('livewire.dashboard.tab.status.filters')

    <div x-show="view === 'grid'"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="w-full">
        @if($view !== 'grid')
            <div wire:key="status-grid-skeleton" wire:loading.grid.delay wire:target="toggleView" class="hidden grid-cols-1 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 2xl:grid-cols-8 gap-4" role="status" aria-label="در حال بارگذاری وضعیت همکاران">
                @for($i = 0; $i < 8; $i++)
                    <x-ui.loaders.skeleton.avatar-row :lines="2" class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm py-4"/>
                @endfor
            </div>
        @endif

        @if($view === 'grid')
            <div wire:key="status-grid-content" class="contents">
                @include('livewire.dashboard.tab.status.grid')
            </div>
        @endif
    </div>

    @unless(tenantOff('status:chart'))
        <div wire:key="status-view-chart"
             x-show="view === 'chart'"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="w-full max-md:hidden">
            <div wire:key="status-chart-spinner" wire:loading.flex.delay wire:target="toggleView" class="hidden items-center justify-center py-24">
                <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
            </div>

            @if($view === 'chart')
                <div wire:key="status-chart-content" class="contents">
                    @include('livewire.dashboard.tab.status.chart')
                </div>
            @endif
        </div>
    @endunless

    @include('livewire.dashboard.tab.status.about-me')

    @include('livewire.dashboard.tab.status.sms-modal')
</div>