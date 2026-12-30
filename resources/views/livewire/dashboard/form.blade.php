<div dir="rtl" class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade-page">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="fact_check" :title="$tab === 'mine' ? 'گزارش‌های من' : 'فرم‌ها'">
            <x-slot:actions>
                <x-ui.buttons.module-links :active="$tab" :tabs="[
                    ['id' => 'forms', 'icon' => 'fact_check', 'label' => 'فرم‌ها', 'click' => '$wire.switchTab(\'forms\')'],
                    ['id' => 'mine', 'icon' => 'history', 'label' => 'گزارش‌های من', 'click' => '$wire.switchTab(\'mine\')'],
                ]"/>
            </x-slot:actions>
        </x-ui.title>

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
                        <livewire:dashboard.form.fill :form-id="$formId" wire:key="form-fill-{{ $formId }}"/>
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
