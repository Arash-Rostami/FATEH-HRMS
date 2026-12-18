@use('App\Models\AiReport')
@use('App\Services\Menu\BadgeLegendCatalog')
@php
    $report = $this->report;
    $owner = $report !== null && $report->isOwnedBy(auth()->user());
    $limits = $presenter->limits();
    $switchTargets = "toggleView,switchTab('table'),switchTab('report'),switchTab('compose')";
@endphp

<div dir="rtl" x-on:confirmation-confirmed.window="{{ confirmDialogListener(['delete' => false]) }}"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page print:overflow-visible print:h-auto print:p-0">
    <div class="max-w-[88rem] mx-auto page-wrapper flex flex-col gap-4 print:gap-3">

        <div class="print:hidden">
        <x-ui.title icon="auto_awesome" :ai="true" title="گزارش‌ساز" :count="$this->total" countLabel="گزارش">
            <x-slot:actions>
                <x-ui.buttons.module-links :active="$activeTab" :tabs="[
                    ['id' => 'report', 'icon' => 'edit_note', 'label' => 'گزارش و فرم', 'condition' => $activeTab !== 'compose', 'click' => '$wire.switchTab(\'report\')'],
                    ['id' => 'table', 'icon' => 'history', 'label' => 'تاریخچه', 'condition' => $activeTab !== 'compose', 'click' => '$wire.switchTab(\'table\')'],
                    ['id' => 'knowledge', 'icon' => 'menu_book', 'label' => 'کتابخانه (گزارشات)', 'condition' => !tenantOff('knowledge'), 'route' => route('knowledge')],
                ]"/>
                <x-ui.buttons.title-more guide="ai-report">
                <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.buttons.view-toggle
                        responsive
                        state="$wire.activeTab"
                        action="toggleView"
                        :modes="[
                            ['value' => 'compose', 'icon' => 'edit_note', 'title' => 'فشرده'],
                            ['value' => 'report', 'match' => ['report', 'table'], 'icon' => 'table_rows', 'title' => 'کلاسیک'],
                        ]"
                    />

                    @if($report !== null)
                        <x-ui.buttons.form wire:key="ai-report-new-button" type="button" variant="tonal" size="sm-icon" icon="add" title="گزارش جدید"
                                            aria-label="گزارش جدید" wire:click="close"
                                            x-on:click="$dispatch('ai-report-open')"/>
                    @endif

                    @if($report !== null && $activeTab !== 'table' && $presenter->canShare($report))
                        <x-ui.buttons.form wire:key="ai-report-share-button" type="button" variant="tonal" size="sm-icon" icon="forward_to_inbox"
                                           title="اشتراک‌گذاری با همکاران" aria-label="اشتراک‌گذاری با همکاران"
                                           wire:click="openShare"/>
                    @endif

                    @if($report !== null && $activeTab !== 'table' && $report->status === AiReport::STATUS_READY)
                        <x-ui.buttons.form wire:key="ai-report-print-button" type="button" variant="tonal" size="sm-icon" icon="print" title="چاپ یا ذخیره PDF"
                                            aria-label="چاپ یا ذخیره PDF" x-on:click="window.print()"/>
                        <x-ui.buttons.form wire:key="ai-report-copy-button" type="button" variant="tonal" size="sm-icon" icon="content_copy"
                                           title="رونوشت متن و ارقام" aria-label="رونوشت متن و ارقام" class="print:hidden"
                                           x-data="aiReportCopy" data-toast="متن و ارقام گزارش رونوشت شد."
                                           x-on:click="copy()"/>
                    @endif

                    <x-ui.buttons.form type="button" variant="tonal" size="sm-icon" icon="notifications" title="راهنمای نشانگر اعلان" aria-label="راهنمای نشانگر اعلان"
 @click="$dispatch('open-modal', { name: 'ai-report-badge-legend' })"/>
                    <x-ui.buttons.form type="button" variant="tonal" size="sm-icon" icon="help" title="راهنمای گزارش‌ساز" aria-label="راهنمای گزارش‌ساز"
 @click="$dispatch('open-modal', { name: 'ai-report-legend' })"/>
                </div>
                </x-slot:actions>
                <x-slot:menu>
                    <div x-on:click.stop>
                        <x-ui.modals.menu-row icon="edit_note" label="نمای فشرده" role="menuitemradio" checked="$wire.activeTab === 'compose'" click="if ($wire.activeTab !== 'compose') { $wire.activeTab = 'compose'; $wire.toggleView('compose') }"/>
                        <x-ui.modals.menu-row icon="table_rows" label="نمای کلاسیک" role="menuitemradio" checked="$wire.activeTab !== 'compose'" click="if ($wire.activeTab === 'compose') { $wire.activeTab = 'report'; $wire.toggleView('report') }"/>
                    </div>
                    <div wire:key="ai-report-menu-links" class="hidden" data-declutter-menu-links>
                        @if($activeTab === 'table')
                            <x-ui.modals.menu-row wire:key="ai-report-menu-report" icon="edit_note" label="گزارش و فرم" click="open = false; $wire.switchTab('report')"/>
                        @endif
                        @if($activeTab === 'report')
                            <x-ui.modals.menu-row wire:key="ai-report-menu-table" icon="history" label="تاریخچه" click="open = false; $wire.switchTab('table')"/>
                        @endif
                        @if(!tenantOff('knowledge'))
                            <x-ui.modals.menu-row wire:key="ai-report-menu-knowledge" icon="menu_book" label="کتابخانه (گزارشات)" :href="route('knowledge')" wire:navigate/>
                        @endif
                    </div>
                    @if($report !== null)
                        <x-ui.modals.menu-row wire:key="ai-report-menu-new" icon="add" label="گزارش جدید" click="open = false; $wire.close(); $dispatch('ai-report-open')"/>
                    @endif
                    @if($report !== null && $activeTab !== 'table' && $presenter->canShare($report))
                        <x-ui.modals.menu-row wire:key="ai-report-menu-share" icon="forward_to_inbox" label="اشتراک‌گذاری با همکاران" click="open = false; $wire.openShare()"/>
                    @endif
                    @if($report !== null && $activeTab !== 'table' && $report->status === AiReport::STATUS_READY)
                        <x-ui.modals.menu-row wire:key="ai-report-menu-print" icon="print" label="چاپ یا ذخیره PDF" click="open = false; window.print()"/>
                        <div wire:key="ai-report-menu-copy" x-data="aiReportCopy" data-toast="متن و ارقام گزارش رونوشت شد.">
                            <x-ui.modals.menu-row icon="content_copy" label="رونوشت متن و ارقام" click="open = false; copy()"/>
                        </div>
                    @endif
                    <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'ai-report-badge-legend' })"/>
                    <x-ui.modals.menu-row icon="help" label="راهنمای گزارش‌ساز" click="open = false; $dispatch('open-modal', { name: 'ai-report-legend' })"/>
                </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>
        </div>

        <x-dashboard.modal.badge-legend
            name="ai-report-badge-legend"
            :items="array_values(array_filter([BadgeLegendCatalog::get('ai-report-controller'), BadgeLegendCatalog::get('ai-report-controller:nudge')]))"
        />

        <x-ui.modals.dialog name="ai-report-legend" title="راهنمای گزارش‌ساز">
            @include('livewire.dashboard.ai-report.legend')
        </x-ui.modals.dialog>

        @if($report !== null && $presenter->canShare($report))
            <div wire:key="ai-report-share-dialog" class="contents">
                <x-ui.modals.action wire:model="shareOpen" title="اشتراک‌گذاری با همکاران" action="share"
                                    content-class="modal-docked" confirm-text="ارسال" cancel-text="انصراف">
                    <div wire:key="ai-report-share-picker" class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 flex flex-col gap-3" dir="rtl">
                        @if($shareOpen)
                            <div wire:key="ai-report-share-members" class="contents">
                                <x-dashboard.member-picker model="shareRecipients" :candidates="$this->recipientCandidates" mode="multi" bulk :limit="config('ai.report.max_recipients')" :dept-options="$this->deptOptions"/>
                            </div>
                        @endif
                        <p class="text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">تا {{ $limits['recipients'] }} همکار را انتخاب کنید و «ارسال» را بزنید. این کار گزارش را هم ذخیره می‌کند. برای برداشتن دسترسی یک همکار، تیک کنار نام او را بردارید و دوباره «ارسال» را بزنید. برای پایان اشتراک، همهٔ تیک‌ها را بردارید و «ارسال» را بزنید. دسترسی مالک و مدیران دارای مجوز برقرار می‌ماند.</p>
                        <p class="text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">برای تغییر عنوان، ویرایش دستی یا بازگشت به نسخهٔ قبل، ابتدا دسترسی گیرندگان را بردارید. اصلاح با هوش مصنوعی یک گزارش تازه و خصوصی برای شما می‌سازد.</p>
                    </div>
                </x-ui.modals.action>
            </div>
        @endif

        @if($report !== null && $owner && $presenter->canRevert($report))
            <div wire:key="ai-report-block-editor-dialog" class="contents">
                <x-ui.modals.action wire:model="blockEditorOpen" title="ویرایش دستی بخش" action="saveBlock"
                                    content-class="modal-docked" confirm-text="ذخیرهٔ بخش" cancel-text="انصراف">
                    <div class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6" dir="rtl">
                        @include('livewire.dashboard.ai-report.block-editor')
                    </div>
                </x-ui.modals.action>
            </div>
        @endif

        @if($activeTab !== 'compose')
            <div wire:key="ai-report-view-tabs" class="contents">
                @if($activeTab === 'table')
                    <div wire:key="ai-report-view-table" x-data="aiReportTable" wire:loading.remove wire:target="{{ $switchTargets }}" class="flex flex-col gap-3 print:hidden">
                        @include('livewire.dashboard.ai-report.table')
                    </div>
                @else
                    <div wire:key="ai-report-view-report" wire:loading.remove wire:target="{{ $switchTargets }}" class="flex flex-col gap-4 min-w-0 print:w-full print:max-w-none">
                        @include('livewire.dashboard.ai-report.viewer', ['report' => $report, 'owner' => $owner])

                        @unless($readOnly)
                            @include('livewire.dashboard.ai-report.composer', ['report' => $report, 'owner' => $owner])
                        @endunless
                    </div>
                @endif

                @if($this->hasGenerating && ($activeTab === 'table' || $report === null || $report->status !== AiReport::STATUS_GENERATING))
                    <div wire:key="ai-report-table-poll-anchor" wire:poll.visible.{{ config('ai.report.poll_seconds') }}s="pollList" class="sticky bottom-0 h-px pointer-events-none"></div>
                @endif
            </div>
        @else
            <div wire:key="ai-report-view-compose" wire:loading.remove wire:target="{{ $switchTargets }}" class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                <div class="flex flex-col gap-4 min-w-0 print:w-full print:max-w-none">
                    @include('livewire.dashboard.ai-report.viewer', ['report' => $report, 'owner' => $owner])

                    @unless($readOnly)
                        @include('livewire.dashboard.ai-report.composer', ['report' => $report, 'owner' => $owner])
                    @endunless
                </div>

                @unless($readOnly)
                    @if($this->hasGenerating && ($report === null || $report->status !== AiReport::STATUS_GENERATING))
                        <aside wire:key="ai-report-list-polling"
                               class="max-lg:order-first flex flex-col gap-2 lg:sticky lg:top-4 p-3 rounded-2xl bg-[var(--md-sys-color-surface)] print:hidden shadow-sm">
                            @include('livewire.dashboard.ai-report.list')
                            <div wire:key="ai-report-list-poll-anchor" wire:poll.visible.{{ config('ai.report.poll_seconds') }}s="pollList" class="sticky bottom-0 h-px pointer-events-none"></div>
                        </aside>
                    @else
                        <aside wire:key="ai-report-list-idle"
                               class="max-lg:order-first flex flex-col gap-2 lg:sticky lg:top-4 p-3 rounded-2xl bg-[var(--md-sys-color-surface)] print:hidden shadow-sm">
                            @include('livewire.dashboard.ai-report.list')
                        </aside>
                    @endif
                @endunless
            </div>
        @endif

        <div wire:key="ai-report-switch-skeleton" class="print:hidden">
            <div wire:loading.flex wire:target="switchTab('table')" class="flex-col gap-3" role="status" aria-label="در حال بارگذاری تاریخچه">
                <div class="flex flex-wrap gap-2">
                    @for($i = 0; $i < 4; $i++)
                        <x-ui.loaders.skeleton.bar width="w-20" height="h-9" @class(['!rounded-xl', 'max-md:hidden' => $i > 1])/>
                    @endfor
                </div>
                <div class="md:hidden">
                    <x-ui.loaders.skeleton.table-stripe :columns="2" :rows="5"/>
                </div>
                <div class="hidden md:block">
                    <x-ui.loaders.skeleton.table-stripe :columns="6" :rows="6"/>
                </div>
            </div>
            <div wire:loading.flex wire:target="switchTab('report')" class="flex-col gap-4" role="status" aria-label="در حال بارگذاری گزارش">
                <x-ui.loaders.skeleton.report/>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl max-md:hidden"/>
                </div>
            </div>
            <div wire:loading.flex wire:target="switchTab('compose')" class="flex-col" role="status" aria-label="در حال بارگذاری نمای فشرده">
                <div class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                    <div class="max-lg:order-2 flex flex-col gap-4">
                        <x-ui.loaders.skeleton.report/>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
                            <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl max-md:hidden"/>
                        </div>
                    </div>
                    <div class="max-lg:order-first flex flex-col gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm">
                        @for($i = 0; $i < 4; $i++)
                            <x-ui.loaders.skeleton.bar width="w-full" height="h-10" @class(['!rounded-xl', 'max-md:hidden' => $i > 2])/>
                        @endfor
                    </div>
                </div>
            </div>
            <div wire:loading.flex wire:target="toggleView" class="flex-col gap-4" role="status" aria-label="در حال بارگذاری">
                @if($activeTab === 'compose')
                    <x-ui.loaders.skeleton.report/>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl max-md:hidden"/>
                    </div>
                @else
                    <div class="grid grid-cols-1 lg:grid-cols-[1fr_minmax(240px,300px)] gap-4 items-start">
                        <div class="max-lg:order-2 flex flex-col gap-4">
                            <x-ui.loaders.skeleton.report/>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
                                <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl max-md:hidden"/>
                            </div>
                        </div>
                        <div class="max-lg:order-first flex flex-col gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm">
                            @for($i = 0; $i < 4; $i++)
                                <x-ui.loaders.skeleton.bar width="w-full" height="h-10" @class(['!rounded-xl', 'max-md:hidden' => $i > 2])/>
                            @endfor
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
