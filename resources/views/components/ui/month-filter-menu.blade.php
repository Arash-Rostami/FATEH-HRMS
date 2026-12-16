@props([
    'months',
    'allLabel' => 'همه ماه‌ها',
])

@if($months->isNotEmpty())
    <div wire:key="month-filter-menu" x-data="{ keys: [] }" x-effect="keys = @js($months->pluck('key')->values())" x-on:click.stop class="flex items-center gap-1 px-1 py-1">
        <button type="button" title="ماه جدیدتر" aria-label="ماه جدیدتر"
                @click="month = keys[keys.indexOf(month) - 1] ?? ''"
                :disabled="!month"
                class="flex h-10 w-10 md:h-8 md:w-8 shrink-0 items-center justify-center rounded-xl text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)]/50 disabled:opacity-30 disabled:pointer-events-none transition-colors">
            <span class="material-symbols-rounded text-[18px]">chevron_right</span>
        </button>

        <div class="flex min-w-0 flex-1 items-center justify-center gap-1.5 text-xs font-medium text-[var(--md-sys-color-on-surface)]">
            <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-primary)]">calendar_month</span>
            <span class="truncate" x-text="month || @js($allLabel)"></span>
        </div>

        <button type="button" title="ماه قدیمی‌تر" aria-label="ماه قدیمی‌تر"
                @click="month = keys[(month ? keys.indexOf(month) : -1) + 1]"
                :disabled="!!month && keys.indexOf(month) >= keys.length - 1"
                class="flex h-10 w-10 md:h-8 md:w-8 shrink-0 items-center justify-center rounded-xl text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)]/50 disabled:opacity-30 disabled:pointer-events-none transition-colors">
            <span class="material-symbols-rounded text-[18px]">chevron_left</span>
        </button>
    </div>
@endif
