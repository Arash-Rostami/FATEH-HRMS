@if($this->photos->isNotEmpty())
<div wire:key="gallery-wall-list" class="contents">
    <div x-show="month && visibleCount === 0 && !(onlySaved && $store.pinned.isEmpty('gallery'))" x-cloak>
        <x-ui.empty icon="filter_alt_off" title="موردی در این ماه یافت نشد"/>
    </div>

    <div class="columns-1 sm:columns-3 md:columns-4 lg:columns-5 gap-4 [column-fill:balance]">
        @foreach($this->photos as $photo)
            @php($w = $presenter->wallCardData($photo))
            <div wire:key="wall-{{ $photo->id }}"
                 data-photo-id="{{ $photo->id }}"
                 x-show="(!month || month === @js($w['monthKey'])) && (!onlySaved || $store.pinned.isPinned({{ $photo->id }}, 'gallery'))"
                 class="mb-4 break-inside-avoid relative group group/wall rounded-2xl overflow-hidden shadow-sm bg-[var(--md-sys-color-surface)] transition-all duration-300">
                <x-ui.card-bar/>
                @if($w['lead'])
                    <a href="{{ $w['lead'] }}" @if(str_ends_with(strtolower($w['lead']), '.mov')) data-html5video-format="video/mp4" @endif @if($w['leadIsVideo']) data-type="html5video" @endif data-fancybox="gallery-wall-{{ $photo->id }}" draggable="false" class="block relative overflow-hidden">
                        @if($w['leadIsVideo'])
                            <video preload="none" :preload="view === 'wall' ? 'metadata' : 'none'" muted playsinline src="{{ $w['lead'] }}#t=0.1" class="w-full h-auto object-cover transition-transform duration-500 group-hover/wall:scale-105"></video>
                            <div class="absolute inset-0 bg-gradient-to-b from-black/35 via-transparent to-black/55 pointer-events-none"></div>
                            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                <span class="w-12 h-12 rounded-full bg-[var(--md-sys-color-primary)]/90 text-[var(--md-sys-color-on-primary)] flex items-center justify-center shadow-lg ring-4 ring-white/15 transition-transform duration-300 group-hover:scale-110">
                                    <span class="material-symbols-rounded text-2xl" style="margin-inline-start: 2px">play_arrow</span>
                                </span>
                            </div>
                        @else
                            <img src="{{ $w['lead'] }}" alt="{{ $photo->title }}" class="w-full h-auto object-cover transition-transform duration-500 group-hover/wall:scale-105" draggable="false" loading="lazy" decoding="async" fetchpriority="{{ $presenter->fetchPriority($loop->first) }}">
                        @endif
                        @if($w['extraCount'] > 1)
                            <span class="absolute top-2 left-2 z-10 flex items-center gap-0.5 px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-surface)]/90 text-[var(--md-sys-color-on-surface-variant)] text-[10px] font-bold backdrop-blur">
                                <span class="material-symbols-rounded text-[12px]">photo_library</span>
                                <span>+{{ convertToPersian($w['extraCount'] - 1) }}</span>
                            </span>
                        @endif
                        @if($w['department'])
                            <span class="absolute top-2 right-2 z-10 px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-surface)]/90 text-[var(--md-sys-color-on-surface-variant)] text-[10px] font-medium backdrop-blur opacity-0 group-hover/wall:opacity-100 transition-opacity duration-300">{{ $w['department'] }}</span>
                        @endif
                    </a>
                    @foreach($w['rest'] as $link)
                        <a href="{{ $link['url'] }}" @if(str_ends_with(strtolower($link['url']), '.mov')) data-html5video-format="video/mp4" @endif @if($link['isVideo']) data-type="html5video" @else data-thumb="{{ $link['url'] }}" @endif data-fancybox="gallery-wall-{{ $photo->id }}" class="hidden"></a>
                    @endforeach
                @else
                    <div class="w-full aspect-square flex items-center justify-center bg-[var(--md-sys-color-surface-variant)]/40">
                        <span class="material-symbols-rounded text-5xl text-[var(--md-sys-color-on-surface-variant)] opacity-40">photo_library</span>
                    </div>
                @endif
                <div class="p-2 flex items-center justify-between gap-2">
                    <div class="min-w-0 space-y-0.5">
                        <p class="text-xs font-bold text-[var(--md-sys-color-on-surface)] line-clamp-1">{{ $photo->title }}</p>
                        <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">{{ $w['dateLabel'] }}</p>
                    </div>
                    <x-ui.buttons.bookmark :id="$photo->id" scope="gallery" class="shrink-0"/>
                </div>
            </div>
        @endforeach
    </div>

    @if($this->hasMorePages)
        <x-ui.buttons.load-more page wire:key="gallery-wall-load-more" x-show="!onlySaved || !$store.pinned.isEmpty('gallery')" action="loadMore" />
    @endif
</div>
@else
    <div wire:key="gallery-wall-empty" class="w-full h-full">
        <x-ui.empty icon="photo_library" title="گالری هنوز خالی است" description="هنوز هیچ محتوایی بارگذاری نشده است." variant="list" :fill="true"/>
    </div>
@endif