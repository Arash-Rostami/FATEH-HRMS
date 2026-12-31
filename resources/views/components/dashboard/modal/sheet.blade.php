@unless (request()->routeIs('contact', 'channels', 'projects', 'knowledge'))
<template x-teleport="body">
    <button type="button" x-show="!menuOpen" x-cloak
            x-data="{ y: 0, lift: 0, fn: null, raf: 0, measure: null, dot: false, obs: null,
                read() {
                    const el = document.querySelector('[data-rail-tabs]');
                    try { this.dot = !!el && JSON.parse(el.dataset.railTabs).some(t => t.badge && t.key !== el.dataset.railActive); } catch (e) { this.dot = false; }
                },
                init() {
                    this.obs = new MutationObserver(() => this.read());
                    this.obs.observe(document.body, { subtree: true, attributes: true, attributeFilter: ['data-rail-tabs', 'data-rail-active'] });
                    this.read();
                    this.fn = () => { if (window.innerWidth >= 1024 || this.raf) return; this.raf = requestAnimationFrame(() => { this.raf = 0; this.measure(); }); };
                    this.measure = () => {
                        const r = document.getElementById('footer')?.getBoundingClientRect();
                        this.lift = r && r.height > 4 ? Math.max(0, Math.round(window.innerHeight - r.top)) : 0;
                    };
                    this.fn();
                    window.addEventListener('scroll', this.fn, { capture: true, passive: true });
                    window.addEventListener('resize', this.fn, { passive: true });
                },
                destroy() {
                    this.obs.disconnect();
                    window.removeEventListener('scroll', this.fn, { capture: true });
                    window.removeEventListener('resize', this.fn);
                } }"
            :style="{ bottom: lift > 0 ? lift + 'px' : 'env(safe-area-inset-bottom)' }"
            @touchstart.passive="y = $event.touches[0].clientY"
            @touchend.prevent="if ($event.changedTouches[0].clientY - y < 14) $dispatch('menu-sheet')"
            @click="$dispatch('menu-sheet')"
            :aria-label="(dot || notifiedCount > 0) ? 'باز کردن منو، مورد جدید' : 'باز کردن منو'"
            :title="(dot || notifiedCount > 0) ? 'باز کردن منو، مورد جدید' : 'باز کردن منو'"
            class="hidden max-lg:flex fixed left-1/2 -translate-x-1/2 w-20 h-5 z-40 items-center justify-center cursor-pointer touch-pan-x">
        <span class="block w-10 h-1 rounded-full" :class="dot || notifiedCount > 0 ? 'bg-red-700 animate-fade-pulse' : 'bg-[var(--md-sys-color-on-surface-variant)] opacity-40'"></span>
    </button>
</template>
@endunless

