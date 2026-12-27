<div data-voice data-secs="{{ $secs }}" data-name="{{ $name ?? '' }}" dir="ltr" wire:ignore x-on:click.stop x-on:pointerdown.stop x-on:voice-listened="{{ ($listen ?? false) ? "\$wire.markListened({$messageId}, {$index})" : '' }}" class="flex items-center gap-1.5 w-[260px] max-w-full">
    <x-ui.buttons.form variant="none" size="sm-icon" data-voice-play class="flex-shrink-0 {{ $tone }}" aria-label="پخش یا توقف" title="پخش / توقف">
        <span data-voice-icon="play" class="material-symbols-rounded text-[18px] font-fill">play_arrow</span>
        <span data-voice-icon="pause" class="material-symbols-rounded text-[18px] font-fill !hidden">pause</span>
    </x-ui.buttons.form>
    <x-ui.buttons.form variant="none" size="sm-icon" data-voice-speed class="flex-shrink-0 text-[11px] font-bold {{ $tone }}" aria-label="سرعت پخش" title="سرعت پخش">۱×</x-ui.buttons.form>
    @isset($messageId)
        <x-ui.buttons.form variant="none" size="sm-icon" wire:click="downloadAttachment({{ $messageId }}, {{ $index }})" class="flex-shrink-0 {{ $tone }}" aria-label="دانلود" title="دانلود">
            <span class="material-symbols-rounded text-[18px]">download</span>
        </x-ui.buttons.form>
    @endisset
    <span @class(['flex-1 min-w-0', 'order-first' => !isset($messageId)])>
        <input type="range" data-voice-seek min="0" max="100" value="0" aria-label="جابه‌جایی در صدا" class="block w-full h-4 cursor-pointer accent-current">
        <span data-voice-time class="block text-[10px] leading-none tabular-nums opacity-80">{{ convertToPersian(sprintf('%02d:%02d', intdiv($secs, 60), $secs % 60)) }}</span>
    </span>
    <audio preload="none" @isset($src) src="{{ $src }}" @endisset class="hidden"></audio>
</div>
