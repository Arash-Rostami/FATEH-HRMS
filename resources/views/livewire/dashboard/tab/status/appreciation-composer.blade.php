<x-ui.modals.action wire:model="showAppreciationComposer"
    :title="$this->appreciationRecipient ? 'قدردانی از '.$this->appreciationRecipient->name : 'قدردانی'"
    action="sendAppreciation" confirm-text="ارسال قدردانی">
    @if($this->appreciationRecipient)
        <div wire:key="status-appreciation-form" dir="rtl" class="modal-inner-card !w-full !max-w-none !p-5 md:!p-6 flex flex-col gap-4 text-start">
            <x-ui.forms.textarea label="دوست دارید بابت چه کاری از این همکار تشکر کنید؟"
                name="appreciationForm.message" wire:model="appreciationForm.message" :rows="4"
                :maxlength="\App\Livewire\Dashboard\Tab\Forms\AppreciationForm::MAX_MESSAGE_LENGTH" mark />

            <fieldset>
                <legend class="mb-2 text-sm font-bold">یک استیکر انتخاب کنید</legend>
                <div class="grid grid-cols-3 gap-2">
                    @foreach(\App\Enums\AppreciationSticker::cases() as $sticker)
                        <label wire:key="status-appreciation-sticker-{{ $sticker->value }}"
                               class="relative flex min-h-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-high)] px-1 py-2 text-center text-xs font-medium text-[var(--md-sys-color-on-surface)] hover:border-[var(--md-sys-color-primary)] has-checked:border-[var(--md-sys-color-primary)] has-checked:bg-[var(--md-sys-color-primary-container)] has-checked:text-[var(--md-sys-color-on-primary-container)] has-checked:ring-1 has-checked:ring-[var(--md-sys-color-primary)] has-focus-visible:ring-2 has-focus-visible:ring-[var(--md-sys-color-primary)]">
                            <input type="radio" name="appreciation-sticker" value="{{ $sticker->value }}"
                                   wire:model="appreciationForm.sticker" class="sr-only" required>
                            <span aria-hidden="true" class="text-4xl leading-none">{{ $sticker->emoji() }}</span>
                            {{ $sticker->label() }}
                        </label>
                    @endforeach
                </div>
                @error('appreciationForm.sticker')
                    <p wire:key="status-appreciation-sticker-error" role="alert"
                       class="mt-2 text-sm text-[var(--md-sys-color-error)]">{{ $message }}</p>
                @enderror
            </fieldset>

            <p class="flex items-center gap-2 text-sm text-[var(--md-sys-color-on-surface-variant)]">
                <span aria-hidden="true" class="material-symbols-rounded text-lg">groups</span>
                این قدردانی برای همه همکاران قابل مشاهده است.
            </p>
        </div>
    @endif
</x-ui.modals.action>
