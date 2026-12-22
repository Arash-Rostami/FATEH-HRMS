@if($this->externalLinks->isNotEmpty())
    <section wire:key="links-external" class="relative group/section" x-data="{
            hasOverflow: false,
            checkScroll() {
                const el = this.$root.querySelector('[data-rail]');
                this.hasOverflow = !!el && el.scrollWidth > el.clientWidth;
            },
            scrollLeft() { this.$root.querySelector('[data-rail]').scrollBy({ left: -300, behavior: 'smooth' }); },
            scrollRight() { this.$root.querySelector('[data-rail]').scrollBy({ left: 300, behavior: 'smooth' }); }
        }"
             x-effect="view === 'rail' && {{ $this->externalLinks->count() }} && $nextTick(() => requestAnimationFrame(() => checkScroll()))"
             @resize.window="checkScroll">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6 px-1">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] flex items-center justify-center shadow-sm">
                    <span class="material-symbols-rounded text-xl">public</span>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-[var(--md-sys-color-on-surface)]"> خارجی</h3>
                </div>
            </div>

            {{-- Navigation Buttons --}}
            <div class="flex gap-2 transition-opacity duration-300" x-show="hasOverflow" x-cloak>
                <button @click="scrollRight"
                        class="w-8 h-8 rounded-lg bg-[var(--md-sys-color-surface-container-high)] hover:bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-surface)] hover:text-[var(--md-sys-color-on-secondary-container)] transition-colors shadow-sm flex items-center justify-center">
                    <span class="material-symbols-rounded text-xl">chevron_right</span>
                </button>
                <button @click="scrollLeft"
                        class="w-8 h-8 rounded-lg bg-[var(--md-sys-color-surface-container-high)] hover:bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-surface)] hover:text-[var(--md-sys-color-on-secondary-container)] transition-colors shadow-sm flex items-center justify-center">
                    <span class="material-symbols-rounded text-xl">chevron_left</span>
                </button>
            </div>
        </div>

        {{-- Cards Container --}}
        <div data-rail
             class="grid grid-cols-1 gap-3 md:flex md:overflow-x-auto md:snap-x md:snap-mandatory md:gap-5 md:pb-4 scrollbar-hide px-1 pt-1"
             style="-webkit-overflow-scrolling: touch;"
             @scroll.debounce.100ms="checkScroll"
        >
            @foreach($this->externalLinks as $link)
                @php
                    $d = $linkPresenter->cardData($link, 'external');
                    $pickedIcon = $d['pickedIcon'];
                @endphp
                <div wire:key="link-{{ $link->id }}" class="relative md:snap-start w-full md:shrink-0 md:w-40 group group/card">
                    <a data-rf="links-{{ $link->id }}"
                       href="{{ $d['resolved'] }}"
                       target="{{ $d['target'] }}"
                       @click="recordClick({{ $d['clickPayload'] }})"
                       @if($link->url_description) title="{{ $link->url_description }}" @endif
                       class="block cursor-pointer focus:outline-none"
                    >
                        <div
                            class="relative w-full aspect-[4/3] max-md:aspect-[16/7] rounded-2xl bg-[var(--md-sys-color-surface)] overflow-hidden shadow-sm transition-all duration-300 group-hover/card:-translate-y-1">
                            <x-ui.card-bar/>

                            {{-- Card Content --}}
                            <div
                                class="absolute inset-0 flex items-center justify-center bg-[var(--md-sys-color-surface-variant)]/30">
                                @if($link->image)
                                    <img src="{{ $link->image_url }}" loading="lazy"
                                         alt="{{ $link->image_description ?: $link->url_title }}"
                                         class="w-full h-full object-contain transition-transform duration-700 group-hover/card:scale-110"
                                         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex');"
                                    >
                                    <div class="hidden p-4 rounded-2xl bg-[var(--md-sys-color-secondary-container)]/50 text-[var(--md-sys-color-secondary)]">
                                        <span class="material-symbols-rounded text-4xl">{{ $d['glyph'] }}</span>
                                    </div>
                                @elseif($link->icon)
                                    <img src="{{ $link->icon_url }}" loading="lazy"
                                         alt="{{ $link->icon_description ?: $link->url_title }}"
                                         class="w-16 h-16 object-contain transition-transform duration-700 group-hover/card:scale-110"
                                    >
                                @elseif($pickedIcon)
                                    <div
                                        class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-[var(--md-sys-color-secondary)]">
                                        <div
                                            class="p-4 rounded-2xl bg-[var(--md-sys-color-secondary-container)]/50 group-hover/card:bg-[var(--md-sys-color-secondary-container)] transition-colors duration-300">
                                            <span class="material-symbols-rounded text-4xl" title="{{ $pickedIcon->getLabel() }}">{{ $pickedIcon->value }}</span>
                                        </div>
                                    </div>
                                @else
                                    <div
                                        class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-[var(--md-sys-color-secondary)]">
                                        <div
                                            class="p-4 rounded-2xl bg-[var(--md-sys-color-secondary-container)]/50 group-hover/card:bg-[var(--md-sys-color-secondary-container)] transition-colors duration-300">
                                            <span class="material-symbols-rounded text-4xl">{{ $d['glyph'] }}</span>
                                        </div>
                                    </div>
                                @endif

                                {{-- Gradient Overlay --}}
                                <div
                                    class="absolute inset-0 bg-gradient-to-t from-[var(--md-sys-color-surface)]/60 to-transparent opacity-0 group-hover/card:opacity-100 transition-opacity duration-300"></div>
                            </div>

                            {{-- Floating Icon --}}
                            <div
                                class="absolute top-3 left-3 w-8 h-8 bg-[var(--md-sys-color-surface)]/90  rounded-lg flex items-center justify-center opacity-0 group-hover/card:opacity-100 translate-y-2 group-hover/card:translate-y-0 transition-all duration-300 shadow-sm">
                                <span class="material-symbols-rounded text-lg text-[var(--md-sys-color-secondary)]">arrow_outward</span>
                            </div>
                        </div>

                        <div class="mt-3 text-center px-1">
                            <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] group-hover/card:text-[var(--md-sys-color-secondary)] transition-colors line-clamp-1">
                                {{ $link->url_title }}
                            </h4>
                        </div>
                    </a>

                    {{-- Copy button — a sibling of the anchor, not nested inside it --}}
                    <div
                        @click.stop.prevent
                        x-show="!$store.focus.hideTools"
                        x-cloak
                        class="absolute top-3 right-3 w-8 h-8 bg-[var(--md-sys-color-surface)]/90 rounded-lg flex items-center justify-center opacity-0 group-hover/card:opacity-100 translate-y-2 group-hover/card:translate-y-0 [@media(hover:none)]:!opacity-100 [@media(hover:none)]:!translate-y-0 transition-all duration-300 shadow-sm"
                    >
                        <x-ui.buttons.copy :text="$d['resolved']" message="لینک کپی شد" class="!p-0 w-full h-full"/>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@elseif($empty = $linkPresenter->emptyState('external', $search, $open))
    <div wire:key="{{ $empty['key'] }}" class="mt-6">
        <x-ui.empty :icon="$empty['icon']" :title="$empty['title']" :description="$empty['description']" variant="list" />
    </div>
@endif
