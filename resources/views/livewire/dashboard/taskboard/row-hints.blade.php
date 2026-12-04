@if($r['micro'])
    <span wire:key="{{ $kp }}-micro" class="inline-flex shrink-0 items-center gap-1 tabular-nums">
        <span class="h-1.5 w-10 overflow-hidden rounded-full bg-[var(--md-sys-color-surface-variant)]"><span class="block h-full rounded-full {{ $r['micro']['fill'] }}" style="width: {{ $r['micro']['pct'] }}%"></span></span>
        {{ $r['micro']['count'] }}
    </span>
@endif
@if($r['stale'] && ! ($hideStale ?? false))
    <span wire:key="{{ $kp }}-stale" title="{{ $r['stale'] }}" class="material-symbols-rounded shrink-0 cursor-default text-[12px] leading-none opacity-40">hourglass_top</span>
@endif
