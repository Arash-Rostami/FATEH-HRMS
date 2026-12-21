@props(['trigger' => null, 'frame' => false, 'body' => false])

@if($frame)
<div x-data="{ open: false, active: false }"
     x-init="$watch('open', value => { if(value) { requestAnimationFrame(() => requestAnimationFrame(() => active = true)) } else { active = false } })"
     x-on:open-release.window="open = true; $store.chrome.load('release')"
     class="relative">
    <template x-teleport="body">
        <div class="custom-modal"
             :class="{ 'active': active }"
             style="display: none;"
             x-show="open"
             x-layer="open"
             x-on:keydown.escape.window="if (open) open = false"
             x-transition:enter="transition duration-0"
             x-transition:leave="transition duration-1000 delay-1000"
             dir="rtl">

            <span class="modal-slats" aria-hidden="true">@foreach(range(0, 6) as $k)<i style="--k: {{ $k }}"></i>@endforeach</span>

            <x-ui.modals.close-button close="open = false" tone="on-primary" size="lg"
                class="!hidden md:!flex !absolute top-10 right-10 z-[10002]"
                x-bind:class="active ? 'opacity-100 duration-300 delay-500' : 'opacity-0 duration-300'"/>

            <div class="custom-modal-scroll">
                <div class="custom-modal-content modal-docked text-right">

                    <div class="relative">
                        <h3 class="modal-title">یادداشت‌های انتشار</h3>
                        <x-ui.modals.close-button close="open = false" tone="on-primary" size="sm" class="!absolute left-0 top-0 md:!hidden"/>
                    </div>

                    <div class="modal-message">
                        <x-dashboard.lazy.body name="release" title="بارگذاری یادداشت‌ها انجام نشد"/>
                    </div>

                </div>
            </div>
        </div>
    </template>
</div>
@elseif($body)
<div class="relative rounded-2xl mb-6 overflow-hidden bg-[var(--md-sys-color-primary-container)] p-5">
    <div class="absolute inset-0 opacity-[0.07] pointer-events-none"
         style="background-image:radial-gradient(circle,var(--md-sys-color-on-primary-container) 1px,transparent 1px);background-size:28px 28px"></div>
    <div class="absolute -left-12 -top-12 w-40 h-40 rounded-full blur-3xl opacity-20 pointer-events-none bg-[var(--md-sys-color-primary)]"></div>
    <span class="material-symbols-rounded absolute -left-2 -bottom-4 opacity-[0.07] pointer-events-none select-none text-[var(--md-sys-color-on-primary-container)]"
          style="font-size:120px">new_releases</span>

    <div class="relative flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 bg-[var(--md-sys-color-primary)]">
            <span class="material-symbols-rounded text-xl text-[var(--md-sys-color-on-primary)]"
                  style="font-variation-settings:'FILL' 1,'wght' 400,'GRAD' 0,'opsz' 24">new_releases</span>
        </div>
        <p class="text-xs font-bold text-[var(--md-sys-color-on-primary-container)]">قابلیت‌های تازه و تغییرات هر نسخه</p>
    </div>

    <div class="relative mt-4 pt-4 border-t border-[var(--md-sys-color-on-primary-container)]/15 flex items-center justify-between gap-3 flex-wrap">
        <div class="flex items-center gap-2.5">
            <span class="material-symbols-rounded text-lg text-[var(--md-sys-color-on-primary-container)]/80"
                  style="font-variation-settings:'FILL' 1">tips_and_updates</span>
            <p class="text-[11px] text-[var(--md-sys-color-on-primary-container)]/70 leading-5">اگر پیشنهادی برای بهبود سامانه یا افزودن یک قابلیت دارید، آن را ثبت کنید.</p>
        </div>
        <x-ui.buttons.form size="sm" class="shrink-0"
                           @click="open = false; $dispatch('open-release-request', { type: 'recommendation' })">ثبت پیشنهاد</x-ui.buttons.form>
    </div>
</div>

