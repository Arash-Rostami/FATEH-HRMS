<x-ui.modals.base wire:model="showAppreciationComposer"
    contentClass="!w-full sm:!max-w-lg !max-h-[85dvh] !rounded-t-2xl sm:!rounded-2xl !p-4 sm:!p-6 max-sm:!top-auto max-sm:!bottom-0 max-sm:!max-w-none max-sm:![transform:translateX(-50%)] !bg-[var(--md-sys-color-surface)] !text-[var(--md-sys-color-on-surface)] overflow-y-auto">
    @if($this->appreciationRecipient)
        <form wire:key="status-appreciation-form" wire:submit="sendAppreciation" dir="rtl"
              x-data class="space-y-4 text-start text-[var(--md-sys-color-on-surface)]">
            <h2 class="text-lg font-bold">قدردانی از <bdi>{{ $this->appreciationRecipient->name }}</bdi></h2>

            <x-ui.forms.textarea label="دوست دارید بابت چه کاری از این همکار تشکر کنید؟"
                name="appreciationForm.message" wire:model="appreciationForm.message" :rows="4"
                :maxlength="\App\Livewire\Dashboard\Tab\Forms\AppreciationForm::MAX_MESSAGE_LENGTH" required />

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

            <div class="flex flex-wrap justify-end gap-2">
                <x-ui.buttons.form variant="ghost" x-on:click="show = false">انصراف</x-ui.buttons.form>
                <x-ui.buttons.form type="submit" loading="sendAppreciation"
                    x-bind:disabled="!$wire.appreciationForm.message.trim() || !$wire.appreciationForm.sticker">ارسال قدردانی</x-ui.buttons.form>
            </div>
        </form>
    @endif
</x-ui.modals.base>
