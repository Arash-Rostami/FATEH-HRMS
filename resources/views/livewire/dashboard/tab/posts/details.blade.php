<x-ui.modals.slideover show="panelOpen">
    @if($this->selectedPost)
        <div
            wire:key="pane-post-details"
            x-data
            class="flex h-full min-h-0 flex-col overflow-hidden bg-transparent"
        >
            <div
                @click="if (!$event.target.closest('a, button')) $refs.zoom.click()"
                class="relative w-full shrink-0 overflow-hidden group cursor-zoom-in h-[42vh]"
            >
                <img
                    src="{{ $selectedPost->image_url }}"
                    alt="{{ html_entity_decode(strip_tags($selectedPost->title), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}"
                    class="h-full w-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.03]"
                >

                <div class="absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-transparent"></div>

                <x-ui.modals.close-button close="togglePanel()" tone="on-dark" size="lg" class="absolute right-4 top-4 z-20 sm:right-6 sm:top-6"/>

                <a
                    x-ref="zoom"
                    href="{{ $selectedPost->image_url }}"
                    data-type="image"
                    data-fancybox="post-{{ $selectedPost->id }}"
                    data-caption="{{ html_entity_decode(strip_tags($selectedPost->title), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}"
                    class="absolute left-4 top-4 z-20 flex h-10 w-10 items-center justify-center rounded-xl bg-black/55 text-white transition-all hover:bg-black/75 sm:left-6 sm:top-6"
                >
                    <span class="material-symbols-rounded text-[20px]">open_in_full</span>
                </a>

                <div class="absolute inset-x-0 bottom-0 z-10 p-4 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        <span class="inline-flex items-center gap-2 rounded-lg bg-[var(--md-sys-color-secondary-container)]/80 px-2.5 py-1 text-xs font-bold text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[14px]">new_releases</span>
                            <span>خبر</span>
                        </span>

                        <span class="inline-flex items-center gap-2 rounded-lg bg-black/45 px-2.5 py-1 text-xs font-medium text-white">
                            <span class="material-symbols-rounded text-[14px] text-white/90">calendar_month</span>
                            <span class="font-medium" dir="rtl">{{ toJalali($selectedPost->created_at, 'j F Y') }}</span>
                        </span>

                        <span class="inline-flex items-center gap-2 rounded-lg bg-black/45 px-2.5 py-1 text-xs font-medium text-white">
                            <span class="material-symbols-rounded text-[14px] text-white/90">person</span>
                            <span>{{ $selectedPost->user?->name ?? 'ادمین سیستم' }}</span>
                        </span>
                    </div>

                    <h1 dir="rtl" class="rich-colors mt-3 max-w-4xl text-right text-xl font-black leading-tight tracking-tight text-white drop-shadow-[0_2px_18px_rgba(0,0,0,0.35)] sm:text-4xl">
                        {!! renderInline($selectedPost->title, 200) !!}
                    </h1>
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto custom-scrollbar bg-transparent px-5 py-6 sm:px-8 sm:py-8">
                <div class="prose prose-lg max-w-none leading-relaxed prose-headings:text-[var(--md-sys-color-on-surface)] prose-p:text-[var(--md-sys-color-on-surface)] post-body rich-colors" dir="rtl">
                    {!! $selectedPost->body !!}
                </div>
            </div>

            <div class="shrink-0 border-t border-[var(--md-sys-color-outline-variant)]/30 bg-[var(--md-sys-color-surface-container-low)] px-5 py-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-4px_20px_-10px_rgba(0,0,0,0.1)] sm:px-8">
                <div class="flex items-center">
                    <x-ui.modals.popover>
                        <x-slot:trigger>
                            <button
                                @click="openShare('{{ addslashes(superClean($selectedPost->title, 200)) }}', '{{ addslashes(superClean($selectedPost->body, 300)) }}')"
                                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:bg-[var(--md-sys-color-secondary-container)] hover:text-[var(--md-sys-color-on-secondary-container)] group"
                            >
                                <span class="material-symbols-rounded transition-transform group-hover:scale-110">share</span>
                                <span>اشتراک‌گذاری</span>
                            </button>
                        </x-slot:trigger>

                        <x-slot:content>
                            <button
                                @click="copyToClipboard();"
                                class="flex w-full items-center gap-3 border-b border-[var(--md-sys-color-outline-variant)]/20 px-4 py-3 text-right text-sm text-[var(--md-sys-color-on-surface)] transition-colors hover:bg-[var(--md-sys-color-primary)]/10"
                            >
                                <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]">content_copy</span>
                                <span>کپی متن</span>
                            </button>

                            <button
                                @click="sendEmail();"
                                class="flex w-full items-center gap-3 px-4 py-3 text-right text-sm text-[var(--md-sys-color-on-surface)] transition-colors hover:bg-[var(--md-sys-color-primary)]/10"
                            >
                                <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)]">mail</span>
                                <span>ایمیل</span>
                            </button>
                        </x-slot:content>
                    </x-ui.modals.popover>
                </div>
            </div>
        </div>
    @else
        <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
    @endif
</x-ui.modals.slideover>