<div class="text-right space-y-8 pr-4">

    @foreach($checkpoints as $checkpoint)
        <div class="relative border-r-2 border-[var(--md-sys-color-outline-variant)]/40 pr-6 pb-8 last:border-0 last:pb-0">
            @if($checkpoint['newest'])
                <div class="absolute -right-[9px] top-0 w-4 h-4 rounded-full z-10
                            bg-[var(--md-sys-color-primary-container)]
                            border-2 border-[var(--md-sys-color-primary)]
                            flex items-center justify-center
                            shadow-[0_0_8px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)]">
                    <div class="w-1.5 h-1.5 rounded-full bg-[var(--md-sys-color-primary)]"></div>
                </div>
            @else
                <div class="absolute -right-[9px] top-0 w-4 h-4 rounded-full z-10
                            bg-[var(--md-sys-color-surface-variant)]
                            border-2 border-[var(--md-sys-color-outline-variant)]
                            flex items-center justify-center">
                    <div class="w-1.5 h-1.5 rounded-full bg-[var(--md-sys-color-outline)]"></div>
                </div>
            @endif

            <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 gap-2">
                <div class="flex items-center gap-2">
                    <span dir="ltr" class="text-sm font-mono font-bold px-2.5 py-1 rounded-lg {{ $checkpoint['chip'] }}">{{ $checkpoint['version'] }}</span>
                    <span class="text-[10px] uppercase tracking-widest font-bold px-2 py-0.5 rounded-lg bg-[var(--md-sys-color-{{ $checkpoint['badgeTone'] }}-container)] text-[var(--md-sys-color-on-{{ $checkpoint['badgeTone'] }}-container)]">{{ $checkpoint['badge'] }}</span>
                </div>
                <span class="text-[11px] text-[var(--md-sys-color-on-surface-variant)] tracking-wider">{{ $checkpoint['period'] }}</span>
            </div>

            <div class="rounded-xl p-4 bg-[var(--md-sys-color-surface-container-highest)]">
                <div class="flex items-center gap-2 mb-3">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 bg-[var(--md-sys-color-{{ $checkpoint['tone'] }}-container)] text-[var(--md-sys-color-on-{{ $checkpoint['tone'] }}-container)]">
                        <span class="material-symbols-rounded text-sm" style="font-variation-settings:'FILL' 1,'wght' 400,'GRAD' 0,'opsz' 24">{{ $checkpoint['theme_icon'] }}</span>
                    </div>
                    <h5 class="text-[10px] uppercase tracking-widest font-bold text-[var(--md-sys-color-on-surface-variant)]">{{ $checkpoint['theme_title'] }}</h5>
                </div>
                <ul class="space-y-2">
                    @foreach($checkpoint['items'] as $item)
                        <x-dashboard.modal.release-note :color="$checkpoint['tone']" :title="$item['title']" :desc="$item['desc']"/>
                    @endforeach
                </ul>
            </div>

            @if(!empty($checkpoint['fixes']))
                <div class="rounded-xl p-4 mt-3 bg-[var(--md-sys-color-surface-container-highest)]">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]">
                            <span class="material-symbols-rounded text-sm" style="font-variation-settings:'FILL' 1,'wght' 400,'GRAD' 0,'opsz' 24">build_circle</span>
                        </div>
                        <h5 class="text-[10px] uppercase tracking-widest font-bold text-[var(--md-sys-color-on-surface-variant)]">اصلاح‌ها و بهبودها</h5>
                    </div>
                    <ul class="space-y-2">
                        @foreach($checkpoint['fixes'] as $fix)
                            <x-dashboard.modal.release-note color="secondary" :title="$fix['title']" :desc="$fix['desc']"/>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endforeach

    <x-ui.tools-panel title="معرفی بخش‌های سامانه" icon="inventory_2" tone="tertiary" :hint="$allModules->count() . ' ماژول'">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($allModules as $module)
                <div class="rounded-xl p-3 bg-[var(--md-sys-color-surface-container-highest)]">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]"
                              style="font-variation-settings:'FILL' 1,'wght' 400,'GRAD' 0,'opsz' 24">{{ $module['icon'] ?? 'widgets' }}</span>
                        <h5 class="text-xs font-semibold text-[var(--md-sys-color-on-surface)]">{{ trim($module['title'] ?? 'ماژول') }}</h5>
                    </div>
                    <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">
                        {{ $module['summary'] ?? ($module['content'] ?? 'توضیحی ثبت نشده است.') }}
                    </p>
                </div>
            @endforeach
        </div>
    </x-ui.tools-panel>

</div>

<div class="mt-8 pt-4 border-t border-[var(--md-sys-color-outline-variant)]/50 text-center text-[11px] text-[var(--md-sys-color-on-surface-variant)]/60">
    تمام حقوق محفوظ است &copy; {{ date('Y') }}
</div>
@else
<div @pointerenter.once="$store.chrome.load('release')" class="relative">

    @if($trigger)
        <div @click="$dispatch('open-release')" class="cursor-pointer">{{ $trigger }}</div>
    @else
        <button type="button" @click="$dispatch('open-release')"
                @if(appUpdateIsRecent()) title="به‌روزرسانی اخیر — کمتر از یک هفته پیش" @endif
                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium hover:bg-[var(--md-sys-color-surface-container-high)] transition-colors group">
            <span class="material-symbols-rounded text-[20px] text-[var(--md-sys-color-primary)] group-hover:scale-110 transition-transform">new_releases</span>
            یادداشت‌های انتشار
            <x-ui.pulse-dot/>
        </button>
    @endif
</div>
@endif
