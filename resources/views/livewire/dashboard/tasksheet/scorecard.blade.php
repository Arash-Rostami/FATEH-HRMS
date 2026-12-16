@php
    $d = $presenter->scorecardBlocks($report);
    $tiles = $d['tiles'];
    $plainTiles = $d['plainTiles'];
    $priorityChips = $d['priorityChips'];
    $isPastWindow = $windowEnd->copy()->endOfDay()->isPast();
@endphp

<div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-5 flex flex-col gap-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="text-sm font-bold text-[var(--md-sys-color-on-surface)] flex flex-wrap items-center gap-2">
            @unless($readOnly)
                <span class="hidden print:inline">{{ $presenter->windowStatement($windowStart, $windowEnd) }}</span>
            @endunless
            @if($this->viewingBaseline)
                <button wire:key="tasksheet-baseline-banner" type="button" wire:click="toggleBaselineWindow" title="بازگشت به بازهٔ جاری"
                        class="print:hidden inline-flex items-center gap-1 whitespace-nowrap rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] px-2 py-0.5 text-[10px] font-bold transition-colors hover:brightness-95">
                    <span class="material-symbols-rounded text-[13px]">history</span>
                    در حال دیدن بازهٔ قبل؛ بازگشت
                </button>
            @endif
        </span>
        @if(array_sum($report['weekly_totals']) >= 3)
            <x-ui.decor.sparkline wire:key="tasksheet-weekly-chart" :values="$report['weekly_totals']" :width="160" :height="32"/>
        @endif
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @foreach($tiles as $tile)
            <div class="rounded-xl bg-[var(--md-sys-color-surface-container-low)] px-3.5 py-3 flex flex-col gap-1 animate-slide-up-fade animate-delay-{{ $loop->index * 100 }}">
                <div class="flex items-center gap-1.5 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">
                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-primary)]">{{ $tile['icon'] }}</span>
                    {{ $tile['label'] }}
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-lg font-bold text-[var(--md-sys-color-on-surface)]">{{ convertToPersian($tile['value']) }}</span>
                    @if(!empty($tile['chip']['text']))
                        @php($chipClasses = match ($tile['chip']['tone']) {
                            'good' => 'text-[var(--md-sys-color-tertiary)]',
                            'bad' => 'text-[var(--md-sys-color-error)]',
                            default => 'text-[var(--md-sys-color-on-surface-variant)]',
                        })
                        @if($this->readOnly)
                            <span wire:key="tasksheet-tile-chip-{{ $loop->index }}" class="inline-flex items-center gap-0.5 text-[10px] font-bold {{ $chipClasses }}">
                                <span class="material-symbols-rounded text-[12px]">{{ $tile['chip']['icon'] }}</span>
                                {{ $tile['chip']['text'] }}
                            </span>
                        @else
                            <button wire:key="tasksheet-tile-chip-btn-{{ $loop->index }}" type="button" wire:click="toggleBaselineWindow"
                                    title="{{ $this->viewingBaseline ? 'بازگشت به بازهٔ انتخاب‌شده' : 'گزارش بازهٔ قبلی با مدت یکسان' }}"
                                    class="inline-flex items-center gap-0.5 text-[10px] font-bold rounded-lg px-1 -mx-1 transition-colors hover:bg-[var(--md-sys-color-surface-container-highest)] cursor-pointer {{ $chipClasses }}">
                                <span class="material-symbols-rounded text-[12px]">{{ $tile['chip']['icon'] }}</span>
                                {{ $tile['chip']['text'] }}
                            </button>
                        @endif
                    @endif
                    @if($tile['ring'] !== null)
                        <x-ui.decor.progress-ring wire:key="tasksheet-tile-ring-{{ $loop->index }}" :percent="$tile['ring']" :size="28" :stroke="3"/>
                    @endif
                    @if($tile['spark'] !== null)
                        <x-ui.decor.sparkline wire:key="tasksheet-tile-spark-{{ $loop->index }}" :values="$tile['spark']" :width="20" :height="14" color="var(--md-sys-color-outline)"/>
                    @endif
                </div>
            </div>
        @endforeach

        @foreach($plainTiles as $tile)
            <div class="rounded-xl bg-[var(--md-sys-color-surface-container-low)] px-3.5 py-3 flex flex-col gap-1 animate-slide-up-fade animate-delay-{{ (count($tiles) + $loop->index) * 100 }}">
                <div class="flex items-center gap-1.5 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">
                    <span class="material-symbols-rounded text-[14px] text-[var(--md-sys-color-on-surface-variant)]">{{ $tile['icon'] }}</span>
                    {{ $tile['label'] }}
                    @if($isPastWindow && !empty($tile['live']))
                        <x-ui.badge wire:key="tasksheet-live-mark-{{ $loop->index }}" compact>همین حالا</x-ui.badge>
                    @endif
                </div>
                <span class="text-lg font-bold text-[var(--md-sys-color-on-surface)]">{{ convertToPersian($tile['value']) }}</span>
            </div>
        @endforeach
    </div>

    @if($priorityChips->isNotEmpty())
        <div wire:key="tasksheet-priority-chips" class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">کارهای انجام‌شده به تفکیک اولویت:</span>
            @foreach($priorityChips as $chip)
                <span wire:key="tasksheet-priority-chip-{{ crc32($chip['label']) }}" class="inline-flex items-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-1 text-[11px] font-bold {{ $chip['classes'] }} animate-slide-up-fade animate-delay-{{ $loop->index * 100 }}">
                    {{ $chip['label'] }}
                    <span>{{ convertToPersian($chip['count']) }}</span>
                </span>
            @endforeach
        </div>
    @endif

    @if($readOnly)
        @include('livewire.dashboard.tasksheet.notes')
    @else
        <p class="hidden print:block text-sm leading-7 text-[var(--md-sys-color-on-surface)]">{{ $report['narrative'] }}</p>
    @endif
</div>
