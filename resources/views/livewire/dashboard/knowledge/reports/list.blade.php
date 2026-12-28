<div class="space-y-4">
    @forelse ($this->reports as $report)
        <div wire:key="report-list-{{ $report->id }}"
             x-show="!onlySaved || $store.pinned.isPinned({{ $report->id }}, 'report')"
             class="flex flex-col md:flex-row items-center p-4 bg-[var(--md-sys-color-surface)] hover:bg-[var(--md-sys-color-surface)] rounded-2xl shadow-sm transition-all duration-300 group cursor-pointer relative overflow-hidden"
             role="button" tabindex="0"
             @keydown.enter.self="$el.click()" @keydown.space.self.prevent="$el.click()"
             @click="openReport(@js($report->summary()))">
            <x-ui.card-bar/>

            <div
                class="w-full md:w-32 h-56 md:h-24 rounded-xl overflow-hidden flex-shrink-0 relative md:ml-6 mb-4 md:mb-0">
                <img src="{{ $report->thumbnail }}" loading="lazy"
                     class="absolute inset-0 w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-500">
                <div
                    class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition-colors duration-300"></div>
            </div>

            <div class="flex-grow min-w-0 text-center md:text-right w-full px-4">
                <h4 class="text-[var(--md-sys-color-on-surface)] font-bold text-lg group-hover:text-[var(--md-sys-color-primary)] transition-colors mb-1">
                    <span class="block truncate">{{ $report->title }}</span>
                </h4>
                <p class="text-[var(--md-sys-color-on-surface-variant)] text-sm line-clamp-2 mb-2 text-justify">{{ Str::limit(html_entity_decode(strip_tags($report->description), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 200) }}</p>
                <div
                    class="flex items-center justify-center md:justify-start gap-3 text-xs text-[var(--md-sys-color-outline)]">
                            <span
                                title="{{ $report->department?->tooltipLabel() }}"
                                class="bg-[var(--md-sys-color-surface-container-high)] px-2 py-0.5 rounded-lg text-[10px] whitespace-nowrap text-[var(--md-sys-color-on-surface-variant)]">{{ $report->department?->displayLabel() ?? 'عمومی' }}</span>
                    @if($report->pinned)
                        <span class="flex items-center gap-1 bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] px-2 py-0.5 rounded-lg text-[10px] font-bold">
                            <span class="material-symbols-rounded text-[12px] leading-none font-fill rotate-45">keep</span>
                            سنجاق
                        </span>
                    @endif
                    <span dir="rtl">{{  toJalali($report->report_date ?? $report->created_at, 'j F Y') }}</span>
                    @if($report->updated_at && $report->updated_at->gt($report->created_at))
                        <span class="flex items-center gap-1 bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] px-2 py-0.5 rounded-lg text-[10px] font-medium">
                            <span class="material-symbols-rounded text-[12px] leading-none">edit</span>
                            به‌روز شده
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex-shrink-0 self-start md:self-auto md:mr-6 mt-2 md:mt-0 flex items-center gap-1">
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
    @empty
        @if($this->search !== '' || $this->activeFilter !== 'all')
            <div wire:key="reports-empty-filtered" class="contents">
                <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" description="عبارت جست‌وجو یا فیلترها را تغییر دهید." variant="filtered" />
            </div>
        @else
            <div wire:key="reports-empty-none" class="contents">
                <x-ui.empty icon="folder_open" title="گزارشی در دسترس شما نیست" variant="list" />
            </div>
        @endif
    @endforelse

    @if($this->hasMorePages)
        <x-ui.buttons.load-more page wire:key="reports-list-load-more" x-show="!onlySaved || !$store.pinned.isEmpty('report')" action="loadMore" />
    @endif
</div>
