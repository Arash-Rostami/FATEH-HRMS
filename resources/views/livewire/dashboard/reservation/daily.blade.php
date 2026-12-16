<x-ui.modals.action
    wire:model="dailyOpen"
    title="رزروهای همکاران"
    content-class="modal-docked !w-full md:!w-[64rem] !max-w-[96vw]"
    :readonly="true"
>
    <div dir="rtl"
         class="modal-inner-card !w-full !max-w-none !p-0 overflow-hidden">

        @if($dailyOpen)
            @php($data = $this->dailyData)
            @php($dailyHint = collect([$data['label'], convertToPersian((string) $data['total']).' رزرو', ! empty($daily['mine']) ? 'فقط رزروهای من' : null, ($daily['type'] ?? 'all') !== 'all' ? 'فیلتر نوع' : null, filled($daily['search'] ?? '') ? 'جست‌وجو' : null])->filter()->implode(' · '))
            <div wire:key="reservation-daily-controls" class="p-4 pb-0 sm:p-5 sm:pb-0">
                <x-ui.tools-panel wire:key="reservation-daily-tools" icon="filter_list" title="نمایش رزروها" :hint="$dailyHint">
                    <div class="overflow-x-auto custom-scrollbar">
                        <x-ui.buttons.tab-selector :tabs="$dailyQuickTabs" class="!mb-0" />
                    </div>

                    <p class="max-md:hidden text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">از منوی «ارتباط» برای هماهنگی با همکار استفاده کنید. فرستادن درخواست، رزرو او را تغییر نمی‌دهد.</p>

                    <div x-show="$wire.daily.preset === 'custom'" x-cloak>
                        @include('livewire.dashboard.reservation.daily-range', ['monthOptions' => $dailyMonthOptions, 'yearOptions' => $dailyYearOptions])
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(($daily['scope'] ?? 'day') !== 'custom')
                            <div wire:key="reservation-daily-nav" class="flex items-center gap-1">
                                <x-ui.buttons.form variant="tonal" size="icon" icon="chevron_right" wire:click="shiftDaily(-1)" title="قبلی" aria-label="بازهٔ قبلی" />
                                <x-ui.buttons.form variant="tonal" size="icon" icon="chevron_left" wire:click="shiftDaily(1)" title="بعدی" aria-label="بازهٔ بعدی" />
                            </div>
                        @endif
                        <span class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $data['label'] }}</span>
                        <x-ui.badge variant="info">{{ convertToPersian((string) $data['total']) }} رزرو · {{ convertToPersian((string) $data['resources']) }} مورد رزرو</x-ui.badge>
                        <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)] mr-auto max-md:mr-0 max-md:w-full max-md:justify-center">
                            <x-ui.forms.switch name="daily.mine" :live="true" />
                            <span>فقط رزروهای من</span>
                        </label>
                    </div>

                    <div class="flex flex-col gap-3">
                        <x-ui.forms.select label="نوع مورد رزرو" name="dailyType" wire:model.live="daily.type" icon="category">
                            <option value="all">همهٔ موارد</option>
                            @foreach($this->bookableTabs as $type)
                                <option value="{{ $type['id'] }}">{{ $type['label'] }}</option>
                            @endforeach
                        </x-ui.forms.select>
                        <x-ui.forms.search name="dailySearch" model="daily.search" placeholder="جستجو با نام مورد رزرو، مشخصات یا نام همکار" />
                    </div>
                </x-ui.tools-panel>
            </div>

            @include('livewire.dashboard.reservation.daily-rows')

            @if($data['shown'] > 0)
                <div wire:key="reservation-daily-footer" class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 border-t border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface)] px-4 py-3">
                    <span></span>
                    <div class="flex justify-center">
                        @if($data['more'])
                            <x-ui.buttons.load-more wire:key="reservation-daily-load-more" action="loadMoreDaily" compact />
                        @endif
                    </div>
                    <span class="justify-self-end text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]">
                        نمایش {{ convertToPersian((string) $data['shown']) }} از {{ convertToPersian((string) $data['total']) }} رزرو
                        @if($data['capped'])
                            · برای دیدن بقیه، بازه یا فیلتر را محدودتر کنید
                        @endif
                    </span>
                </div>
            @endif
        @endif
    </div>
</x-ui.modals.action>
