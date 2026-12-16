<div class="sticky top-6 space-y-4 animate-slide-up-fade" style="animation-delay: 0.3s;">
    <div class="flex items-center gap-3 mb-2">
        <div class="w-10 h-10 rounded-xl bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] flex items-center justify-center shrink-0">
            <span class="material-symbols-rounded text-[20px] font-fill">schedule</span>
        </div>
        <h2 class="text-base font-bold text-[var(--md-sys-color-on-surface)] whitespace-nowrap">
            تاریخچه
        </h2>
        <div class="flex-1 h-px bg-[var(--md-sys-color-outline-variant)] min-w-[20px]" style="opacity: 0.5;"></div>
    </div>

    <div class="w-fit mx-auto md:mx-0 z-1 mb-4">
        <x-ui.buttons.tab-selector
            :tabs="$historyTabs"
            :activeTab="$activeHistoryTab"
            buttonBaseClass="relative px-3 py-2 sm:px-6 sm:py-2.5 lg:px-2 lg:py-2 xl:px-3 rounded-xl text-xs sm:text-sm lg:text-xs font-bold transition-all duration-300 z-10 flex items-center gap-1.5 sm:gap-2 lg:gap-1 shrink-0 whitespace-nowrap"
            iconBaseClass="material-symbols-rounded text-base sm:text-lg lg:text-base"
        />
    </div>

    <div
        @class(['bg-[var(--md-sys-color-surface)] rounded-2xl p-2 flex flex-col gap-2 shadow-sm overflow-y-auto'])
        style="max-height: calc(100vh - 15rem);">

        @forelse($this->historyReservations as $reservation)
            <div wire:key="history-{{ $reservation->id }}"
                 class='group relative overflow-hidden flex items-center justify-between p-4 rounded-xl transition-colors bg-[var(--md-sys-color-surface-container-highest)] hover:bg-[var(--md-sys-color-surface-variant)] animate-slide-up-fade'
                 style="animation-delay: {{ ($loop->index ?? 0) * 0.05 }}s;">

                <x-ui.card-bar/>

                <div @class([
                    'flex items-center gap-3 sm:gap-4 pr-2 min-w-0 flex-1',
                    'opacity-70' => $activeHistoryTab === 'cancelled'
                ])>
                    @if($reservation->resource->display_image_url)
                        <a href="{{ $reservation->resource->display_image_url }}" data-fancybox="history-{{ $reservation->id }}"
                           data-caption="{{ $reservation->resource->name }}"
                           aria-label="مشاهده تصویر {{ $reservation->resource->name }}" title="مشاهده تصویر"
                           class="group/img relative w-10 h-10 sm:w-12 sm:h-12 shrink-0 overflow-hidden rounded-xl bg-[var(--md-sys-color-surface-container-high)] transition">
                            <img src="{{ $reservation->resource->display_image_url }}" alt="" loading="lazy" class="h-full w-full object-cover">
                            <span class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover/img:opacity-100">
                                <span class="material-symbols-rounded text-[18px] text-white">zoom_in</span>
                            </span>
                        </a>
                    @else
                        <div @class([
                            'w-10 h-10 sm:w-12 sm:h-12 rounded-xl flex items-center justify-center shrink-0',
                            'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' => $activeHistoryTab === 'upcoming',
                            'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]' => $activeHistoryTab !== 'upcoming'
                        ])>
                            <span class="material-symbols-rounded text-[20px] sm:text-[24px] font-fill">
                                {{ $reservation->resource->icon }}
                            </span>
                        </div>
                    @endif

                    <div class="flex flex-col gap-1 min-w-0 flex-1">
                        <span
                            @class([
                                'text-sm font-bold text-[var(--md-sys-color-on-surface)] tracking-tight truncate',
                                'line-through decoration-1' => $activeHistoryTab === 'cancelled'
                            ])
                            title="{{ $reservation->resource->name }}">
                            {{ $reservation->resource->name }}
                        </span>
                        <span class="text-[10.5px] sm:text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1.5 opacity-90">
                            <span class="material-symbols-rounded text-[14px] shrink-0">calendar_today</span>
                            <span class="truncate tracking-wide" title="{{ $reservation->display_time }}">{{ $reservation->display_time }}</span>
                            @if(($reservation->series_count ?? 1) > 1)
                                <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] text-[10px] font-bold whitespace-nowrap shrink-0" title="رزروهای تکراری — {{ convertToPersian((string) $reservation->series_count) }} رزرو">
                                    <span class="material-symbols-rounded text-[12px]">repeat</span>
                                    {{ convertToPersian((string) $reservation->series_count) }}
                                </span>
                            @endif
                        </span>
                        @if($activeHistoryTab === 'cancelled' && ($reservation->cancel_reason || $reservation->cancelledBy))
                            <span class="text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)] flex items-center gap-1 opacity-90 min-w-0">
                                <span class="material-symbols-rounded text-[13px] shrink-0 opacity-70">info</span>
                                <span class="truncate" title="{{ $reservation->cancelReasonLabel() }}">
                                    @if($reservation->cancelReasonLabel())
                                        {{ $reservation->cancelReasonLabel() }}@if($reservation->cancelledBy) · @endif
                                    @endif
                                    @if($reservation->cancelledBy)
                                        لغو توسط {{ $reservation->cancelledBy->name }}
                                    @endif
                                </span>
                            </span>
                        @endif
                    </div>
                </div>

                <div class="absolute left-0 top-1 z-20">
                    <x-dashboard.reminder-trigger :for="$reservation" variant="corner" tooltip-position="right"/>
                </div>

                @if($activeHistoryTab === 'upcoming' && $reservation->isCancellable())
                    <x-ui.buttons.form
                        variant="none"
                        size="sm-icon"
                        icon="delete"
                        loading="cancel"
                        wire:key="reservation-history-action-cancel"
                        x-data=""
                        x-on:click="{{ confirmDialog('cancel', $reservation->cancel_warning ? 'لغو رزروهای تکراری' : 'لغو رزرو', $reservation->cancel_warning ?? 'آیا از لغو این رزرو اطمینان دارید؟', $reservation->id, 'dispatch', 'danger') }}"
                        class="text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error-container)] opacity-100 lg:opacity-0 group-hover:opacity-100 focus-visible:opacity-100 transition-opacity ml-1"
                        title="لغو رزرو"
                        aria-label="لغو رزرو"
                    />
                @elseif($activeHistoryTab === 'previous')
                    <div wire:key="reservation-history-action-done" class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg sm:rounded-xl flex items-center justify-center text-[var(--md-sys-color-primary)] bg-[var(--md-sys-color-primary-container)]/30 shrink-0 ml-1">
                        <span class="material-symbols-rounded text-[18px] sm:text-[20px]">check</span>
                    </div>
                @elseif($activeHistoryTab === 'cancelled')
                    <div wire:key="reservation-history-action-cancelled" class="flex flex-col items-center justify-center ml-1">
                        <span @class([
                            'text-[10px] font-bold px-2 py-0.5 rounded-lg whitespace-nowrap',
                            'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]' => $reservation->status === 'cancelled_admin',
                            'bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)]' => $reservation->status !== 'cancelled_admin'
                        ])>
                            {{ $reservation->status === 'cancelled_admin' ? 'مدیریت' : 'شخصی' }}
                        </span>
                        <span class="material-symbols-rounded text-[18px] sm:text-[20px] text-[var(--md-sys-color-error)] mt-1">block</span>
                    </div>
                @elseif($activeHistoryTab === 'released')
                    <div wire:key="reservation-history-action-released" class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg sm:rounded-xl flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] bg-[var(--md-sys-color-surface-variant)] shrink-0 ml-1" title="آزادشده">
                        <span class="material-symbols-rounded text-[18px] sm:text-[20px]">autorenew</span>
                    </div>
                @endif
            </div>
        @empty
            <div wire:key="reservation-history-empty" class="contents">
                <x-ui.empty icon="{{ match($activeHistoryTab) { 'upcoming' => 'event_available', 'previous' => 'history_toggle_off', 'cancelled' => 'block', 'released' => 'autorenew', default => 'done_all' } }}" title="رزروی در این بخش نیست" variant="list" />
            </div>
        @endforelse

        @php($paging = $this->historyPaging(count($this->historyReservations)))
        @if($paging['more'])
            <x-ui.buttons.load-more page wire:key="reservation-history-load-more" action="loadMoreHistory" />
        @elseif($paging['capped'])
            <p wire:key="reservation-history-cap-hint" class="text-center text-xs text-[var(--md-sys-color-on-surface-variant)]">برای دیدن رزروهای قدیمی‌تر، فیلتر یا جست‌وجو را محدودتر کنید</p>
        @endif
    </div>
</div>
