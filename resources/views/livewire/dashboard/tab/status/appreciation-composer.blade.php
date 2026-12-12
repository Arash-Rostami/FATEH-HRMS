<x-ui.modals.base wire:model="showAppreciationComposer" title="ارسال قدردانی">
    <div dir="rtl" class="modal-inner-card !w-full !max-w-none space-y-4">
        <ol class="flex rounded-xl bg-[var(--md-sys-color-surface-container-high)] text-center text-sm">
            <li class="flex-1 rounded-xl p-3 aria-[current=step]:bg-[var(--md-sys-color-primary-container)] aria-[current=step]:text-[var(--md-sys-color-on-primary-container)]" @if(!$appreciationRecipientId) aria-current="step" @endif>۱. انتخاب همکار</li>
            <li class="flex-1 rounded-xl p-3 aria-[current=step]:bg-[var(--md-sys-color-primary-container)] aria-[current=step]:text-[var(--md-sys-color-on-primary-container)]" @if($appreciationRecipientId) aria-current="step" @endif>۲. انتخاب کارت</li>
        </ol>
        @if($this->appreciationRecipient)
            <div wire:key="status-appreciation-card-step">
                <fieldset>
                    <legend class="mb-2 text-sm font-bold">یک کارت قدردانی انتخاب کنید</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach(\App\Enums\AppreciationSticker::cards() as $sticker)
                            <label wire:key="status-appreciation-sticker-{{ $sticker->value }}"
                                   class="relative flex min-h-20 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface-container-high)] px-1 py-2 text-center text-xs font-medium text-[var(--md-sys-color-on-surface)] hover:border-[var(--md-sys-color-primary)] has-checked:border-[var(--md-sys-color-primary)] has-checked:bg-[var(--md-sys-color-primary-container)] has-checked:text-[var(--md-sys-color-on-primary-container)] has-checked:ring-1 has-checked:ring-[var(--md-sys-color-primary)] has-focus-visible:ring-2 has-focus-visible:ring-[var(--md-sys-color-primary)]">
                                <input type="radio" name="appreciation-sticker" value="{{ $sticker->value }}"
                                       wire:model="appreciationForm.sticker" class="sr-only" required>
                                <span aria-hidden="true" class="material-symbols-rounded text-3xl leading-none">{{ $sticker->icon() }}</span>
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
        @elseif($showAppreciationComposer)
            <div wire:key="status-appreciation-recipient-step" class="space-y-2">
                <label for="appreciation-search">جستجوی همکار</label>
                <input id="appreciation-search" type="search" wire:model.live.debounce.250ms="appreciationSearch"
                    class="w-full rounded-lg border border-[var(--md-sys-color-outline-variant)] bg-transparent p-2">
                <ul class="max-h-64 space-y-1 overflow-y-auto">
                    @forelse($this->appreciationRecipients as $person)
                        <li wire:key="appreciation-recipient-{{ $person->id }}">
                            <x-ui.buttons.form variant="ghost" wire:click="openAppreciation({{ $person->id }})" class="w-full justify-start">
                                <bdi>{{ $person->name }}</bdi>
                            </x-ui.buttons.form>
                        </li>
                    @empty
                        <li>همکاری پیدا نشد.</li>
                    @endforelse
                </ul>
            </div>
        @endif
    </div>

    <x-slot:actions>
        <button type="button" class="modal-btn modal-btn-cancel" x-on:click="show = false">انصراف</button>
        @if($this->appreciationRecipient)
            <button type="button" class="modal-btn modal-btn-cancel" wire:click="backAppreciation">مرحله قبل</button>
            <x-ui.buttons.form variant="none" class="modal-btn modal-btn-confirm" wire:click="sendAppreciation"
                loading="sendAppreciation" wire:loading.attr="disabled" wire:target="sendAppreciation">
                ارسال قدردانی
            </x-ui.buttons.form>
        @endif
    </x-slot:actions>
</x-ui.modals.base>
