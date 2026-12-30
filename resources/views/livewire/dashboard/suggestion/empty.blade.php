<div wire:loading.block wire:target="selectSuggestion" class="w-full">
    @include('livewire.dashboard.suggestion.detail.placeholder')
</div>

<x-ui.empty variant="panel" icon="touch_app" title="پیشنهادی انتخاب نشده"
            description="از لیست سمت راست یک پیشنهاد انتخاب کنید یا پیشنهاد جدیدی ثبت نمایید."
            wire:key="suggestion-panel-empty" wire:loading.remove wire:target="selectSuggestion">
    <x-slot:action>
        @if($this->canSubmit)
            <x-ui.buttons.form
                    icon="add"
                    wire:click="openCreate">
                ثبت پیشنهاد جدید
            </x-ui.buttons.form>
        @endif
    </x-slot:action>

    @include('livewire.dashboard.suggestion.flowchart')
</x-ui.empty>
</div>