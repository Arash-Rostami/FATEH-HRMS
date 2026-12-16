@php($carryOver = !$windowEnd->copy()->endOfDay()->isPast())

<div class="flex flex-col gap-3">
    @if(array_sum($report['weekly_totals']) < 3)
        <p wire:key="tasksheet-chart-empty" class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">برای نمایش نمودار، دست‌کم ۳ کار باید انجام شده باشد.</p>
    @endif

    <p class="text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">چهار عدد اول مربوط به بازهٔ بالاست. «کارهای عقب‌افتاده» و «در حال انجام»، وضعیت فعلی کارهای مرتبط با گزارش را نشان می‌دهند.</p>

    @if($carryOver)
        <div wire:key="tasksheet-carry-over" class="flex items-center gap-2 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-3.5 py-2.5 text-xs text-[var(--md-sys-color-on-surface-variant)]">
            <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-tertiary)]">upcoming</span>
            <span>اکنون {{ convertToPersian($report['scorecard']['in_progress']) }} کار در حال انجام است و مهلت {{ convertToPersian($report['scorecard']['upcoming_deadline']) }} کار تا ۳ روز آینده است. یک کار می‌تواند در هر دو عدد شمرده شود.</span>
        </div>
    @endif

    <p class="text-sm leading-7 text-[var(--md-sys-color-on-surface)]">{{ $report['narrative'] }}</p>
</div>
