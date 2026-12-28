<div wire:key="feed-lottery-winner-{{ $winner['user_id'] }}" class="flex items-center gap-2.5 rounded-xl bg-[var(--md-sys-color-surface)] px-3 py-2.5 text-[13px] text-[var(--md-sys-color-on-surface)]">
    <x-ui.avatar size="sm" :existingImage="$winner['avatar']" :alt="$winner['name']"/>
    <span @class(['font-medium truncate', 'line-through opacity-60' => $winner['absent_at']])>{{ $winner['name'] }}</span>
    @if($winner['absent_at'])
        <x-ui.badge wire:key="feed-lottery-absent" variant="danger" compact>غایب</x-ui.badge>
    @endif
    <span class="ms-auto shrink-0 text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]">برندهٔ {{ convertToPersian($order) }}</span>
</div>
