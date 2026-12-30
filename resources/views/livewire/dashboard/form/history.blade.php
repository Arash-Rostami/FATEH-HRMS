<div class="mt-6 flex flex-col gap-2">
    <x-ui.title icon="history" title="تاریخچه" flush/>
    @foreach($history as $entry)
        <div wire:key="form-history-{{ $loop->remaining }}" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold text-[var(--md-sys-color-on-surface)]">{{ $entry['label'] }} · {{ $entry['name'] }}</span>
                <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">{{ $entry['date'] }}</span>
            </div>
            @if($entry['note'])
                <p wire:key="form-history-note-{{ $loop->remaining }}" dir="auto" class="mt-1 text-xs text-[var(--md-sys-color-on-surface-variant)] whitespace-pre-wrap wrap-break-word">{{ $entry['note'] }}</p>
            @endif
        </div>
    @endforeach
</div>
