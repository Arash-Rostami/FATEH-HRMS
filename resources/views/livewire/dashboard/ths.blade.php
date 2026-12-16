<div
    class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade"
    dir="rtl"
    x-data="ths()"
    @keydown.escape.window="onEscape($event)"
>
    <div
        class="transition-all duration-300 max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title
            icon="support_agent"
            :title="match($activeTab) { 'rate' => 'تیکتینگ (ارزیابی)', 'log' => 'تیکتینگ (تاریخچه)', default => 'تیکتینگ' }"
            :count="$this->totalTickets"
        >
            <x-slot:actions>
                <div wire:key="ths-title-links" class="max-sm:hidden">
                    <x-ui.buttons.module-links :active="$activeTab" :tabs="[
                        ['id' => 'rate', 'icon' => 'star', 'label' => 'ارزیابی', 'condition' => (bool) $this->ticketToRate, 'click' => '$wire.switchTab(\'rate\')'],
                        ['id' => 'new', 'icon' => 'add_box', 'label' => 'تیکت جدید', 'condition' => ! $this->ticketToRate, 'click' => '$wire.switchTab(\'new\')'],
                        ['id' => 'log', 'icon' => 'history', 'label' => 'تاریخچه', 'click' => '$wire.switchTab(\'log\')'],
                    ]"/>
                </div>
                <x-ui.buttons.title-more guide="ths">
                    <x-slot:actions>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="notifications"
                                           title="راهنمای نشانگر اعلان" aria-label="راهنمای نشانگر اعلان"
                                           @click="$dispatch('open-modal', { name: 'ths-badge-legend' })"/>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="help"
                                           title="راهنمای ثبت و پیگیری تیکت" aria-label="راهنمای ثبت و پیگیری تیکت"
                                           @click="$dispatch('open-modal', { name: 'ths-legend' })"/>
                    </x-slot:actions>
                    <x-slot:menu>
                        <div wire:key="ths-menu-new" class="contents sm:hidden">
                            @if($this->ticketToRate)
                                <x-ui.modals.menu-row wire:key="ths-menu-rate" icon="star" label="ارزیابی" click="open = false; $wire.switchTab('rate')"/>
                            @else
                                <x-ui.modals.menu-row wire:key="ths-menu-add" icon="add" label="تیکت جدید" click="open = false; $wire.switchTab('new')"/>
                            @endif
                            <x-ui.modals.menu-row icon="history" label="تاریخچه" click="open = false; $wire.switchTab('log')"/>
                        </div>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'ths-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای ثبت و پیگیری تیکت" click="open = false; $dispatch('open-modal', { name: 'ths-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="ths-badge-legend"
            :items="array_values(array_filter([\App\Services\Menu\BadgeLegendCatalog::get('ths-controller'), \App\Services\Menu\BadgeLegendCatalog::get('ths-controller:nudge')]))"
        />

        <x-ui.modals.dialog name="ths-legend" title="راهنمای ثبت و پیگیری تیکت">
            @include('livewire.dashboard.ths.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        <div x-show="$wire.activeTab !== 'log'"
             class='py-4 px-4 md:px-6 min-h-[400px] relative index-10 overflow-x-auto rounded-2xl  bg-[var(--md-sys-color-surface)] shadow-sm'>
            <div x-show="$wire.activeTab === 'new' && !@js((bool) $this->ticketToRate)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="w-full">
                @include('livewire.dashboard.ths.create')
            </div>
            <div x-show="$wire.activeTab === 'rate' && @js((bool) $this->ticketToRate)"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="w-full">
                @include('livewire.dashboard.ths.rate')
            </div>
        </div>
        <div x-show="$wire.activeTab === 'log'"
             x-transition:enter="animate-fade"
             class="w-full">
            <x-ui.modals.max-backdrop/>
            <div>
                @if($activeTab === 'log')
                    <div wire:key="ths-log-panel" class="contents">
                        <div wire:key="ths-search-filters" class="contents">
                            <x-ui.forms.filters placeholder="جستجو در تیکت‌ها..." searchModel="ticketSearch"
                                                activeCondition='false'
                                                clearAction='this.$wire.set("ticketSearch", "")'
                                                :filters="false" :declutterHide="true"/>
                        </div>

                        <x-ui.tools-panel wire:key="ths-list-tools" icon="filter_list" title="نمایش تیکت‌ها" hint="وضعیت تیکت و فهرست‌های ویژه" class="mb-4">
                            <div wire:key="ths-filter-row" class="flex flex-wrap sm:flex-nowrap items-end gap-x-4 gap-y-3 p-4">
                                <div wire:key="ths-status-radio" class="w-full sm:w-80 sm:shrink-0">
                                    <x-ui.forms.radio label="وضعیت تیکت" name="statusFilter" wire:model.live="statusFilter"
                                                  :options="['all' => 'همه', 'open' => 'باز', 'in-progress' => 'در حال بررسی', 'closed' => 'بسته‌شده']"/>
                                </div>
                                <x-ui.buttons.toggle
                                    wire:click="toggleActionableFilter"
                                    :checked="$listFilter === 'actionable'"
                                    title="نیاز به اقدام من"
                                    name="listFilter"
                                />
                                @if($this->isHead)
                                    <div wire:key="ths-head-tools" class="contents">
                                        <x-ui.buttons.toggle
                                            wire:click="toggleDepartmentFilter"
                                            :checked="$listFilter === 'department'"
                                            title="تیکت‌های واحد من"
                                            name="deptFilter"
                                                />
                                    </div>
                                @endif
                            </div>
                        </x-ui.tools-panel>

                        @include('livewire.dashboard.ths.ticket-table', ['tickets' => $this->activeTickets])
                    </div>
                @endif
            </div>
        </div>
    </div>
    @include('livewire.dashboard.ths.modal')
</div>
