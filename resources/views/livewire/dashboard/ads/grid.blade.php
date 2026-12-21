<div class="@container w-full page-wrapper" dir="rtl">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
        @forelse($this->ads as $ad)
            <div wire:key="ad-{{ $ad->id }}"
                 data-rf="ad-{{ $ad->id }}"
                 x-data="{ flipped: false }"
                 @record-focus.window="if ($event.detail.type === 'ad' && 'ad-' + $event.detail.id === $el.dataset.rf) flipped = true"
                 class="ad-flip-card group relative min-h-[380px] h-auto w-full"
                 style="animation: slideUpFade 0.45s both; animation-delay: {{ $presenter->enterDelay($loop->index) }}s;">

                <input type="checkbox" x-bind:checked="flipped" class="ad-flip-toggle hidden">

                <div class="ad-flip-card-inner w-full h-full grid">

                    {{-- ───── FRONT ───── --}}
                    <div x-bind:inert="flipped"
                         class="ad-flip-card-front col-start-1 row-start-1 relative w-full h-full flex flex-col bg-[var(--md-sys-color-surface)] shadow-sm rounded-2xl overflow-hidden transition-all duration-300 z-10">

                        <x-ui.card-bar/>

                        @if($presenter->isFresh($ad))
                            <span class="absolute top-2.5 end-4 z-30 flex h-6 w-6 items-center justify-center rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]" title="ثبت‌شده در ۴۸ ساعت گذشته">
                                <span class="material-symbols-rounded text-[14px] font-fill">star</span>
                            </span>
                        @endif

                        {{-- header --}}
                        <div class="px-6 py-4 border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_50%,transparent)] flex items-center gap-3">
                            <div class="shrink-0 w-10 h-10 rounded-xl bg-[var(--md-sys-color-primary-container)] flex items-center justify-center">
                                <span class="material-symbols-rounded font-fill text-[20px] text-[var(--md-sys-color-on-primary-container)]">
                                    {{ $ad->avatar['icon'] ?? 'engineering' }}
                                </span>
                            </div>
                            <div class="flex flex-col">
                                <h2 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] leading-tight line-clamp-1">
                                    {{ strip_tags($ad->position) }}
                                </h2>
                                <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] mt-0.5">
                                    {{ $ad->avatar['title'] ?? 'موقعیت شغلی' }}
                                </span>
                            </div>
                        </div>

                        {{-- body --}}
                        <div class="p-5 md:p-6 flex-1 flex flex-col">

                            {{-- certificate — flex-1 + min-h-0 so it shrinks gracefully when extras are present --}}
                            <div class="bg-[var(--md-sys-color-surface-container-highest)] rounded-xl p-5 flex-1 flex flex-col justify-start min-h-0">
                                <div class="flex items-center gap-2 mb-3">
                                    <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">school</span>
                                    <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">مدرک تحصیلی:</h4>
                                </div>
                                <p class="text-sm leading-[2] text-[var(--md-sys-color-on-surface-variant)] text-right line-clamp-3">
                                    {{ strip_tags($ad->certificate) }}
                                </p>
                            </div>

                            {{-- extra fields --}}
                            @foreach($presenter->extraFields($ad) as $field)
                                <div wire:key="extra-{{ $ad->id }}-{{ $loop->index }}"
                                     class="mt-4 bg-[var(--md-sys-color-secondary-container)] rounded-xl p-4">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">info</span>
                                        <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $field['key'] }}:</h4>
                                    </div>
                                    <p class="text-sm leading-[2] text-[var(--md-sys-color-on-surface-variant)] text-right whitespace-pre-wrap">
                                        {{ $field['value'] }}
                                    </p>
                                </div>
                            @endforeach

                            {{-- details button --}}
                            <x-ui.buttons.form variant="tonal" icon="flip_camera_android" class="mt-5 w-full" x-ref="openDetails"
                                               x-on:click="flipped = true; $nextTick(() => $refs.closeDetails.focus({ preventScroll: true }))">
                                مشاهدهٔ جزئیات
                            </x-ui.buttons.form>
                        </div>
                    </div>

                    {{-- ───── BACK ───── --}}
                    <div x-bind:inert="!flipped" inert class="ad-flip-card-back col-start-1 row-start-1 w-full h-full flex flex-col bg-[var(--md-sys-color-surface)] shadow-sm rounded-2xl overflow-hidden transition-all duration-300">

                        {{-- header --}}
                        <div class="px-6 py-4 border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_50%,transparent)] flex items-center justify-between">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="shrink-0 w-8 h-8 rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] flex items-center justify-center">
                                    <span class="material-symbols-rounded text-base font-fill">info</span>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-[var(--md-sys-color-on-surface)] wrap-break-word">{{ strip_tags($ad->position ?? '') }}</h3>
                                    <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)]">شرایط استخدام</span>
                                </div>
                            </div>
                            <x-ui.buttons.form variant="tonal" size="icon" icon="close" title="بستن جزئیات" aria-label="بستن جزئیات" class="shrink-0" x-ref="closeDetails"
                                               x-on:click="flipped = false; $nextTick(() => $refs.openDetails.focus({ preventScroll: true }))"/>
                        </div>

                        {{-- scrollable content --}}
                        <div class="p-5 md:p-6 flex-1 flex flex-col overflow-y-auto custom-scrollbar space-y-5">
                            <div class="bg-[var(--md-sys-color-secondary-container)] rounded-xl p-4">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">work_history</span>
                                    <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">سابقهٔ کاری</h4>
                                </div>
                                <p class="text-sm leading-[2] text-[var(--md-sys-color-on-surface-variant)] text-right whitespace-pre-wrap">
                                    {{ strip_tags($ad->experience ?? '') }}
                                </p>
                            </div>

                            <div class="bg-[var(--md-sys-color-secondary-container)] rounded-xl p-4">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="material-symbols-rounded text-base text-[var(--md-sys-color-primary)]">psychology</span>
                                    <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">مهارت‌ها:</h4>
                                </div>
                                <p class="text-sm leading-[2] text-[var(--md-sys-color-on-surface-variant)] text-right whitespace-pre-wrap">
                                    {{ strip_tags($ad->skill ?? '') }}
                                </p>
                            </div>
                        </div>

                        {{-- link copy footer --}}
                        <div class="p-5 md:p-6 pt-0 mt-auto flex items-center gap-3">
                            <input type="text"
                                   class="md3-fill h-11 flex-1 border-0 rounded-t-lg px-4 font-mono text-sm dir-ltr text-[var(--md-sys-color-on-surface)] truncate focus:outline-none focus:ring-2 focus:ring-[color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all cursor-text"
                                   readonly value="{{ strip_tags($ad->link) }}"
                                   onclick="event.stopPropagation(); this.select()">
                            <x-ui.buttons.copy :text="strip_tags($ad->link)" message="پیوند ثبت‌نام کپی شد." x-show="!$store.focus.hideTools" x-cloak/>
                        </div>
                    </div>

                </div>
            </div>
        @empty
            <div wire:key="ads-empty" class="col-span-full">
                <x-ui.empty icon="search_off" title="هیچ فرصت شغلی در این بخش یافت نشد" variant="search" />
            </div>
        @endforelse
    </div>
    @if($this->hasMoreAds)
        <x-ui.buttons.load-more page wire:key="ads-load-more" action="loadMore"/>
    @endif
</div>
