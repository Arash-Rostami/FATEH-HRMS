@props(['label' => null, 'maximize' => true, 'collapse' => true])

<div {{ $attributes->merge(['class' => 'flex min-h-8 w-full flex-nowrap items-center justify-end gap-0.5']) }}>
    @if($label && $collapse)
        <span x-show="headerDeclutter" x-cloak class="me-auto">{{ $label }}</span>
    @endif
    <div x-show="!headerDeclutter || headerDeclutterExit" x-cloak
         class="inline-flex flex-nowrap items-center gap-0.5"
         :class="headerDeclutterExit ? 'animate-slide-fade-to-left' : ''">
        {{ $slot }}
        @if($maximize)
            <x-ui.modals.maximize-button size="xs"/>
        @endif
    </div>
    {{ $extra ?? '' }}
    @if($collapse)
    <button type="button" @click="toggleHeaderDeclutter()"
            :aria-pressed="headerDeclutter" :aria-expanded="!headerDeclutter"
            :aria-label="headerDeclutter ? 'نمایش ابزارها' : 'خلوت‌سازی ابزارها'"
            :title="headerDeclutter ? 'نمایش ابزارها' : 'پنهان‌کردن ابزارها'"
            :class="headerDeclutter ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)]'"
            class="inline-flex h-8 w-8 items-center justify-center p-0 rounded-lg transition-colors normal-case active:scale-95">
        <span class="material-symbols-rounded text-[18px] leading-none rotate-90" x-text="headerDeclutter ? 'unfold_more' : 'unfold_less'"></span>
    </button>
    @endif
</div>
