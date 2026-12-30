@if($items)
    <ul wire:key="form-files-{{ $group }}" class="flex flex-col gap-2">
        @foreach($items as $file)
            <li wire:key="form-file-{{ $file['id'] }}" class="flex items-center gap-3 rounded-xl {{ str_contains($group, '.') ? 'bg-[var(--md-sys-color-surface)]' : 'bg-[var(--md-sys-color-surface-container-highest)]' }} p-2.5">
                <div class="grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-xl bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                    @if($file['image'])
                        <a wire:key="form-file-image" href="{{ $file['url'] }}" data-fancybox="form-{{ $group }}" data-type="image" class="block h-full w-full" aria-label="پیش‌نمایش">
                            <img src="{{ $file['url'] }}" alt="" loading="lazy" class="h-full w-full object-cover">
                        </a>
                    @else
                        <span wire:key="form-file-icon" class="material-symbols-rounded text-[22px]">draft</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold" dir="auto">{{ $file['name'] }}</p>
                    <p class="text-xs text-[var(--md-sys-color-on-surface-variant)]">{{ $file['size'] }}</p>
                </div>
                <x-ui.buttons.form variant="tonal" size="sm-icon" icon="download" href="{{ $file['url'] }}" download title="دریافت" aria-label="دریافت"/>
                @if($removable)
                    <div wire:key="form-file-remove" class="contents">
                        <x-ui.modals.close-button close="{{ confirmDialog('removeFile', 'حذف فایل', 'فایل حذف می‌شود. مطمئن هستید؟', $file['id'], 'dispatch', 'danger') }}" label="حذف"
                                                  wire:loading.attr="disabled" wire:target="removeFile" x-bind:disabled="uploading > 0"
                                                  class="sm:!w-8 sm:!h-8 disabled:opacity-50 [&>span:last-child]:!text-[18px]"/>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
