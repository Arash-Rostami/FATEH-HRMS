@php
    $report = $this->report();
    [$windowStart, $windowEnd] = $presenter->windowBounds($report['window']);
@endphp

<div dir="rtl" x-data="tasksheet(@js($readOnly))" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper flex flex-col gap-4 print:gap-3">
        <x-ui.title icon="assignment_turned_in" title="تسک‌شیت">
            <x-slot:actions>
                @unless($readOnly)
                    <x-ui.buttons.module-links :tabs="[
                        ['id' => 'tasks', 'label' => 'برد وظایف', 'icon' => 'dashboard', 'condition' => !tenantOff('taskboard'), 'route' => route('tasks')],
                        ['id' => 'projects', 'label' => 'پروژه‌ها', 'icon' => 'workspaces', 'condition' => !tenantOff('projects'), 'route' => route('projects')],
                    ]"/>

                    <div class="hidden md:flex items-center gap-2 print:hidden">
                        <x-ui.hover-popover width="w-72" alignment="top-full left-0 mt-2 origin-top-left">
                            <x-slot:trigger>
                                <x-ui.buttons.form variant="tonal" size="icon" icon="forward_to_inbox" title="اشتراک‌گذاری گزارش" aria-label="اشتراک‌گذاری گزارش"/>
                            </x-slot:trigger>

                            <x-slot:body>
                                <div class="p-3 flex flex-col gap-3">
                                    @include('livewire.dashboard.tasksheet.share-fields', ['sfx' => 'Pop'])
<x-ui.buttons.form wire:click="shareWithManager" @click="open = false" loading="shareWithManager">ارسال</x-ui.buttons.form>
                                </div>
                            </x-slot:body>
                        </x-ui.hover-popover>
                    </div>
                @endunless

                <x-ui.buttons.title-more guide="tasksheet">
                    <x-slot:actions>
                        @unless($readOnly)
                            <div class="hidden md:flex items-center gap-2 print:hidden">
                                <x-ui.buttons.form wire:click="export" wire:loading.attr="disabled" wire:target="export" variant="tonal" size="icon" icon="download" title="خروجی اکسل"/>
                                <x-ui.buttons.form type="button" variant="tonal" size="icon" icon="print" title="چاپ گزارش"
                                                    x-on:click="printExpandAll()"/>
                            </div>
                        @endunless

                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'tasksheet-badge-legend' })"
                            title="راهنمای نشانگر اعلان"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">notifications</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'tasksheet-legend' })"
                            title="راهنمای تسک‌شیت"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
                    </x-slot:actions>
                    <x-slot:menu>
                        @unless($readOnly)
                            <div wire:key="tasksheet-menu-links" class="hidden" data-declutter-menu-links>
                                @unless(tenantOff('taskboard'))
                                    <x-ui.modals.menu-row icon="dashboard" label="برد وظایف" :href="route('tasks')" wire:navigate/>
                                @endunless
                                @unless(tenantOff('projects'))
                                    <x-ui.modals.menu-row icon="workspaces" label="پروژه‌ها" :href="route('projects')" wire:navigate/>
                                @endunless
                            </div>
                            <x-ui.modals.menu-row icon="download" label="خروجی اکسل" click="open = false; $wire.export()"/>
                            <x-ui.modals.menu-row icon="print" label="چاپ گزارش" click="open = false; printExpandAll()"/>
                            <x-ui.modals.menu-row icon="forward_to_inbox" label="اشتراک‌گذاری گزارش" click="open = false; $wire.set('isShareOpen', true)"/>
                        @endunless
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'tasksheet-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای تسک‌شیت" click="open = false; $dispatch('open-modal', { name: 'tasksheet-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="tasksheet-badge-legend"
            :items="[\App\Services\Menu\BadgeLegendCatalog::get('tasksheet-controller')]"
        />

        @unless($readOnly)
            <x-ui.modals.action wire:model="isShareOpen" wire:key="tasksheet-share-modal" title="اشتراک‌گذاری گزارش"
                                content-class="modal-docked" action="shareWithManager" confirm-text="ارسال" cancel-text="انصراف">
                <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 flex flex-col gap-3" dir="rtl">
                    @include('livewire.dashboard.tasksheet.share-fields', ['sfx' => 'Modal'])
                </div>
            </x-ui.modals.action>
        @endunless

        <x-ui.modals.dialog name="tasksheet-legend" title="راهنمای تسک‌شیت">
            @include('livewire.dashboard.tasksheet.legend')
        </x-ui.modals.dialog>

        <p class="text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">گزارش کار {{ $this->subject->name }} از برد وظایف و پروژه‌ها؛ شامل کارهای انجام‌شده و کارهای در حال پیگیری.</p>
        @include('livewire.dashboard.tasksheet.header', ['report' => $report, 'presenter' => $presenter, 'windowStart' => $windowStart, 'windowEnd' => $windowEnd])
        <div class="flex flex-col gap-4 print:gap-3 transition-opacity" wire:loading.class="opacity-60 pointer-events-none" wire:target="setPreset,setCustomRange,toggleBaselineWindow">
            @include('livewire.dashboard.tasksheet.scorecard', ['report' => $report, 'presenter' => $presenter, 'windowStart' => $windowStart, 'windowEnd' => $windowEnd])
            @include('livewire.dashboard.tasksheet.highlights', ['report' => $report])
            @include('livewire.dashboard.tasksheet.projects-accordion', ['report' => $report, 'presenter' => $presenter])
            @include('livewire.dashboard.tasksheet.standalone-accordion', ['report' => $report, 'presenter' => $presenter])
            @include('livewire.dashboard.tasksheet.activity-accordion')
        </div>
    </div>
</div>
