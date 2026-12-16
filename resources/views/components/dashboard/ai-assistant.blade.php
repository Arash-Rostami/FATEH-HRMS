@if(aiAssistantOn())
    <div x-data="aiAssistant(@js($aiAssistantBaseSrc))" dir="rtl" x-cloak @keydown.escape.window="handleEscape($event)">

        <div x-show="open" x-layer.mobile="open" x-layer-close="close()"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-10 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-10 scale-95"
             :class="maximized
                ? 'inset-4 md:inset-10 z-[1000]'
                : 'bottom-10 inset-x-4 md:inset-x-auto md:left-6 md:w-[400px] h-[600px] max-h-[70vh] z-[999]'"
             class="fixed flex flex-col overflow-hidden rounded-2xl transition-all duration-300"
             style="background:var(--md-sys-color-surface);box-shadow:0 24px 80px rgba(0,0,0,.28);border:1px solid var(--md-sys-color-outline-variant);"
             role="dialog"
             aria-label="دستیار هوش مصنوعی"
             x-cloak>

            <div x-show="!headerShown"
                 @pointerenter="showHeader()"
                 @click="toggleHeader()"
                 aria-hidden="true"
                 class="absolute inset-x-0 top-0 z-30 flex h-4 cursor-pointer items-start justify-center">
                <span class="mt-1 h-1 w-10 rounded-full opacity-60" style="background:var(--ai-color);"></span>
            </div>

            <div @pointerenter="showHeader()"
                 @pointerleave="leaveHeader($event)"
                 @focusin="showHeader()"
                 @focusout="leaveHeader($event)"
                 :class="headerShown ? 'translate-y-0' : '-translate-y-full'"
                 class="absolute inset-x-0 top-0 z-20 overflow-hidden px-3 py-2 motion-safe:transition-transform motion-safe:duration-200"
                 style="background:linear-gradient(135deg,var(--md-sys-color-primary),color-mix(in srgb,var(--md-sys-color-primary) 78%,#000 22%));border-bottom:1px solid rgba(255,255,255,.08);">
                <div class="absolute inset-0 pointer-events-none opacity-25"
                     style="background:linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);animation:shimmer 6s linear infinite;"></div>

                <div class="relative flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                             style="background:color-mix(in srgb,var(--ai-bg) 92%,transparent);">
                            <span class="material-symbols-rounded" style="color:var(--ai-text);font-size:24px;">auto_awesome</span>
                        </div>
                        <p class="text-sm font-semibold truncate" style="color:var(--md-sys-color-on-primary);">دستیار هوش مصنوعی</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <x-ui.modals.maximize-button toggle="toggleMaximized()" state="maximized" tone="on-primary" size="lg" class="hover:-translate-y-px"/>
                        <x-ui.modals.close-button close="close()" tone="on-primary" size="lg" class="hover:-translate-y-px"/>
                    </div>
                </div>
            </div>

            <div class="flex-1 relative" x-layer="maximized">
                <div x-show="!frameReady" class="absolute inset-0 flex items-center justify-center animate-pulse" style="background:var(--md-sys-color-surface-variant);">
                    <span class="material-symbols-rounded" style="font-size:40px;color:var(--md-sys-color-outline);">auto_awesome</span>
                </div>

                <template x-if="loaded">
                    <iframe
                        x-bind:src="src"
                        class="w-full h-full border-0"
                        allow="clipboard-write; fullscreen; microphone"
                        referrerpolicy="strict-origin-when-cross-origin"
                        title="دستیار هوش مصنوعی"
                        @load="frameReady = true">
                    </iframe>
                </template>
            </div>
        </div>
    </div>
@endif
