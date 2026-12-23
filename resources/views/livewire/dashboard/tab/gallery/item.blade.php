@php($item = $presenter->itemData($photo))

<div
    data-rf="gallery-{{ $photo->id }}"
    x-data="{ titleExpanded: false, captionExpanded: false }"
    class="flex flex-col bg-[var(--md-sys-color-surface)] rounded-2xl overflow-hidden shadow-sm relative group transition-all duration-300"
    :class="{
        'h-2/3 max-md:h-auto': !titleExpanded && !captionExpanded,
        'min-h-[66%] max-md:min-h-0': titleExpanded || captionExpanded,
    }">

    <x-ui.card-bar active-expr="activeId == {{ $photo->id }}"/>

    {{-- Header --}}
    <div class="flex items-center justify-between mb-2 px-4 pt-4 shrink-0">
        <div class="flex flex-col items-start gap-1 min-w-0">
            <h3 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] leading-tight max-w-[200px] overflow-hidden transition-[max-height] duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]"
                :style="titleExpanded ? ('max-height:' + $el.scrollHeight + 'px') : 'max-height: 2.4rem'">
                {{ $photo->title }}
            </h3>
            @if($item['longTitle'])
                <button type="button" @click="titleExpanded = !titleExpanded" class="text-[var(--md-sys-color-primary)] text-[11px] font-medium flex items-center gap-0.5 select-none rounded-lg px-2 py-0.5 -mx-2 transition-colors duration-200 hover:bg-[var(--md-sys-color-primary-container)]/50">
                    <span class="material-symbols-rounded text-[12px] transition-transform duration-300" :class="titleExpanded ? 'rotate-180' : ''">expand_more</span>
                    <span x-text="titleExpanded ? 'بستن' : 'مشاهده بیشتر'"></span>
                </button>
            @endif
            <span class="text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)]">
                {{ toJalali($photo->event_date, 'j F Y') }}
            </span>
        </div>
        <div class="flex items-center gap-1 shrink-0">
            <x-ui.buttons.bookmark :id="$photo->id" scope="gallery"/>
            <div
                title="{{ $item['scope']['label'] }}"
                class="w-8 h-8 rounded-lg bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] flex items-center justify-center shadow-sm cursor-help">
                <span class="material-symbols-rounded text-base">{{ $item['scope']['icon'] }}</span>
            </div>
        </div>
    </div>

    {{-- Collage --}}
    <div
        class="flex-1 relative flex items-center justify-center min-h-[216px] md:min-h-[232px] w-full perspective-1000 py-2">
        @foreach($item['cells'] as $cell)
            <a href="{{ $cell['url'] }}" draggable="false"
               @if(str_ends_with(strtolower($cell['url']), '.mov')) data-html5video-format="video/mp4" @endif
               @if($cell['isVideo']) data-type="html5video" @endif
               data-fancybox="gallery-{{ $photo->id }}"
               class="collage-item absolute w-44 h-44 md:w-64 md:h-64 rounded-xl overflow-hidden cursor-pointer {{ $cell['transform']['z'] }} {{ $cell['transform']['rotate'] }} {{ $cell['transform']['hover'] }} bg-[var(--md-sys-color-surface-container-highest)]"
            >
                @if($cell['isVideo'])
                    <div
                        x-data="{ duration: null }"
                        @mouseenter="galleryPreviewPlay($refs.vid)"
                        @mouseleave="galleryPreviewStop($refs.vid)"
                        class="relative w-full h-full bg-black"
                    >
                        <video
                            x-ref="vid"
                            preload="none"
                            :preload="view === 'filmstrip' ? 'metadata' : 'none'"
                            muted
                            playsinline
                            src="{{ $cell['url'] }}#t=0.1"
                            class="w-full h-full object-cover"
                            @loadedmetadata="duration = $el.duration"
                        ></video>
                        <div class="absolute inset-0 bg-gradient-to-b from-black/35 via-transparent to-black/55 pointer-events-none"></div>
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <span class="w-12 h-12 rounded-full bg-[var(--md-sys-color-primary)]/90 text-[var(--md-sys-color-on-primary)] flex items-center justify-center shadow-lg ring-4 ring-white/15 transition-transform duration-300 group-hover:scale-110">
                                <span class="material-symbols-rounded text-2xl" style="margin-inline-start: 2px">play_arrow</span>
                            </span>
                        </div>
                        <span class="absolute top-2 left-2 z-10 px-2 py-0.5 rounded-lg bg-black/55 text-white text-[10px] font-bold tracking-wide backdrop-blur-sm">
                            {{ __('resources/gallery/strings.fields.video_badge') }}
                        </span>
                        <span
                            x-show="duration"
                            x-cloak
                            class="absolute bottom-2 right-2 z-10 px-2 py-0.5 rounded-lg bg-black/55 text-white text-[10px] font-medium backdrop-blur-sm"
                            x-text="duration ? formatDuration(duration) : ''"
                        ></span>
                    </div>
                @else
                    <img src="{{ $cell['url'] }}" alt="{{ $photo->title }}" class="w-full h-full object-cover" draggable="false" loading="lazy" decoding="async" fetchpriority="{{ $priority }}">
                @endif
            </a>
        @endforeach

        @if($item['hiddenImageCount'] > 0)
            <div
                class="absolute bottom-4 right-4 z-30 bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] rounded-lg px-3 py-1 text-xs font-bold shadow-lg">
                +{{ convertToPersian($item['hiddenImageCount']) }}
            </div>
        @endif
    </div>

    {{-- Hidden items for Fancybox --}}
    <div class="hidden">
        @foreach($item['hiddenLinks'] as $link)
            <a href="{{ $link['url'] }}"
               @if(str_ends_with(strtolower($link['url']), '.mov')) data-html5video-format="video/mp4" @endif
               @if($link['isVideo']) data-type="html5video" @else data-thumb="{{ $link['url'] }}" @endif
               data-fancybox="gallery-{{ $photo->id }}"></a>
        @endforeach
    </div>

    @if($item['caption'] !== null)
        <div class="mt-auto shrink-0 relative z-20 px-4 pb-4 pt-3 border-t border-[var(--md-sys-color-outline-variant)]/20">
            <div class="relative overflow-hidden transition-[max-height] duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]"
                 :style="captionExpanded ? ('max-height:' + $el.scrollHeight + 'px') : 'max-height: 2.6rem'">
                <p class="text-[var(--md-sys-color-on-surface-variant)] text-xs leading-relaxed font-light opacity-80">{{ $item['caption'] }}</p>
                @if($item['longCaption'])
                    <div x-show="!captionExpanded" x-transition.opacity.duration.200ms class="absolute bottom-0 inset-x-0 h-6 pointer-events-none bg-gradient-to-t from-[var(--md-sys-color-surface)] to-transparent"></div>
                @endif
            </div>
            @if($item['longCaption'])
                <button type="button" @click="captionExpanded = !captionExpanded" class="text-[var(--md-sys-color-primary)] text-[11px] font-medium mt-2 flex items-center gap-0.5 select-none rounded-lg px-2 py-0.5 -mx-2 transition-colors duration-200 hover:bg-[var(--md-sys-color-primary-container)]/50">
                    <span class="material-symbols-rounded text-[12px] transition-transform duration-300" :class="captionExpanded ? 'rotate-180' : ''">expand_more</span>
                    <span x-text="captionExpanded ? 'بستن' : 'مشاهده بیشتر'"></span>
                </button>
            @endif
        </div>
    @endif
</div>
