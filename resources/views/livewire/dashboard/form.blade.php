@use('App\Services\Menu\BadgeLegendCatalog')

<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="fact_check" :title="match($tab) { 'mine' => 'گزارش‌های من', 'waiting' => 'در انتظار من', default => 'فرم‌ها' }">
            <x-slot:actions>
                <x-ui.buttons.module-links :active="$tab" :tabs="[
                    ['id' => 'forms', 'icon' => 'fact_check', 'label' => 'فرم‌ها', 'click' => '$wire.switchTab(\'forms\')'],
                    ['id' => 'mine', 'icon' => 'history', 'label' => 'گزارش‌های من', 'click' => '$wire.switchTab(\'mine\')'],
                    ['id' => 'waiting', 'icon' => 'pending_actions', 'label' => 'در انتظار من', 'click' => '$wire.switchTab(\'waiting\')'],
                ]"/>
                <x-ui.buttons.title-more>
                    <x-slot:actions>
                        <x-ui.buttons.legend icon="notifications" title="راهنمای نشانگر اعلان" @click="$dispatch('open-modal', { name: 'form-badge-legend' })"/>
                        <x-ui.buttons.legend icon="help" title="راهنمای فرم‌ها" @click="$dispatch('open-modal', { name: 'form-legend' })"/>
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
                        <x-ui.modals.menu-row icon="help" label="راهنمای فرم‌ها" click="open = false; $dispatch('open-modal', { name: 'form-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>

        <x-dashboard.modal.badge-legend
            name="form-badge-legend"
            :items="array_values(array_filter([BadgeLegendCatalog::get('forms-controller'), BadgeLegendCatalog::get('forms-controller:nudge')]))"
        />

        <x-ui.modals.dialog name="form-legend" title="راهنمای فرم‌ها">
            @include('livewire.dashboard.form.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        @php($shown = ($formId || $submissionId) && !$listing)
        <div class="flex flex-col md:flex-row gap-4" x-data="{ busy: 0 }" x-on:attach-busy.window="busy = Math.max(0, busy + ($event.detail.busy ? 1 : -1))">
            <aside @class(['w-full md:w-80 shrink-0', 'max-md:hidden' => $shown]) x-bind:inert="busy > 0" wire:loading.class="max-md:hidden" wire:target="openForm,openSubmission">
                @include('livewire.dashboard.form.list')
            </aside>

            <main @class(['flex-1 min-w-0', 'max-md:hidden' => !$shown])
                  wire:loading.class.remove="max-md:hidden" wire:target="openForm,openSubmission"
                  x-layer.mobile="($wire.formId || $wire.submissionId) && !$wire.listing" x-layer-close="window.attachBusy || $wire.backToList()">
                @if($formId || $submissionId)
                    <div wire:key="form-back" class="md:hidden mb-3" x-bind:inert="busy > 0">
                        <x-ui.buttons.form variant="tonal" icon="arrow_forward" wire:click="backToList">بازگشت</x-ui.buttons.form>
                    </div>
                @endif

                <div wire:loading.flex wire:target="openForm,openSubmission" class="justify-center p-6">
                    <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
                </div>

                <div wire:loading.remove wire:target="openForm,openSubmission">
                    @if($formId)
                        <livewire:dashboard.form.fill :form-id="$formId" :submission-id="$submissionId" wire:key="form-fill-{{ $formId }}-{{ $submissionId }}"/>
                    @elseif($submissionId)
                        <livewire:dashboard.form.detail :submission-id="$submissionId" wire:key="form-detail-{{ $submissionId }}"/>
                    @else
                        <div wire:key="form-welcome" class="min-h-[480px] flex">
                            <x-ui.empty icon="fact_check" title="یک فرم یا گزارش را انتخاب کنید" variant="welcome" :fill="true"/>
                        </div>
                    @endif
                </div>
            </main>
        </div>
    </div>
</div>
