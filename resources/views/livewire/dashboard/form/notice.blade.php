<x-ui.notice-card icon="{{ $notice['action'] === 'returned' ? 'undo' : 'block' }}" class="!bg-[var(--md-sys-color-surface-container-highest)] !shadow-none">
    <p class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $notice['label'] }} · {{ $notice['name'] }}</p>
    <p dir="auto" class="mt-1 text-sm text-[var(--md-sys-color-on-surface)] whitespace-pre-wrap wrap-break-word">{{ $notice['note'] }}</p>
</x-ui.notice-card>
