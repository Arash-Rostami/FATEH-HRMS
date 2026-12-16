@php
    $name = $presenter->fileName($file);
    $isImage = $presenter->isImagePath($file['file'] ?? null);
@endphp

@if($isImage)
    <a wire:key="{{ $prefix }}-img-{{ $index }}" href="{{ $file['file_url'] }}"
       data-fancybox="{{ $group }}" data-caption="{{ $name }}" title="{{ $name }}" aria-label="مشاهدهٔ {{ $name }}"
       class="group flex flex-col items-center justify-center w-24 h-24 rounded-xl transition-all overflow-hidden relative focus:outline-none focus:ring-2 focus:ring-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-surface-container-highest)]">
        <img src="{{ $file['file_url'] }}" alt="{{ $name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
        <div class="absolute inset-0 bg-black/50 max-sm:opacity-100 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center backdrop-blur-[2px]">
            <span class="material-symbols-rounded text-white text-[24px]">zoom_in</span>
        </div>
        <span class="absolute bottom-0 inset-x-0 px-1.5 py-1 text-[9px] font-bold text-white bg-gradient-to-t from-black/55 to-transparent truncate text-left" dir="ltr">{{ $name }}</span>
    </a>
@else
    <x-ui.buttons.form
        wire:key="{{ $prefix }}-doc-{{ $index }}"
        href="{{ $file['file_url'] }}"
        target="_blank"
        title="{{ $name }}"
        variant="tonal"
        icon="description"
        class="max-w-full"
    >
        <span class="truncate max-w-[160px]" dir="auto">{{ $name }}</span>
        <span class="material-symbols-rounded text-[16px] text-[var(--md-sys-color-on-surface-variant)] opacity-60">open_in_new</span>
    </x-ui.buttons.form>
@endif
