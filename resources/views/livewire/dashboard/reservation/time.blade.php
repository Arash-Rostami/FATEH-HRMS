<div wire:key="appointment-time-blocks"
     class="grid grid-cols-1 md:grid-cols-2 gap-6 w-full">
    @php($durArgs = ($this->policies['min_duration_minutes'] ?? 'null') . ', ' . ($this->policies['max_duration_minutes'] ?? 'null'))
    <div class="md:col-span-2 flex items-center -mb-2">
        <x-ui.badge variant="info" x-show="durationPreview({{ $durArgs }}).valid" compact class="gap-1">
            <span class="material-symbols-rounded text-[13px]">hourglass_empty</span><span x-text="durationPreview({{ $durArgs }}).text"></span>
        </x-ui.badge>
        <x-ui.badge variant="danger" x-show="!durationPreview({{ $durArgs }}).valid" x-cloak compact class="gap-1">
            <span class="material-symbols-rounded text-[13px]">hourglass_empty</span><span x-text="durationPreview({{ $durArgs }}).text"></span>
        </x-ui.badge>
    </div>

    @php($timePickers = [
            ['type' => 'start', 'icon' => 'hourglass_top', 'label' => 'زمان شروع', 'method' => 'setStartTime', 'activeValue' => $startTime],
            ['type' => 'end', 'icon' => 'hourglass_bottom', 'label' => 'زمان پایان', 'method' => 'setEndTime', 'activeValue' => $endTime],
        ])
    @php($slotMeta = $this->startSlotMeta)
    @php($firstOk = $slotMeta['first'])
    @php($minNoticeArg = $this->minNoticeHours ?? 'null')
    @php($lastStart = $this->lastValidStartSlot)
    @php($serverWall = now()->format('Y-m-d\TH:i:s'))

    @foreach($timePickers as $picker)
        @php($isStart = $picker['type'] === 'start')
        <div class="min-w-0">
            <label
                class="text-[11px] uppercase tracking-widest font-bold text-[var(--md-sys-color-primary)] flex items-center gap-2 mb-3">
                <span class="material-symbols-rounded text-[16px]">{{ $picker['icon'] }}</span>
                {{ $picker['label'] }}
            </label>
            <div class="flex w-full items-center gap-2">
                <x-ui.buttons.form variant="none" size="sm-icon" icon="chevron_right" x-on:click="scrollPrev($el)" title="ساعت‌های قبلی" aria-label="ساعت‌های قبلی" class="max-md:hidden shrink-0 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:brightness-95 transition-all"/>

                <div x-data="{ init() { this.$el.querySelector('[data-first-ok]')?.scrollIntoView({ inline: 'center', block: 'nearest' }) } }"
                     class="flex gap-2 overflow-x-auto pb-2 snap-x scrollbar-hide no-scrollbar min-w-0 flex-1"
                     dir="rtl">
                    @foreach($this->availableTimeSlots as $time)
                        @php($isSelected = $picker['activeValue'] === $time ? 'true' : 'false')
                        @php($serverState = $slotMeta['states'][$time] ?? 'ok')
                        @php($slotArgs = "'{$time}', {$minNoticeArg}, '{$serverState}', '{$date}', '{$serverWall}'")
                        @php($guard = $isStart ? ($lastStart === null ? 'true' : "'{$time}' > '{$lastStart}'") : "'{$time}' <= start")
                        @php($guardTitle = $isStart ? 'برای این ساعت، زمان پایانی باقی نمانده است' : 'ساعت پایان باید بعد از ساعت شروع باشد')
                        <button
                            wire:key="{{ $picker['type'] }}-time-{{ $time }}"
                            wire:click="{{ $picker['method'] }}('{{ $time }}')"
                            @click="{{ $isStart ? 'pickStart' : 'pickEnd' }}('{{ $time }}')"
                            aria-pressed="{{ $isSelected }}"
                            :disabled="slotState({{ $slotArgs }}) !== 'ok' || ({{ $guard }})"
                            {{ ($isStart && $firstOk === $time) ? 'data-first-ok' : '' }}
                            :title="slotTitle(slotState({{ $slotArgs }})) || (({{ $guard }}) ? '{{ $guardTitle }}' : '')"
                            class="shrink-0 px-4 py-2.5 rounded-lg text-sm transition-all duration-300 snap-center outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--md-sys-color-primary)] disabled:opacity-30 disabled:cursor-not-allowed disabled:line-through"
                            :class="slotButtonClass(slotState({{ $slotArgs }}),{{ $isSelected }})"
                            :style="slotButtonStyle(slotState({{ $slotArgs }}),{{ $isSelected }})"
                        >
                            {{ convertToPersian($time) ?? $time }}
                        </button>
                    @endforeach
                </div>

                <x-ui.buttons.form variant="none" size="sm-icon" icon="chevron_left" x-on:click="scrollNext($el)" title="ساعت‌های بعدی" aria-label="ساعت‌های بعدی" class="max-md:hidden shrink-0 bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:brightness-95 transition-all"/>
            </div>
        </div>
    @endforeach
</div>