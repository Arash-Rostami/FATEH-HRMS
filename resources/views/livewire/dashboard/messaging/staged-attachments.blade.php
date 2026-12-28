@use('App\Services\Messaging\AttachmentScreening')
@if(count($composer->attachments))
    <div wire:key="{{ $room }}-staged-attachments" x-show="!autoSending" class="flex flex-wrap items-center gap-1.5 mx-4 mt-3 px-3 py-2 rounded-xl bg-[var(--md-sys-color-surface-container-highest)]">
        @foreach($composer->attachments as $i => $file)
            <div wire:key="staged-attachment-{{ $file->getFilename() }}"
                 class="flex items-center gap-1.5 ps-1 pe-2 py-0.5 rounded-lg has-[[data-voice]]:py-1 has-[[data-voice]]:rounded-xl has-[[data-voice]]:gap-4 has-[[data-voice]]:[&>button]:!w-8 has-[[data-voice]]:[&>button]:!h-8 has-[[data-voice]]:[&>button>.material-symbols-rounded]:!text-[18px] max-w-full bg-[var(--md-sys-color-surface-container-highest)]">
                @if(AttachmentScreening::isRecording($file->getClientOriginalName()))
                    @include('livewire.dashboard.messaging.voice-player', [
                        'name' => $file->getClientOriginalName() . ':' . $file->getSize(),
                        'secs' => AttachmentScreening::voiceSeconds($file->getClientOriginalName()),
                        'messageId' => null,
                        'tone' => 'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]',
                    ])
                @else
                    @if(str_starts_with($file->getMimeType() ?? '', 'image/'))
                        <img src="{{ $file->temporaryUrl() }}" class="w-5 h-5 rounded-lg object-cover flex-shrink-0" alt="">
                    @else
                        <span class="material-symbols-rounded text-[13px] flex-shrink-0 text-[var(--md-sys-color-on-surface-variant)]">description</span>
                    @endif
                    <span class="text-[10px] font-medium truncate max-w-[140px] text-[var(--md-sys-color-on-surface)]">{{ $file->getClientOriginalName() }}</span>
                @endif
                <x-ui.modals.close-button close="" wire:click="removeAttachment({{ $i }})" label="حذف فایل" size="sm"/>
            </div>
        @endforeach
        @if(count($composer->attachments) > 3)
            <x-ui.buttons.form variant="ghost" size="sm" wire:click="clearAttachments" x-bind:disabled="uploading > 0" wire:key="{{ $room }}-clear-attachments">حذف همه</x-ui.buttons.form>
        @endif
    </div>
@endif
