    @if(empty($tabs))
        <div wire:key="reservation-avantgarde-no-permission" class="contents">
            <x-ui.empty icon="lock" title="دسترسی رزرو ندارید" description="برای شما اجازهٔ رزرو فعال نشده است. از مدیر سامانه کمک بگیرید." variant="list" />
        </div>
    @else
        <div wire:key="reservation-avantgarde-type-selector" x-data="{ open: false }" @click.outside="open = false" class="relative w-full">
            <button
                type="button"
                @click="open = !open"
                :aria-expanded="open"
                class="flex items-center justify-between gap-3 w-full h-14 px-4 rounded-xl transition-colors duration-200"
                :class="open ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'text-[var(--md-sys-color-on-surface)] hover:bg-[var(--md-sys-color-surface-variant)]/40 bg-[var(--md-sys-color-surface-container-highest)]'"
            >
                <span class="flex items-center gap-2 font-bold text-sm">
                    <span class="material-symbols-rounded text-[20px]">{{ $activeTypeMeta['icon'] ?? 'category' }}</span>
                    {{ $activeTypeMeta['label'] ?? '' }}
                </span>
                <span class="material-symbols-rounded text-[20px] transition-transform" :class="open ? 'rotate-180' : ''">expand_more</span>
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute top-full mt-2 right-0 left-0 z-50 bg-[var(--md-sys-color-surface-container-highest)] rounded-2xl border border-[var(--md-sys-color-outline-variant)]/40 shadow-lg p-1.5 flex flex-col gap-0.5"
            >
                @foreach($tabs as $tab)
                    <button
                        type="button"
                        wire:click="switchTab('{{ $tab['id'] }}')"
                        @click="open = false"
                        {{ ($tab['disabled'] ?? false) ? 'disabled' : '' }}
                        @class([
                            'flex items-center gap-2.5 px-3.5 h-11 rounded-xl text-sm font-bold text-right transition-colors duration-150',
                            'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' => $activeTab === $tab['id'],
                            'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' => $activeTab !== $tab['id'] && !($tab['disabled'] ?? false),
                            'opacity-40 cursor-not-allowed' => $tab['disabled'] ?? false,
                        ])
                    >
                        <span class="material-symbols-rounded text-[19px]">{{ $tab['icon'] }}</span>
                        {{ $tab['label'] }}
                        @if($tab['disabled'] ?? false)
                            <span class="material-symbols-rounded text-[15px] opacity-80 me-auto">lock</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <span class="flex items-center gap-2 text-[15px] font-black text-[var(--md-sys-color-on-surface)]">
                <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]">calendar_month</span>
                {{ convertToPersian($this->currentMonthName) }}
            </span>
            <div wire:key="avantgarde-cal-controls" class="flex items-center gap-1.5">
                <x-ui.buttons.form variant="tonal" size="sm" wire:click="goToday">امروز</x-ui.buttons.form>
                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="chevron_right" wire:click="prevMonth" :disabled="! $this->canPrevMonth" title="ماه قبل" aria-label="ماه قبل"/>
                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="chevron_left" wire:click="nextMonth" :disabled="! $this->canNextMonth" title="ماه بعد" aria-label="ماه بعد"/>
            </div>
        </div>

        <div class="grid grid-cols-7 mb-2 pb-2 border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]">
            @foreach($weekDayLabels as $wi => $w)
                <div class="flex items-center justify-center py-1">
                    <span class="text-[11px] font-bold tracking-wider {{ $wi === 6 ? 'text-[var(--md-sys-color-error)]' : 'text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_80%,transparent)]' }}">{{ $w }}</span>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-7 gap-1.5">
            @foreach($calendarCells as $i => $cell)
                @if($cell === null)
                    <div wire:key="avantgarde-cal-pad-{{ $i }}" class="aspect-[1/0.85] rounded-xl bg-[var(--md-sys-color-surface-container-highest)]/30"></div>
                @else
                    <button
                        type="button"
                        wire:key="avantgarde-cal-day-{{ $cell['day'] }}"
                        wire:click="setDate('{{ $cell['value'] }}')"
                        {{ $cell['available'] ? '' : 'disabled' }}
                        aria-pressed="{{ $cell['selected'] ? 'true' : 'false' }}"
                        @if(! $cell['available'])
                            title="{{ $blockedDayLabels[$cell['reason']] }}"
                        @endif
                        @if(!$cell['available'] && $cell['reason'] === 'booked')
                            style="background-image: repeating-linear-gradient(135deg, color-mix(in srgb, var(--md-sys-color-error) 20%, transparent) 0 3px, var(--md-sys-color-surface-container-low) 3px 6px);"
                        @endif
                        @class([
                            'relative aspect-[1/0.85] w-full rounded-xl transition-all duration-300 ease-out flex items-center justify-center text-[13px] font-bold outline-none focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-primary)]',
                            'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] z-10' => $cell['selected'] && $cell['available'],
                            'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_80%,transparent)]' => !$cell['selected'] && $cell['available'] && $cell['isToday'],
                            'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)]' => !$cell['selected'] && $cell['available'] && !$cell['isToday'],
                            'bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_60%,transparent)] text-[var(--md-sys-color-on-surface-variant)]/40 cursor-default line-through' => !$cell['available'] && $cell['reason'] === 'day_off',
                            'bg-[var(--md-sys-color-surface-container-low)] text-[var(--md-sys-color-on-surface-variant)]/70 hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_8%,transparent)] cursor-default grayscale opacity-75' => !$cell['available'] && $cell['reason'] === 'past',
                            'bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-low)_40%,transparent)] text-[var(--md-sys-color-on-surface-variant)]/30 cursor-default' => !$cell['available'] && $cell['reason'] === 'window',
                            'text-[var(--md-sys-color-error)] cursor-default font-bold' => !$cell['available'] && $cell['reason'] === 'booked',
                        ])
                    >
                        {{ convertToPersian((string) $cell['day']) }}
                    </button>
                @endif
            @endforeach
        </div>
    </div>

    @if(! $isFullDayTab)
        @include('livewire.dashboard.reservation.time-rail')
    @endif

    @include('livewire.dashboard.reservation.facets', ['panelKey' => 'booking'])

    @include('livewire.dashboard.reservation.recurring')

    <div wire:key="reservation-avantgarde-hints" class="flex flex-wrap gap-2">
        @if($this->selectedDuration !== null)
            @php($dur = $this->selectedDuration)
            <span wire:key="reservation-hint-duration" class="contents">
                @include('livewire.dashboard.reservation.chip', ['chip' => ['icon' => 'hourglass_empty', 'text' => $dur['text'], 'tone' => $dur['valid'] ? 'info' : 'danger']])
            </span>
        @endif

        @if($this->bookingBlockReason !== null)
            <span wire:key="reservation-hint-block" class="contents">
                @include('livewire.dashboard.reservation.chip', ['chip' => ['icon' => 'block', 'text' => $this->bookingBlockReason, 'tone' => 'danger', 'class' => '!whitespace-normal']])
            </span>
        @endif
    </div>
