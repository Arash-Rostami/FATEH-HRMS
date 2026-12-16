<div class="px-4 pb-4 flex flex-col items-center justify-center gap-3" dir="rtl">
    <div class="flex items-center gap-2 text-sm font-medium text-[var(--md-sys-color-on-surface-variant)]">
        <span title="مرحله"
              class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[var(--md-sys-color-primary)]/10 text-[var(--md-sys-color-primary)] text-xs font-bold">
             {{ convertToPersian($totalSteps) }} / {{ convertToPersian($step) }}
        </span>
    </div>

    {{-- Action Buttons --}}
    <div class="flex items-center gap-3 w-full sm:w-auto justify-center">
        {{-- Previous Button --}}
        <x-ui.buttons.form
            variant="tonal"
            class="!h-11 !px-6 min-w-28"
            icon="arrow_forward"
            wire:click="previousStep"
            :disabled="$step === 1"
            title="مرحله قبل"
        >
            قبلی
        </x-ui.buttons.form>

        @if($step < $totalSteps)
            {{-- Next Button --}}
            <x-ui.buttons.form
                wire:key="energy-nav-next"
                icon="arrow_back"
                class="min-w-28"
                wire:click="nextStep"
                x-bind:disabled="!canProceed"
                title="مرحله بعد"
            >
                بعدی
            </x-ui.buttons.form>
        @else
            {{-- Submit Button --}}
            <x-ui.buttons.form
                type="button"
                wire:key="energy-nav-submit"
                wire:click="submitTest"
                :disabled="!$canSubmit"
                title="ثبت پاسخ‌ها"
                loading="submitTest"
                icon="task_alt"
            >
                ثبت پاسخ‌ها
            </x-ui.buttons.form>
        @endif
    </div>
</div>
