@php
    $scope = $scope ?? 'day';
    $hideEmpty = $hideEmpty ?? false;
    $agenda = $this->agendaItems($scope);
    $allEmpty = collect($agenda)->every(fn($day) => empty($day['items']));
    $todayKey = \Morilog\Jalali\Jalalian::now()->format('Y-m-d');
@endphp

<div class="w-full flex flex-col gap-2">
    @if($scope !== 'day')
        <div wire:key="calendar-mobile-{{ $scope }}-filter" class="grid grid-cols-2 gap-1 p-0.5 rounded-xl bg-[var(--md-sys-color-surface-container-high)]">
            <button type="button" @click="dayOnly = true"
                    :class="dayOnly ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-sm' : 'text-[var(--md-sys-color-on-surface-variant)]'"
                    class="h-8 rounded-lg text-xs font-bold transition-all duration-200">روز انتخاب‌شده</button>
            <button type="button" @click="dayOnly = false"
                    :class="!dayOnly ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-sm' : 'text-[var(--md-sys-color-on-surface-variant)]'"
                    class="h-8 rounded-lg text-xs font-bold transition-all duration-200">{{ $scope === 'week' ? 'کل هفته' : 'کل ماه' }}</button>
        </div>
    @endif
    @foreach($agenda as $day)
        @php
            $dayNum = convertToPersian((string) (int) substr($day['jKey'], -2));
            $weekday = trim(explode('،', $day['label'])[0]);
            $isToday = $day['jKey'] === $todayKey;
        @endphp
        <section wire:key="mobile-day-{{ $day['jKey'] }}"
                 @if($hideEmpty) x-show="!dayOnly && {{ empty($day['items']) ? 'false' : 'true' }}" @elseif($scope === 'week') x-show="!dayOnly" @endif
                 class="group relative overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
            <header @class([
                'flex items-center gap-2.5 px-3 py-1.5 border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)]',
                'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $isToday,
                'bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface)]' => !$isToday,
            ])>
                <span @class([
                    'flex items-center justify-center w-8 h-8 rounded-lg text-sm font-black tabular-nums shrink-0',
                    'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' => $isToday,
                    'bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-primary)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_45%,transparent)]' => !$isToday,
                ])>{{ $dayNum }}</span>
                <span class="flex-1 min-w-0 truncate text-xs font-black">{{ $weekday }}@if($isToday) · امروز @endif</span>
                @if(!empty($day['items']))
                    <span wire:key="calendar-mobile-count-{{ $scope }}-{{ $day['jKey'] }}" class="shrink-0 min-w-6 h-6 px-1.5 rounded-lg inline-flex items-center justify-center text-[11px] font-black tabular-nums text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-surface-container-highest)]">{{ convertToPersian(count($day['items'])) }}</span>
                @endif
            </header>

            <div class="flex flex-col divide-y divide-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]">
            @forelse($day['items'] as $item)
                @php
                    $tile = match($item['type']) {
                        'birthday' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                        'anniversary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                        'holiday' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                        default => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
                    };
                @endphp
                <div wire:key="calendar-mobile-row-{{ $item['type'] }}-{{ $item['id'] }}" class="flex items-center gap-2 px-3 py-1.5">
                <button
                    type="button"
                    wire:key="mobile-item-{{ $item['type'] }}-{{ $item['id'] }}"
                    @if($item['clickable']) wire:click="editEvent({{ $item['id'] }})" @else disabled @endif
                    class="flex flex-1 min-w-0 items-center gap-3 text-right disabled:cursor-default active:opacity-70 transition-opacity"
                >
                    <span class="flex items-center justify-center w-8 h-8 rounded-lg shrink-0 {{ $tile }}">
                        <span class="material-symbols-rounded text-[18px]" style="font-variation-settings: 'FILL' 1;">{{ $item['icon'] }}</span>
                    </span>
                    <span class="flex-1 min-w-0 truncate text-[13px] font-bold text-[var(--md-sys-color-on-surface)]">{{ $item['title'] }}</span>
                    @unless($item['time'] === '00:00' && in_array($item['type'], ['birthday', 'anniversary', 'holiday'], true))
                        <span class="shrink-0 px-2.5 py-1 rounded-lg text-[11px] font-bold tabular-nums bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_65%,transparent)] text-[var(--md-sys-color-primary)]">{{ convertToPersian($item['time']) }}</span>
                    @endunless
                </button>
                @if($item['can_sms'] ?? false)
                    <x-ui.buttons.form wire:key="calendar-mobile-sms-{{ $item['type'] }}-{{ $item['id'] }}" variant="ghost" size="sm-icon" icon="sms"
                        title="ارسال پیامک تبریک" aria-label="ارسال پیامک تبریک" class="shrink-0 text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-primary-container)] bg-[var(--md-sys-color-surface-container-highest)]"
                        :data-sms="json_encode(['scope' => 'calendar', 'id' => $item['user_id'], 'name' => $item['sms_name'], 'type' => $item['type'], 'key' => $item['sms_key'], 'template' => $item['sms_template'] ?? null])"
                        x-cloak x-show="!smsAlreadySent(JSON.parse($el.dataset.sms).key)"
                        x-on:click.stop="$dispatch('open-sms', JSON.parse($el.dataset.sms))" />
                @endif
                </div>
            @empty
                <div wire:key="calendar-mobile-day-empty-{{ $day['jKey'] }}" class="px-3 py-3 text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">رویدادی برای این روز ثبت نشده است.</div>
            @endforelse
            </div>
        </section>
    @endforeach

    @if($hideEmpty && $allEmpty)
        <div wire:key="calendar-mobile-month-empty" x-show="!dayOnly" class="contents">
            <x-ui.empty icon="calendar_today" title="رویدادی یافت نشد" description="برای این ماه هنوز هیچ برنامه‌ای ثبت نشده است." variant="list" :fill="true" />
        </div>
    @endif
</div>
