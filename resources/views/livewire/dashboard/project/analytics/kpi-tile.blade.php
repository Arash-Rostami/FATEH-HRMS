<div class="flex sm:flex-1 sm:min-w-0 items-center max-sm:flex-col max-sm:text-center gap-2.5 max-sm:gap-1.5 p-2.5 rounded-xl bg-[var(--md-sys-color-surface-container-highest)]">
    <div class="flex items-center justify-center w-8 h-8 rounded-lg {{ $presenter->chartTone($kpi['tone']) }} shrink-0">
        <span class="material-symbols-rounded text-base" aria-hidden="true">{{ $kpi['icon'] }}</span>
    </div>
    <div class="flex flex-col min-w-0 max-sm:items-center">
        <span class="text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] truncate max-sm:whitespace-normal max-sm:leading-tight">{{ $kpi['label'] }}</span>
        <span class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ convertToPersian($kpi['value']) }}</span>
    </div>
</div>
