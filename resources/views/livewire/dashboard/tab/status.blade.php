<div class="animate-fade w-full max-w-[88rem] mx-auto flex flex-col gap-4"
     x-data="status(@js($view))"
     x-on:keydown.escape.window="openId = null"
     wire:ignore.self>

    <div dir="rtl">
        <x-ui.title
            icon="badge"
            title="وضعیت همکاران"
            :count="array_sum($this->stats)"
            countLabel="نفر">
            <x-slot:actions>
                <x-ui.buttons.title-more guide="status">
                <x-slot:actions>
                <x-ui.buttons.view-toggle module="status" responsive :modes="[
                    ['value' => 'grid', 'icon' => 'grid_view', 'title' => 'نمای کارتی'],
                    ['value' => 'chart', 'icon' => 'account_tree', 'title' => 'نمای ساختار سازمانی'],
                    ['value' => 'appreciations', 'icon' => 'leaderboard', 'title' => 'تابلوی قدردانی'],
                ]"/>

                @unless(tenantOff('status:appreciations'))
                    <x-ui.buttons.form wire:click="startAppreciation" icon="volunteer_activism" variant="tonal" size="sm">
                        ارسال قدردانی
                    </x-ui.buttons.form>
                @endunless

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

    <div x-show="view !== 'appreciations'">
        @include('livewire.dashboard.tab.status.filters')
    </div>

    @unless(tenantOff('status:appreciations'))
        <div x-show="view === 'appreciations'" x-cloak wire:key="status-appreciation-board">
            @if($view === 'appreciations')
                @include('livewire.dashboard.tab.status.appreciation-board')
            @endif
        </div>
    @endunless

    <div x-show="view === 'grid'"
         x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="w-full">
        @include('livewire.dashboard.tab.status.grid')
    </div>

    @unless(tenantOff('status:chart'))
        <div wire:key="status-view-chart"
             x-show="view === 'chart'"
             x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="w-full">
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

    @unless(tenantOff('status:appreciations'))
        <div wire:key="status-appreciation-composer" class="contents">
            @include('livewire.dashboard.tab.status.appreciation-composer')
        </div>
    @endunless

    @include('livewire.dashboard.tab.status.sms-modal')
</div>