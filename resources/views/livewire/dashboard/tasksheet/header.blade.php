@if($this->rangeInvalid)
    <p wire:key="tasksheet-range-invalid" class="text-xs text-[var(--md-sys-color-error)] print:hidden">تاریخ شروع و پایان را کامل و درست وارد کنید. تا آن زمان، بازهٔ معتبر قبلی یا این ماه نمایش داده می‌شود.</p>
@endif

@if($readOnly)
    @if($scopeProjectId)
        <div wire:key="tasksheet-scope-chip-readonly" class="print:hidden">
            <x-ui.badge variant="info">فقط جدول این پروژه</x-ui.badge>
            <p class="mt-2 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">فهرست جزئیات به این پروژه محدود شده است. خلاصهٔ گزارش، فعالیت‌ها و خروجی اکسل همچنان کل گزارش را نشان می‌دهند.</p>
        </div>
    @endif
    <div wire:key="tasksheet-shared-header" class="flex items-center gap-2 rounded-2xl bg-[var(--md-sys-color-surface)] px-4 py-3 text-sm text-[var(--md-sys-color-on-surface-variant)] shadow-sm">
        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]">visibility</span>
        این گزارش برای مشاهده است؛ نمی‌توانید بازهٔ آن را تغییر دهید. {{ $presenter->windowStatement($windowStart, $windowEnd) }}
    </div>
@else
    <x-ui.tools-panel wire:key="tasksheet-personal-header" class="print:hidden !overflow-visible [&>div:first-child]:inset-x-4"
                      :hint="$presenter->toolsHint($report, $windowStart, $windowEnd, $preset, $this->viewingBaseline, $scopeProjectId)">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.forms.date-span-popover apply="setCustomRange" :clear="false" :basisOptions="false" :active="$preset === 'custom'"/>

            @foreach($presenter::PRESET_LABELS as $value => $label)
                <x-ui.buttons.form wire:key="tasksheet-preset-{{ $value }}" wire:click="setPreset('{{ $value }}')" :variant="$preset === $value ? 'primary' : 'tonal'">{{ $label }}</x-ui.buttons.form>
            @endforeach
        </div>

        <div wire:key="tasksheet-report-notes" class="flex flex-col gap-3">
            <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $presenter->windowStatement($windowStart, $windowEnd) }}</p>
            @include('livewire.dashboard.tasksheet.notes')
        </div>

        @if($scopeProjectId)
            <div wire:key="tasksheet-scope-chip">
                <x-ui.badge variant="info" class="gap-1.5">
                    فقط جدول این پروژه
                    <button type="button" wire:click="clearScope" title="نمایش همهٔ پروژه‌ها" class="inline-flex items-center">
                        <span class="material-symbols-rounded text-[14px]">close</span>
                    </button>
                </x-ui.badge>
                <p class="mt-2 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">فهرست جزئیات به این پروژه محدود شده است. خلاصهٔ گزارش، فعالیت‌ها و خروجی اکسل همچنان کل گزارش را نشان می‌دهند.</p>
            </div>
        @endif
    </x-ui.tools-panel>
@endif
