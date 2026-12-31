@props(['steps'])

<div {{ $attributes->class('flex items-start min-w-0 overflow-x-auto') }}>
    @foreach($steps as $i => $step)
        <div class="flex-1 min-w-12 flex flex-col items-center gap-2">
            <div class="flex items-center w-full">
                <div class="flex-1 h-[3px] rounded-full {{ $i === 0 ? 'invisible' : ($step['state'] !== 'upcoming' ? 'bg-[var(--md-sys-color-primary)]' : 'bg-[var(--md-sys-color-outline-variant)]/50') }}"></div>
                <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ match($step['state']) {
                    'done' => 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]',
                    'active' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-tertiary)]',
                    'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-error)]',
                    default => 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] opacity-70',
                } }}">
                    <span class="material-symbols-rounded text-[18px]">{{ $step['state'] === 'done' ? 'check' : $step['icon'] }}</span>
                </div>
                <div class="flex-1 h-[3px] rounded-full {{ $loop->last ? 'invisible' : (($steps[$i + 1]['state'] ?? 'upcoming') !== 'upcoming' ? 'bg-[var(--md-sys-color-primary)]' : 'bg-[var(--md-sys-color-outline-variant)]/50') }}"></div>
            </div>
            <span class="text-[11px] font-bold text-center leading-tight {{ $step['state'] === 'upcoming' ? 'text-[var(--md-sys-color-on-surface-variant)] opacity-70' : 'text-[var(--md-sys-color-on-surface)]' }}">{{ $step['label'] }}</span>
            <span class="text-[10px] text-center tabular-nums text-[var(--md-sys-color-on-surface-variant)]" dir="auto">{{ $step['meta'] ?? '—' }}</span>
        </div>
    @endforeach
</div>
