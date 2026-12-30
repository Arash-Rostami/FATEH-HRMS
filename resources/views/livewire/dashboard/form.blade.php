@use('App\Services\Menu\BadgeLegendCatalog')

<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        @php($rows = match($tab) { 'mine' => $this->submissions, 'waiting' => $this->waiting, default => $this->forms })
        @php($count = $rows->count() > $perPage ? $perPage . '+' : $rows->count())
        <x-ui.title icon="fact_check" :count="$count" :title="match($tab) { 'mine' => 'گزارش‌های من', 'waiting' => 'در انتظار من', default => 'فرم‌ساز' }">
            <x-slot:actions>
                <x-ui.buttons.module-links :active="$tab" :tabs="[
                    ['id' => 'forms', 'icon' => 'fact_check', 'label' => 'فرم‌ها', 'click' => '$wire.switchTab(\'forms\')'],
                    ['id' => 'mine', 'icon' => 'history', 'label' => 'گزارش‌های من', 'click' => '$wire.switchTab(\'mine\')'],
                    ['id' => 'waiting', 'icon' => 'pending_actions', 'label' => 'در انتظار من', 'click' => '$wire.switchTab(\'waiting\')'],
                ]"/>
                <x-ui.buttons.title-more>
                    <x-slot:actions>
                        <x-ui.buttons.legend icon="notifications" title="راهنمای نشانگر اعلان" @click="$dispatch('open-modal', { name: 'form-badge-legend' })"/>
                        <x-ui.buttons.legend icon="help" title="راهنمای فرم‌ساز" @click="$dispatch('open-modal', { name: 'form-legend' })"/>
                    </x-slot:actions>
                    <x-slot:menu>
                        <div wire:key="form-menu-links" class="hidden" data-declutter-menu-links>
                            @if($tab !== 'forms')
                                <x-ui.modals.menu-row wire:key="form-menu-forms" icon="fact_check" label="فرم‌ها" click="open = false; $wire.switchTab('forms')"/>
                            @endif
                            @if($tab !== 'mine')
                                <x-ui.modals.menu-row wire:key="form-menu-mine" icon="history" label="گزارش‌های من" click="open = false; $wire.switchTab('mine')"/>
                            @endif
                            @if($tab !== 'waiting')
                                <x-ui.modals.menu-row wire:key="form-menu-waiting" icon="pending_actions" label="در انتظار من" click="open = false; $wire.switchTab('waiting')"/>
                            @endif
                        </div>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'form-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای فرم‌ساز" click="open = false; $dispatch('open-modal', { name: 'form-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="form-badge-legend"
            :items="array_values(array_filter([BadgeLegendCatalog::get('forms-controller'), BadgeLegendCatalog::get('forms-controller:nudge')]))"
        />

        <x-ui.modals.dialog name="form-legend" title="راهنمای فرم‌ساز">
            @include('livewire.dashboard.form.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        @php($shown = ($formId || $submissionId) && !$listing)
        <div class="flex flex-col md:flex-row gap-4" x-data="{ busy: 0 }" x-on:attach-busy.window="busy = Math.max(0, busy + ($event.detail.busy ? 1 : -1))">
            <aside @class(['w-full md:w-80 shrink-0', 'max-md:hidden' => $shown]) x-bind:inert="busy > 0" wire:loading.class="max-md:hidden" wire:target="openForm,openSubmission">
                @include('livewire.dashboard.form.list')
            </aside>

            <main @class(['flex-1 min-w-0', 'max-md:hidden' => ($formId || $submissionId) && $listing])
                  wire:loading.class.remove="max-md:hidden" wire:target="openForm,openSubmission"
                  x-layer.mobile="($wire.formId || $wire.submissionId) && !$wire.listing" x-layer-close="window.attachBusy || $wire.backToList()">
                @if($formId || $submissionId)
                    <div wire:key="form-back" class="md:hidden mb-3" x-bind:inert="busy > 0">
                        <x-ui.buttons.form variant="tonal" icon="arrow_forward" wire:click="backToList">بازگشت</x-ui.buttons.form>
                    </div>
                @endif

                <div wire:loading.block wire:target="openForm,openSubmission" class="w-full">
                    <x-ui.loaders.skeleton.detail label="در حال بارگذاری جزئیات"/>
                </div>

                <div wire:loading.remove wire:target="openForm,openSubmission">
                    @if($formId)
                        <livewire:dashboard.form.fill :form-id="$formId" :submission-id="$submissionId" wire:key="form-fill-{{ $formId }}-{{ $submissionId }}"/>
                    @elseif($submissionId)
                        <livewire:dashboard.form.detail :submission-id="$submissionId" wire:key="form-detail-{{ $submissionId }}"/>
                    @else
                        <x-ui.empty variant="panel" icon="touch_app" title="موردی انتخاب نشده"
                                    description="از لیست سمت راست یک فرم یا گزارش را انتخاب کنید." wire:key="form-welcome">
                            <x-ui.flowchart title="گردش کار گزارش" :steps="$workFlow">
                                <li>وضعیت گزارش‌های خود را در «گزارش‌های من» دنبال کنید.</li>
                                <li>فرم بدون تأییدکننده همان لحظهٔ ثبت تأیید می‌شود.</li>
                            </x-ui.flowchart>
                        </x-ui.empty>
                    @endif
                </div>
            </main>
        </div>
    </div>
</div>
