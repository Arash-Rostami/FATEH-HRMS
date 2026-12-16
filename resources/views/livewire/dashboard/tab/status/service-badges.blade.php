@if($badges && !tenantOff('service-badges'))
    @php($isHeader = ($variant ?? 'rail') === 'header')
    @php($glyphs = match ($variant ?? 'rail') { 'header' => 'inline-flex flex-nowrap items-center gap-1 [&>span]:text-lg! [&>span]:leading-none', 'inline' => 'inline-flex items-center gap-0.5 [&>span]:text-[16px]! [&>span]:leading-none', default => 'absolute end-1 bottom-5 max-md:bottom-auto max-md:top-2 max-md:end-2 z-20 inline-flex flex-col max-md:flex-row flex-nowrap gap-px [&>span]:text-[9px]! [&>span]:leading-none' })

    @if($isHeader)
        <div wire:key="status-about-service"
             class="relative flex min-w-0 max-w-full shrink-0 flex-col gap-1.5 rounded-xl bg-[var(--md-sys-color-on-primary-container)]/10 px-3 py-2 text-[var(--md-sys-color-on-primary-container)] sm:w-auto">
    @endif

    <span class="{{ $glyphs }}" role="img" aria-label="{{ convertToPersian($badges['years']) }} سال همکاری" title="{{ convertToPersian($badges['years']) }} سال همکاری">
        @for($i = 0; $i < $badges['suns']; $i++)
            <span class="material-symbols-rounded font-fill text-[var(--tool-sun-color)] drop-shadow-[0_0_4px_color-mix(in_srgb,var(--tool-sun-color)_60%,transparent)]" aria-hidden="true">sunny</span>
        @endfor
        @for($i = 0; $i < $badges['moons']; $i++)
            <span class="material-symbols-rounded font-fill text-[var(--tool-sun-color)] drop-shadow-[0_0_5px_color-mix(in_srgb,var(--tool-sun-color)_75%,transparent)]" aria-hidden="true">bedtime</span>
        @endfor
        @for($i = 0; $i < $badges['stars']; $i++)
            <span class="material-symbols-rounded font-fill text-[var(--tool-sun-color)]" aria-hidden="true">star</span>
        @endfor
    </span>

    @if($isHeader)
            @php($ord = ['اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم'])
            @php($ordText = $ord[$badges['nextNumber'] - 1] ?? convertToPersian($badges['nextNumber']) . 'ام')
            @php($target = match ($badges['nextKind']) { 'star' => 'ستارهٔ ' . $ordText, 'sun' => 'خورشید ' . $ordText, default => 'نشان ماه' })
            @php($timeLeft = $badges['monthsLeft'] === 12 ? '۱ سال' : convertToPersian($badges['monthsLeft']) . ' ماه')
            <p class="text-[10px] font-medium leading-snug opacity-80">{{ $timeLeft }} دیگر تا {{ $target }}</p>
            <div class="h-0.5 overflow-hidden rounded-full bg-[var(--md-sys-color-on-primary-container)]/20" aria-hidden="true">
                <div class="h-full rounded-full bg-[var(--tool-sun-color)]" style="width: {{ $badges['progress'] ?: 4 }}%"></div>
            </div>
        </div>
    @endif
@endif
