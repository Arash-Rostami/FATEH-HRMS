<div
    dir="rtl"
    class="animate-fade-page relative w-full max-w-[88rem] shell-wide mx-auto flex flex-col gap-4 h-auto"
    x-data="calendarView({ senderId: @js(auth()->id()), smsYear: @js($smsYear) })"
    @sms-sent.window="rememberSms($event.detail)"
    @calendar-nav.window="dayOnly = true"
    x-cloak
    @refresh-calendar.window="$wire.$refresh"
    @keydown.escape.window="onEscape($event)"
    @confirmation-confirmed.window="if (($event.detail || {}).method === 'deleteEvent') $wire.call('deleteEvent', $event.detail.params)">

    <x-ui.title icon="calendar_month" title="تقویم کاری" short="تقویم" :count="$this->holidayCount" countLabel="تعطیلی">
        <x-slot:actions>
            <x-ui.buttons.title-more guide="calendar">
            <x-slot:actions>
            <div class="flex items-center gap-2 flex-wrap justify-end">
                <x-ui.buttons.view-toggle module="calendar" state="view" :responsive="true" :modes="[
                    ['value' => 'month', 'icon' => 'calendar_month', 'title' => 'نمای ماهانه'],
                    ['value' => 'week', 'icon' => 'view_week', 'title' => 'نمای هفتگی'],
                    ['value' => 'day', 'icon' => 'calendar_today', 'title' => 'نمای روزانه'],
                ]"/>

                <button
                    type="button"
                    x-show="$wire.view === 'week'"
                    x-cloak
                    @click="$wire.set('hideFriday', !$wire.hideFriday, false)"
                    title="پنهان‌کردن جمعه"
                    :class="$wire.hideFriday ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-high)_60%,transparent)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)]'"
                    class="flex items-center justify-center w-9 h-9 rounded-xl transition-all duration-200"
                >
                    <span class="material-symbols-rounded text-[20px]">visibility_off</span>
                </button>

                <x-ui.buttons.legend icon="notifications" title="راهنمای نشانگر اعلان" @click="$dispatch('open-modal', { name: 'calendar-badge-legend' })"/>
                <x-ui.buttons.legend icon="help" title="راهنمای رویدادها" @click="$dispatch('open-modal', { name: 'calendar-legend' })"/>
            </div>
            </x-slot:actions>
            <x-slot:menu>
                @foreach(['month' => ['calendar_month', 'نمای ماهانه'], 'week' => ['view_week', 'نمای هفتگی'], 'day' => ['calendar_today', 'نمای روزانه']] as $mode => [$icon, $label])
                    @unless(tenantOff("calendar:{$mode}"))
                        <x-ui.modals.menu-row :icon="$icon" :label="$label" checked="$wire.view === '{{ $mode }}'" click="open = false; view = '{{ $mode }}'; $wire.toggleView('{{ $mode }}')"/>
                    @endunless
                @endforeach
                <div x-show="$wire.view === 'week'" x-cloak x-on:click.stop>
                    <x-ui.modals.menu-row icon="visibility_off" label="پنهان‌کردن جمعه" checked="$wire.hideFriday" click="$wire.set('hideFriday', !$wire.hideFriday, false)"/>
                </div>
                <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'calendar-badge-legend' })"/>
                <x-ui.modals.menu-row icon="help" label="راهنمای رویدادها" click="open = false; $dispatch('open-modal', { name: 'calendar-legend' })"/>
            </x-slot:menu>
            </x-ui.buttons.title-more>
        </x-slot:actions>
    </x-ui.title>

    <x-dashboard.modal.badge-legend
        name="calendar-badge-legend"
        :items="[\App\Services\Menu\BadgeLegendCatalog::get('shared-events'), \App\Services\Menu\BadgeLegendCatalog::get('special-days')]"
    />

    <x-ui.modals.dialog name="calendar-legend" title="راهنمای رویدادها">
        @include('livewire.dashboard.tab.calendar.legend')
    </x-ui.modals.dialog>

    @include('components.dashboard.header.focus-chip')

    <x-ui.modals.max-backdrop state="max" close="toggleMaximize()"/>

    <div
        x-show="$wire.view === 'month'"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }"
        class="w-full flex flex-col min-h-0 bg-[var(--md-sys-color-surface)] shadow-sm rounded-2xl overflow-hidden slide-up"
    >
        @if (in_array('month', $seen, true))
        <div wire:key="calendar-month-pane" class="contents">
        <div class="w-full grid grid-cols-1 md:grid-cols-[30%_1fr] items-stretch min-h-0 flex-1">
            <div class="max-md:contents flex flex-col border-b md:border-b-0 md:border-l border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent)] bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)] p-3 md:p-6 gap-6 min-h-0 h-auto">
                <button
                    wire:click="openCreateModal"
                    class="max-md:order-1 max-md:mx-4 max-md:mt-4 max-md:w-auto flex items-center justify-center gap-3 bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] w-full py-2.5 md:py-3.5 rounded-xl md:rounded-2xl shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] hover:shadow-[0_8px_24px_color-mix(in_srgb,var(--md-sys-color-primary)_60%,transparent)] transition-all duration-200 active:scale-[0.98] group shrink-0"
                >
                    <span class="material-symbols-rounded text-2xl group-hover:rotate-90 transition-transform duration-300">add</span>
                    <span class="font-bold text-base">رویداد جدید</span>
                </button>

                <div :class="dayOnly ? '' : 'max-md:hidden'" class="max-md:order-3 max-md:mx-4 max-md:mb-4 min-h-0 flex-1 overflow-y-auto scrollbar-hover-reveal rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                    @include('livewire.dashboard.tab.calendar.events', ['pane' => 'month'])
                </div>
            </div>

            <div class="max-md:order-2 min-h-0 overflow-y-auto scrollbar-hover-reveal p-4 md:p-6 bg-[color-mix(in_srgb,var(--md-sys-color-surface)_40%,transparent)]">
                @include('livewire.dashboard.tab.calendar.view-header')
                <div class="hidden md:block">
                    @include('livewire.dashboard.tab.calendar.month')
                </div>
                <div class="md:hidden">
                    @include('livewire.dashboard.tab.calendar.mobile-list', ['scope' => 'month', 'hideEmpty' => true])
                </div>
            </div>
        </div>
        </div>
        @else
        <div wire:key="calendar-month-pane-skeleton" class="contents">
            <x-ui.loaders.skeleton.bar width="w-full" height="h-[24rem]" class="!rounded-xl"/>
        </div>
        @endif
    </div>

    <div
        x-show="$wire.view === 'week'"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }"
        class="w-full flex flex-col min-h-0 bg-[var(--md-sys-color-surface)] shadow-sm rounded-2xl overflow-hidden slide-up"
    >
        @if (in_array('week', $seen, true))
        <div wire:key="calendar-week-pane" class="contents">
        @include('livewire.dashboard.tab.calendar.view-header')

        <div class="hidden md:block min-h-0 overflow-y-auto scrollbar-hover-reveal p-4 md:p-6 bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)]" :class="max ? 'h-[calc(100svh-12rem)]' : 'h-[calc(100svh-19rem)]'">
            @include('livewire.dashboard.tab.calendar.week')
        </div>
        <div class="md:hidden p-4 bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)]">
            @include('livewire.dashboard.tab.calendar.mobile-list', ['scope' => 'week'])
            <div wire:key="calendar-week-day-panel" x-show="dayOnly" x-cloak class="mt-2 rounded-2xl bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)] shadow-sm">
                @include('livewire.dashboard.tab.calendar.events', ['pane' => 'week'])
            </div>
        </div>
        </div>
        @else
        <div wire:key="calendar-week-pane-skeleton" class="contents">
            <x-ui.loaders.skeleton.bar width="w-full" height="h-[24rem]" class="!rounded-xl"/>
        </div>
        @endif
    </div>

    <div
        x-show="$wire.view === 'day'"
        x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-4"
        x-transition:enter-end="opacity-100 translate-y-0"
        :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }"
        class="w-full flex flex-col min-h-0 bg-[var(--md-sys-color-surface)] shadow-sm rounded-2xl overflow-hidden slide-up"
    >
        @if (in_array('day', $seen, true))
        <div wire:key="calendar-day-pane" class="contents">
        @include('livewire.dashboard.tab.calendar.view-header')

        <div class="hidden md:block min-h-0 overflow-y-auto scrollbar-hover-reveal p-4 md:p-6 bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)]" :class="max ? 'h-[calc(100svh-12rem)]' : 'h-[calc(100svh-19rem)]'">
            @include('livewire.dashboard.tab.calendar.day')
        </div>
        <div class="md:hidden p-4 bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)]">
            @include('livewire.dashboard.tab.calendar.events', ['pane' => 'day'])
        </div>
        </div>
        @else
        <div wire:key="calendar-day-pane-skeleton" class="contents">
            <x-ui.loaders.skeleton.bar width="w-full" height="h-[24rem]" class="!rounded-xl"/>
        </div>
        @endif
    </div>

    @include('livewire.dashboard.tab.calendar.create')
    @include('livewire.dashboard.tab.calendar.share')
    <x-ui.modals.sms scope="calendar" :templates="$this->smsTemplates" />
</div>
