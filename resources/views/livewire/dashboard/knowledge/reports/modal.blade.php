<x-ui.modals.slideover show="showModal">
    <template x-if="activeReport">
        <div x-data class="flex h-full min-h-0 flex-col overflow-hidden bg-transparent">
            <div
                @click="if (!$event.target.closest('a, button')) $refs.zoom.click()"
                class="relative w-full shrink-0 overflow-hidden group cursor-zoom-in h-[42vh]"
            >
                <img
                    :src="activeReport.thumbnail"
                    :alt="activeReport.title"
                    class="h-full w-full object-cover transition-transform duration-300 ease-out group-hover:scale-[1.03]"
                >

                <div class="absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-transparent"></div>

                <x-ui.modals.close-button close="showModal = false" tone="on-dark" size="lg" class="absolute right-4 top-4 z-20 sm:right-6 sm:top-6"/>

                <a
                    x-ref="zoom"
                    :href="activeReport.thumbnail"
                    data-type="image"
                    data-fancybox="reports-modal"
                    :data-caption="activeReport.title"
                    class="absolute left-4 top-4 z-20 flex h-10 w-10 items-center justify-center rounded-xl bg-black/55 text-white transition-all hover:bg-black/75 sm:left-6 sm:top-6"
                >
                    <span class="material-symbols-rounded text-[20px]">open_in_full</span>
                </a>

                <div class="absolute inset-x-0 bottom-0 z-10 p-4 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                        <span class="inline-flex items-center gap-2 rounded-lg bg-[var(--md-sys-color-secondary-container)]/80 px-2.5 py-1 text-xs font-bold text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-[14px]">description</span>
                            <span x-text="activeReport.file_type?.toUpperCase()"></span>
                        </span>

                        <span class="inline-flex items-center gap-2 rounded-lg bg-black/45 px-2.5 py-1 text-xs font-medium text-white">
                            <span class="material-symbols-rounded text-[14px] text-white/90">calendar_month</span>
                            <span class="font-medium" x-text="activeReport.report_date_formatted ?? activeReport.created_at_formatted"></span>
                        </span>
                    </div>

                    <h1 class="mt-3 max-w-4xl text-xl font-black leading-tight tracking-tight text-white drop-shadow-[0_2px_18px_rgba(0,0,0,0.35)] sm:text-4xl"
                        x-text="activeReport.title">
                    </h1>
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto custom-scrollbar bg-transparent px-5 py-6 sm:px-8 sm:py-8">
                <div class="prose prose-lg max-w-none leading-relaxed prose-headings:text-[var(--md-sys-color-on-surface)] prose-p:text-[var(--md-sys-color-on-surface)] rich-colors"
                     dir="rtl"
                     x-html="activeReport.description ?? ''">
                </div>
            </div>

            <div class="shrink-0 border-t border-[var(--md-sys-color-outline-variant)]/30 bg-[var(--md-sys-color-surface-container-low)] px-5 py-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-[0_-4px_20px_-10px_rgba(0,0,0,0.1)] sm:px-8">
                <div class="flex items-center">
                    <button
                        type="button"
                        x-on:click="$wire.download(activeReport.id)"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-bold text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:bg-[var(--md-sys-color-secondary-container)] hover:text-[var(--md-sys-color-on-secondary-container)] group"
                    >
                        <span class="material-symbols-rounded transition-transform group-hover:scale-110">download</span>
                        <span>دانلود فایل گزارش</span>
                    </button>
                </div>
            </div>
        </div>
    </template>
</x-ui.modals.slideover>
