<div
    x-data="{
        documentContent: '',
        docId: '',
        isPdf: false,
        confirmMethod: 'confirmRead',
        type: 'livewire',
        show: false
    }"
    @open-pdf-viewer.window="
        show = true;
        documentContent = $event.detail.url;
        docId = $event.detail.docId;
        isPdf = $event.detail.isPdf;
        type = $event.detail.type || 'livewire';
        confirmMethod = $event.detail.method || 'confirmRead';
    "
>
    <x-ui.modals.panel :fx="false" close="show = false; documentContent = ''; docId = ''"
                        title="مشاهده و تأیید سند"
                        max-width="max-w-6xl" height="h-[90vh] md:h-[95vh]">
        <x-slot:iconBadge>
            <span
                class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-[color-mix(in_srgb,var(--md-sys-color-on-primary)_15%,transparent)] flex items-center justify-center shadow-md shrink-0">
                <span class="material-symbols-rounded text-lg sm:text-xl"
                      x-text="isPdf ? 'picture_as_pdf' : 'description'"></span>
            </span>
        </x-slot:iconBadge>

        <div class="h-full w-full bg-[#525659] relative overflow-hidden">
            <template x-if="show && isPdf">
                <iframe :src="documentContent"
                        class="w-full h-full border-none shadow-inner"
                        loading="lazy"
                        type="application/pdf">
                </iframe>
            </template>
            <template x-if="show && !isPdf">
                <div
                    class="absolute inset-0 flex flex-col items-center justify-center p-8 text-center bg-[var(--md-sys-color-surface-container)]">
                    <div
                        class="w-24 h-24 rounded-2xl bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface-variant)] flex items-center justify-center mb-6 shadow-sm">
                        <span class="material-symbols-rounded text-6xl">file_present</span>
                    </div>
                    <h4 class="text-xl font-bold text-[var(--md-sys-color-on-surface)] mb-3">سند غیر PDF</h4>
                    <p class="text-sm text-[var(--md-sys-color-on-surface-variant)] mb-8 max-w-md leading-relaxed">
                        این فایل قابل نمایش در مرورگر نیست. لطفاً برای مشاهده و بررسی، آن را دانلود کنید.</p>

                    <x-ui.buttons.form href="#" x-bind:href="documentContent" target="_blank" icon="download">
                        دانلود فایل
                    </x-ui.buttons.form>
                </div>
            </template>

            <div x-show="!documentContent"
                 class="absolute inset-0 bg-[var(--md-sys-color-surface-container)] flex items-center justify-center z-10">
                <x-ui.loaders.spin-badge text="در حال بارگذاری سند..."/>
            </div>
        </div>

        <x-slot:footer>
            <div class="p-5 flex flex-col md:flex-row items-center justify-between gap-4">
                <div
                    class="flex items-start gap-3 bg-[var(--md-sys-color-error-container)]/50 p-3 rounded-xl w-full md:w-auto">
                    <span class="material-symbols-rounded text-[var(--md-sys-color-error)] text-[20px] shrink-0 mt-0.5">verified_user</span>
                    <p class="text-[11px] md:text-xs text-[var(--md-sys-color-on-error-container)] font-medium leading-relaxed max-w-2xl text-justify">
                        با کلیک بر روی دکمه <span
                            class="font-bold border-b border-[var(--md-sys-color-error)] border-dashed pb-0.5">تأیید</span>،
                        شما رسماً تأیید می‌کنید که این سند را به طور کامل مطالعه کرده و از مفاد آن مطلع شده‌اید. این
                        اقدام در سیستم ثبت خواهد شد.
                    </p>
                </div>

                <div class="flex items-center gap-3 w-full md:w-auto justify-end shrink-0">
                    <x-ui.buttons.form variant="tonal" class="!h-11" @click="show = false; documentContent = ''; docId = ''">
                        انصراف
                    </x-ui.buttons.form>
                    <x-ui.buttons.form icon="done_all" class="!h-11 !text-sm !font-bold"
                            @click="
                                if (type === 'livewire') {
                                    $wire.call(confirmMethod, docId);
                                } else {
                                    $dispatch('pdf-viewer-confirmed', { method: confirmMethod, docId: docId });
                                }
                                show = false; documentContent = ''; docId = '';
                            ">
                        تأیید و ثبت مطالعه
                    </x-ui.buttons.form>
                </div>
            </div>
        </x-slot:footer>
    </x-ui.modals.panel>
</div>
