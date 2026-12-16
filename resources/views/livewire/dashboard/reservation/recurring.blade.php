<div wire:key="recurring-panel" class="flex flex-col gap-4">

    @if($this->allowsRepeat)
    <div wire:key="reservation-recurring-active" class="contents">
    <div class="flex items-center gap-3">
        <x-ui.buttons.form
            variant="none"
            icon="repeat"
            wire:click="$toggle('isRecurring')"
            aria-pressed="{{ $isRecurring ? 'true' : 'false' }}"
            class="h-10 px-4 gap-2 rounded-xl text-sm font-semibold transition-colors {{ $isRecurring ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' }}"
        >رزرو تکرارشونده</x-ui.buttons.form>
    </div>

    @if($isRecurring)
        <div wire:key="reservation-recurring-options" class="contents">
        <p class="max-md:hidden text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">تعداد شامل نوبت اول است؛ مثلاً ۴ یعنی همین تاریخ و سه نوبت بعدی. هر نوبت جداگانه بررسی می‌شود؛ نتیجهٔ قطعی را پس از ثبت در تاریخچه ببینید.</p>
        <div class="flex flex-wrap gap-6 animate-slide-up-fade">

            <div class="flex flex-col gap-2">
                <label class="text-[11px] uppercase tracking-widest font-bold text-[var(--md-sys-color-primary)] flex items-center gap-2">
                    <span class="material-symbols-rounded text-[16px]">calendar_view_week</span>
                    الگوی تکرار
                </label>
                <div class="flex gap-2">
                    @foreach(['daily' => 'روزانه', 'weekly' => 'هفتگی'] as $value => $label)
                        <x-ui.buttons.form
                            variant="none"
                            wire:click="$set('recurPattern', '{{ $value }}')"
                            aria-pressed="{{ $recurPattern === $value ? 'true' : 'false' }}"
                            class="h-10 px-4 rounded-xl text-sm font-semibold transition-colors {{ $recurPattern === $value ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' }}"
                        >{{ $label }}</x-ui.buttons.form>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-[11px] uppercase tracking-widest font-bold text-[var(--md-sys-color-primary)] flex items-center gap-2">
                    <span class="material-symbols-rounded text-[16px]">format_list_numbered</span>
                    تعداد کل رزروها: <span class="normal-case text-[var(--md-sys-color-on-surface)] mr-1">{{ convertToPersian($recurCount) }} بار</span>
                </label>
                <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
                    @foreach(range(2, 10) as $n)
                        <x-ui.buttons.form
                            variant="none"
                            size="icon"
                            wire:key="recur-count-{{ $n }}"
                            wire:click="$set('recurCount', {{ $n }})"
                            aria-pressed="{{ $recurCount === $n ? 'true' : 'false' }}"
                            class="text-sm font-bold transition-colors {{ $recurCount === $n ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' }}"
                        >{{ convertToPersian($n) }}</x-ui.buttons.form>
                    @endforeach
                </div>
            </div>

        </div>

        @if(!empty($this->recurPreview))
            <div wire:key="reservation-recur-preview" class="flex flex-col gap-2 animate-slide-up-fade">
                <div class="flex items-center gap-1.5">
                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-on-surface-variant)]">event_repeat</span>
                    <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">تاریخ‌های پیشنهادی برای تکرار</span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($this->recurPreview as $i => $occ)
                        <span
                            wire:key="reservation-recur-chip-{{ $i }}"
                            @class([
                                'inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap',
                                'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $occ['ok'],
                                'text-[var(--md-sys-color-on-surface-variant)] line-through opacity-60 bg-[var(--md-sys-color-surface-container-highest)]' => !$occ['ok'],
                            ])
                            title="{{ $occ['ok'] ? 'مجاز در تقویم؛ ثبت پس از بررسی' : 'بازهٔ غیرمجاز؛ ثبت نمی‌شود' }}"
                        >
                            @if(!$occ['ok'])
                                <span wire:key="reservation-recur-blocked" class="material-symbols-rounded text-[12px]">block</span>
                            @endif
                            {{ $occ['date'] }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
        </div>
    @endif
    </div>
    @endif

</div>
