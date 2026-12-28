@if($this->reports->isNotEmpty())
<div wire:key="reports-cards-list" class="contents">

    <div class="absolute top-1/2 left-0 right-0 h-px bg-[var(--md-sys-color-outline-variant)] opacity-20 -translate-y-1/2 z-0 hidden md:block"></div>

    <div
        x-show="showTimeline"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-20"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-20"
        x-transition:leave-end="opacity-0"
        class="absolute top-1/2 left-0 right-0 h-px bg-[var(--md-sys-color-outline-variant)] opacity-20 -translate-y-1/2 z-0 hidden md:block"
    ></div>

    <div
        x-ref="timeline"
        x-on:scroll.passive="onTimelineScroll()"
        class="flex overflow-x-auto overflow-y-hidden snap-x snap-mandatory scrollbar-hide w-full h-full items-center gap-4 px-1 md:px-12 z-10"
        style="scroll-behavior: smooth; -webkit-overflow-scrolling: touch;"
    >
        <div
            x-ref="reportContainer"
            class="w-full h-full flex flex-col md:flex-row overflow-y-auto md:overflow-y-visible md:overflow-x-visible md:snap-x md:snap-mandatory gap-4 scrollbar-hide items-center md:items-stretch transition-all duration-500 ease-in-out"
            :class="showTimeline ? 'md:gap-18 md:py-16' : 'md:gap-12 md:py-8 md:p-4'"
        >
            @foreach ($this->reports as $report)
                <div
                    wire:key="report-{{ $report->id }}"
                    data-rf="reports-{{ $report->id }}"
                    data-report-id="{{ $report->id }}"
                    x-show="!onlySaved || $store.pinned.isPinned({{ $report->id }}, 'report')"
                    class="shrink-0 w-[80vw] sm:w-[340px] md:w-[400px] h-[90%] relative group snap-center"
                    :class="{
                        'md:scale-[1.08] z-30': activeId == {{ $report->id }},
                        'md:scale-95 z-10': activeId != {{ $report->id }}
                    }"
                >
                    <x-dashboard.timeline-marker
                        :id="$report->id"
                        :date="strtoupper($report->file_type)"
                        :caption="toJalali($report->created_at, 'j F Y')"
                    />

                    <div
                        class="group relative z-20 h-full w-full rounded-2xl overflow-hidden cursor-pointer shadow-sm bg-[var(--md-sys-color-surface)] transition-all duration-500 flex flex-col"
                        role="button" tabindex="0"
                        @keydown.enter.self="$el.click()" @keydown.space.self.prevent="$el.click()"
                        @click="if (!$event.target.closest('[data-fancybox]')) openReport(@js($report->summary()))"
                    >
                    {{-- Top accent bar --}}
                    <x-ui.card-bar/>

                    {{-- Image: top 60% --}}
                    <a
                        href="{{ $report->thumbnail }}"
                        data-type="image"
                        data-fancybox="reports-card-{{ $report->id }}"
                        data-caption="{{ $report->title }}"
                        class="relative block w-full h-[60%] overflow-hidden cursor-zoom-in"
                    >
                        <img
                            src="{{ $report->thumbnail }}"
                            alt="{{ $report->title }}"
                            loading="lazy"
                            class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                        >

                        {{-- File type badge --}}
                        <div class="absolute top-3 right-3 z-10">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                                {{ strtoupper($report->file_type) }}
                            </span>
                        </div>

                        {{-- Zoom button --}}
                        <span class="absolute left-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-xl bg-black/55 text-white opacity-0 group-hover:opacity-100 transition-all hover:bg-black/50 hover:text-white">
                            <span class="material-symbols-rounded text-[18px]">open_in_full</span>
                        </span>
                    </a>

                    {{-- Solid info panel: bottom 40% --}}
                    <div class="flex flex-col justify-between flex-1 px-5 py-4 bg-[var(--md-sys-color-surface)] text-right border-t border-[var(--md-sys-color-outline-variant)]/30">
                        <div>
                            <h3 class="text-[var(--md-sys-color-on-surface)] text-lg font-bold leading-snug mb-1">
                                <span class="line-clamp-2">{{ $report->title }}</span>
                            </h3>
                            <p class="text-[var(--md-sys-color-on-surface-variant)] text-xs line-clamp-2 leading-relaxed font-light opacity-80">
                                {{ Str::limit(html_entity_decode(strip_tags($report->description), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 100) }}
                            </p>
                        </div>

                        <div class="flex justify-between items-center pt-3 border-t border-[var(--md-sys-color-outline-variant)]/20 mt-3">
                            <div class="flex items-center gap-2">
                                @if($report->pinned)
                                    <span class="flex items-center gap-1 bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] px-2 py-0.5 rounded-lg text-[10px] font-bold">
                                        <span class="material-symbols-rounded text-[12px] leading-none font-fill rotate-45">keep</span>
                                        سنجاق
                                    </span>
                                @endif
                                <span dir="rtl" class="text-xs text-[var(--md-sys-color-on-surface-variant)] opacity-70">
                                    {{ toJalali($report->report_date ?? $report->created_at, 'j F Y') }}
                                </span>
                                @if($report->updated_at && $report->updated_at->gt($report->created_at))
                                    <span class="flex items-center gap-1 bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] px-2 py-0.5 rounded-lg text-[10px] font-medium">
                                        <span class="material-symbols-rounded text-[12px] leading-none">edit</span>
                                        به‌روز شده
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1">
                                <x-ui.buttons.bookmark :id="$report->id" scope="report"/>
                                <x-ui.buttons.form
                                    variant="ghost"
                                    size="sm-icon"
                                    icon="download"
                                    wire:click.stop="download({{ $report->id }})"
                                    title="دانلود"
                                    aria-label="دانلود"
                                />
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            @endforeach

            @if($this->hasMorePages)
                <div wire:key="reports-cards-loader"
                     class="shrink-0 w-full md:w-24 h-full snap-center flex items-center justify-center">
                    <x-ui.buttons.load-more
                        x-show="!onlySaved || !$store.pinned.isEmpty('report')"
                        action="loadMore"
                        icon="expand_more"
                        rail
                    />
                </div>
            @endif

            <div class="shrink-0 w-4 md:w-[20%] snap-align-none pointer-events-none h-1"></div>
        </div>
    </div>
</div>

@else
    @if($this->search !== '' || $this->activeFilter !== 'all')
        <div wire:key="reports-cards-empty-filtered" class="contents">
            <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" description="عبارت جست‌وجو یا فیلترها را تغییر دهید." variant="filtered" :fill="true" />
        </div>
    @else
        <div wire:key="reports-cards-empty-none" class="contents">
            <x-ui.empty icon="folder_open" title="گزارشی در دسترس شما نیست" variant="list" :fill="true" />
        </div>
    @endif
@endif