<template x-teleport="body">
    <div x-show="menuOpen" x-cloak dir="rtl"
         x-layer="menuOpen" x-layer-close="closeMenu()"
         x-transition:enter="transition-opacity duration-300" x-transition:enter-start="opacity-0"
         x-transition:leave="transition-opacity duration-200" x-transition:leave-end="opacity-0"
         @click.self="closeMenu"
         x-trap="menuOpen && innerWidth < 1024"
         x-effect="document.documentElement.classList.toggle('overflow-hidden', menuOpen && innerWidth < 1024)"
         class="hidden max-lg:block fixed inset-0 z-[100] bg-[var(--md-sys-color-primary)]/60"
         role="dialog" aria-modal="true" aria-label="منوی سامانه">

        <div x-show="menuOpen"
             x-data="{ dy: 0, sy: null, t0: 0, vh: innerHeight, kb: 0,
                 init() { this.vv = () => { const v = window.visualViewport; if (!v) return; this.vh = v.height; this.kb = Math.max(0, innerHeight - v.height - v.offsetTop) }; this.vv(); window.visualViewport?.addEventListener('resize', this.vv) },
                 destroy() { window.visualViewport?.removeEventListener('resize', this.vv) } }"
             x-transition:enter="transition-transform duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             x-transition:leave="transition-transform duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
             :style="{ bottom: kb + 'px', maxHeight: (vh - 16) + 'px', ...(dy ? { transform: 'translateY(' + dy + 'px)', transition: sy !== null ? 'none' : 'transform .2s ease-in' } : {}) }"
             class="absolute inset-x-0 h-[92dvh] flex flex-col rounded-t-[26px] bg-[var(--md-sys-color-surface)] shadow-[0_-6px_24px_color-mix(in_srgb,var(--md-sys-color-shadow)_22%,transparent)] transition-transform duration-300">

            <div class="shrink-0 touch-none select-none cursor-grab"
                 @pointerdown="sy = $event.clientY; t0 = performance.now()"
                 @pointermove="if (sy !== null) { dy = Math.max(0, $event.clientY - sy); if (dy > 6) $el.setPointerCapture?.($event.pointerId) }"
                 @pointerup="if (sy !== null) { const fast = dy / (performance.now() - t0) > 0.5; sy = null; if (dy > 120 || (fast && dy > 24)) { dy = innerHeight; closeMenu(); setTimeout(() => dy = 0, 260) } else dy = 0 }"
                 @pointercancel="sy = null; dy = 0">
                <div class="h-[30px] flex items-start justify-center pt-2.5">
                    <span class="block w-10 h-1 rounded-full bg-[var(--md-sys-color-on-surface-variant)] opacity-40"></span>
                </div>
                <div class="px-4 pb-3 flex items-center justify-between">
                    <x-ui.modals.close-button close="closeMenu" label="بستن" @pointerdown.stop="void 0"/>
                    <div class="flex items-center gap-2" @pointerdown.stop>
                        <x-ui.buttons.icon-toggle state="showRecentOnly" icon="history" title="بخش‌های اخیر" class="!flex"/>
                        <x-ui.buttons.icon-toggle state="pinEditMode" icon="push_pin" title="تنظیم سنجاق‌ها" class="!flex"/>
                        <x-ui.buttons.icon-toggle state="$store.focus.declutter" action="toggleDeclutter()" icon="unfold_less" icon-class="rotate-90" title="حالت خلوت" class="!flex"/>
                        <x-ui.buttons.icon-toggle state="$store.focus.active" action="$dispatch('set-focus', { on: !$store.focus.active }); closeMenu()" icon="self_improvement" title="حالت تمرکز" class="!flex"/>                        <div class="w-px h-6 bg-[var(--md-sys-color-outline-variant)]/50"></div>
                        <x-ui.buttons.form variant="none" size="icon" icon="logout" title="خروج" aria-label="خروج"
                                           x-on:click="document.querySelector('[wire\\\\:click=logout]')?.click()"
                                           class="cursor-pointer text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error-container)]/20"/>
                    </div>
                </div>
            </div>

            <div class="shrink-0 px-4 pb-3">
                <x-ui.forms.input name="sheet_search" label="جست‌وجو در منو" icon="search" x-model="search"/>
            </div>

            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 pt-1 pb-24 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden [mask-image:linear-gradient(transparent,#000_14px,#000_calc(100%-28px),transparent)]">

                <div x-show="railTabs.some(t => railMatches(t))" x-cloak class="mb-5">
                    <div class="px-1 mb-2.5 text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]">بخش‌های اصلی</div>
                    <div class="grid grid-cols-4 gap-x-1.5 gap-y-3.5">
                        <template x-for="tab in railTabs.filter(t => railMatches(t))" :key="tab.key">
                            <button type="button" @click="openRailTab(tab.key)"
                                    class="flex flex-col items-center gap-1.5 text-[10px] font-bold text-[var(--md-sys-color-on-surface)] active:scale-95 transition-transform">
                                <span class="relative w-[52px] h-[52px] rounded-[18px] flex items-center justify-center transition-colors"
                                      :class="tab.key === railActive ? 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' : 'bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface-variant)]'">
                                    <span class="material-symbols-rounded text-[26px]" :class="tab.key === railActive ? 'font-fill' : ''" x-text="tab.icon"></span>
                                    <template x-if="tab.pilot"><x-ui.pilot-mark/></template>
                                    <template x-if="tab.badge && tab.key !== railActive"><x-ui.notification-badge/></template>
                                </span>
                                <span class="max-w-full truncate px-0.5" x-text="tab.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div x-show="allVisibleItems.length" x-cloak>
                    <div class="px-1 mb-1 text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]">سایر بخش‌ها</div>
                    <template x-for="item in allVisibleItems" :key="item.id">
                        <a :href="item.disabled ? '#' : (item.href === '-' ? '#' : item.href)"
                           :data-module="item.module"
                           :aria-disabled="item.disabled ? 'true' : 'false'"
                           @click="item.disabled || $store.menuBadges.set(item.id, false); openInPlace(item, $event)"
                           class="flex items-center gap-3 py-2.5 border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)] active:bg-[var(--md-sys-color-surface-container)] transition-colors"
                           :class="item.disabled ? 'opacity-40' : ''">
                            <span class="relative w-9 h-9 shrink-0 rounded-xl flex items-center justify-center bg-[var(--md-sys-color-surface-container)] text-[var(--md-sys-color-on-surface-variant)]">
                                <span class="material-symbols-rounded text-[20px]" x-text="item.icon"></span>
                                <template x-if="item.pilot"><x-ui.pilot-mark/></template>
                                <template x-if="item.hasNotification"><x-ui.notification-badge/></template>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[13px] font-bold text-[var(--md-sys-color-on-surface)] truncate" x-html="highlight(item.title, search)"></span>
                                <span class="block text-[11px] text-[var(--md-sys-color-on-surface-variant)] truncate opacity-75" x-html="highlight(item.sub, search)"></span>
                            </span>
                            <button type="button" x-show="item.pin && (pinEditMode || isPinned(item))" @click="togglePin(item, $event)"
                                    :aria-pressed="isPinned(item)" :aria-label="isPinned(item) ? 'برداشتن سنجاق از دسترسی سریع' : 'سنجاق در دسترسی سریع'"
                                    class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center active:scale-95 transition-colors"
                                    :class="isPinned(item) ? 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' : 'text-[var(--md-sys-color-primary)]'">
                                <span class="material-symbols-rounded text-[16px]" :class="isPinned(item) ? 'font-fill rotate-45' : ''">push_pin</span>
                            </button>
                            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-on-surface-variant)] opacity-50">chevron_left</span>
                        </a>
                    </template>
                </div>

                <div x-show="search.trim() !== '' && !railTabs.some(t => railMatches(t)) && !allVisibleItems.length" x-cloak>
                    <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد"/>
                </div>
                <div x-show="showRecentOnly && search.trim() === '' && !allVisibleItems.length" x-cloak>
                    <x-ui.empty icon="history_toggle_off" title="هنوز بخشی باز نکرده‌اید."/>
                </div>
            </div>
        </div>
    </div>
</template>
