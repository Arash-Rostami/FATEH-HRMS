<template id="msg-outbox-tpl" data-today="{{ now()->toDateString() }}">
    <div data-ob-sep class="flex items-center gap-3 py-4" role="separator">
        <div class="flex-1 h-px bg-[linear-gradient(to_left,transparent,color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent))]"></div>
        <span class="text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-lg shadow-sm bg-[color-mix(in_srgb,var(--md-sys-color-surface-variant)_85%,transparent)] text-[var(--md-sys-color-on-surface-variant)]">
            <span class="flex flex-col items-center gap-0.5 leading-tight">
                <span>امروز</span>
                <span class="text-[9px] font-normal opacity-70">({{ toJalaliRelative(now()->toDateTimeString(), false, PHP_INT_MAX) }})</span>
            </span>
        </span>
        <div class="flex-1 h-px bg-[linear-gradient(to_right,transparent,color-mix(in_srgb,var(--md-sys-color-outline-variant)_40%,transparent))]"></div>
    </div>
    <div data-ob class="flex items-end gap-2 group justify-start">
        <div data-ob-avatar class="flex-shrink-0 self-end mb-0.5">
            <x-ui.avatar :existingImage="auth()->user()->getProfileImageUrl() ?? auth()->user()->getInitialsAvatarUrl()" :alt="auth()->user()->name"
                         size="sm" icon="person" icon-size="text-base" :online="true"/>
        </div>
        <div data-ob-spacer class="flex-shrink-0 w-7" aria-hidden="true"></div>
        <div class="max-w-[70%] md:max-w-[60%] lg:max-w-[55%] relative msg-bubble-cap">
            <div class="relative">
                <div data-ob-bubble class="relative msg-bubble touch-pan-y px-4 py-2.5 text-sm leading-relaxed break-words select-text cursor-default bubble-mine shadow-[0_3px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_28%,transparent),inset_0_1px_0_color-mix(in_srgb,white_12%,transparent)]">
                    <span data-ob-text dir="auto" class="block break-words whitespace-pre-line [unicode-bidi:plaintext]" :style="fontStyle(0)"></span>
                </div>
                <div data-ob-footer class="flex flex-wrap items-center gap-1.5 mt-1.5 justify-start pl-1">
                    <time data-ob-time class="text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)] opacity-60" dir="ltr"></time>
                    <span data-ob-icon class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">schedule</span>
                    <span data-ob-reason class="hidden text-[10px] text-[var(--md-sys-color-error)]"></span>
                    <button type="button" data-ob-retry class="hidden [&:not(.hidden)]:inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-medium whitespace-nowrap cursor-pointer bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)] transition-all active:scale-95"><span class="material-symbols-rounded text-[12px]" aria-hidden="true">autorenew</span>تلاش دوباره</button>
                    <button type="button" data-ob-del class="hidden [&:not(.hidden)]:inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-medium whitespace-nowrap cursor-pointer bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)] transition-all active:scale-95"><span class="material-symbols-rounded text-[12px]" aria-hidden="true">delete</span>حذف</button>
                </div>
            </div>
        </div>
    </div>
</template>
