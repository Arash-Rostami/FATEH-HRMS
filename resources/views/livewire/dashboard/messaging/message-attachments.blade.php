@if(count($msg['attachments']))
    <div @class(['flex flex-wrap gap-1.5', 'mt-2' => $msg['body'] !== ''])>
        @foreach($msg['attachments'] as $i => $att)
            @if($att['is_image'])
                <a href="{{ $att['url'] }}" target="_blank" rel="noopener" data-type="image" data-fancybox="msg-{{ $msg['id'] }}" data-caption="{{ $att['name'] }}"
                   class="block w-32 h-32 rounded-lg overflow-hidden bg-[var(--md-sys-color-surface-container-highest)]">
                    <img src="{{ $att['url'] }}" alt="{{ $att['name'] }}" loading="lazy"
                         class="w-full h-full object-cover">
                </a>
            @elseif(!empty($att['voice_label']))
                @include('livewire.dashboard.messaging.voice-player', [
                    'src' => $att['url'],
                    'secs' => $att['voice_secs'],
                    'messageId' => $msg['id'],
                    'index' => $i,
                    'listen' => ($listenable ?? false) && (!$msg['is_mine'] || ($ownCounts ?? false)) && empty($att['heard']),
                    'tone' => $msg['is_mine'] ? 'bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_12%,transparent)]' : 'bg-[color-mix(in_srgb,var(--md-sys-color-primary)_8%,transparent)]',
                ])
            @else
                <div class="flex flex-col items-start gap-1 max-w-full">
                @if($att['is_voice'] ?? false)
                    <audio controls preload="none" src="{{ $att['url'] }}" x-on:click.stop x-on:pointerdown.stop class="w-[220px] max-w-full h-8 rounded-lg [&::-webkit-media-controls-enclosure]:rounded-lg"></audio>
                @endif
                <button type="button"
                        wire:click="downloadAttachment({{ $msg['id'] }}, {{ $i }})"
                        @class([
                            'grow self-stretch flex items-center gap-2 px-2.5 py-2 rounded-lg max-w-[220px] transition-colors text-right',
                            'bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_12%,transparent)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_18%,transparent)]' => $msg['is_mine'],
                            'bg-[color-mix(in_srgb,var(--md-sys-color-primary)_6%,transparent)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_12%,transparent)]' => !$msg['is_mine'],
                        ])>
                        <span class="material-symbols-rounded text-[18px] flex-shrink-0">description</span>
                        <span class="min-w-0">
                            <span class="block text-[11px] font-medium truncate">{{ $att['name'] }}</span>
                            <span class="block text-[9px] opacity-70">{{ $att['size_label'] }}</span>
                        </span>
                        <span class="material-symbols-rounded text-[15px] flex-shrink-0 opacity-70">download</span>
                </button>
                </div>
            @endif
        @endforeach
    </div>
@endif
