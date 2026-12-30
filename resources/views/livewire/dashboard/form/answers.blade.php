<dl class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    @foreach($items as $item)
        <div wire:key="form-answer-{{ $item['spot'] }}" @class(['min-w-0', 'lg:col-span-2' => $item['wide']])>
            @if($item['type'] === 'heading')
                <dt wire:key="form-answer-heading" class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $item['label'] }}</dt>
            @else
                <div wire:key="form-answer-value" class="flex flex-col gap-1">
                    <dt class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $item['label'] }}</dt>
                    @if($item['type'] === 'rows')
                        <dd wire:key="form-answer-rows" class="flex flex-col gap-2">
                            @forelse($item['rows'] as $row)
                                <div wire:key="form-answer-row-{{ $item['spot'] }}-{{ $loop->index }}" class="rounded-xl bg-[var(--md-sys-color-surface-container-highest)] p-3">
                                    @include('livewire.dashboard.form.answers', ['items' => $row])
                                </div>
                            @empty
                                <span wire:key="form-answer-rows-empty" class="text-sm">—</span>
                            @endforelse
                        </dd>
                    @elseif($item['type'] === 'file')
                        <dd wire:key="form-answer-files">
                            @if($item['files'])
                                @include('livewire.dashboard.form.files', ['items' => $item['files'], 'removable' => false, 'group' => $item['spot']])
                            @else
                                <span wire:key="form-answer-files-empty" class="text-sm">—</span>
                            @endif
                        </dd>
                    @else
                        <dd wire:key="form-answer-text" dir="auto" class="text-sm text-[var(--md-sys-color-on-surface)] whitespace-pre-wrap wrap-break-word">{{ $item['text'] ?? '—' }}</dd>
                    @endif
                    @if($item['hint'])
                        <dd wire:key="form-answer-hint" class="text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ $item['hint'] }}</dd>
                    @endif
                </div>
            @endif
        </div>
    @endforeach
</dl>
