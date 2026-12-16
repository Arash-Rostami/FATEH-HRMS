@props(['down' => 'stepScale(-1)', 'up' => 'stepScale(1)', 'reset' => 'resetScale()', 'canDown' => 'canShrinkScale()', 'canUp' => 'canGrowScale()', 'isDefault' => 'isDefaultScale()', 'text' => 'scaleLabel()', 'downTitle' => 'کوچک‌کردن آیکون‌ها و دکمه‌ها', 'upTitle' => 'بزرگ‌کردن آیکون‌ها و دکمه‌ها', 'groupLabel' => 'اندازهٔ آیکون‌ها و دکمه‌ها', 'resetTitle' => 'بازگشت به اندازهٔ پیش‌فرض', 'spread' => false, 'targets' => false])
<div class="flex items-center gap-0.5 p-0.5 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] {{ $spread ? 'w-full justify-between' : '' }}" role="group" aria-label="{{ $targets ? 'اندازهٔ نمایش' : $groupLabel }}">
    @if($targets)
        <span class="flex items-center gap-0.5" role="group" aria-label="هدف اندازه">
            <button type="button" x-on:click="setScaleTarget('ui')"
                    :aria-pressed="scaleTarget !== 'text'"
                    title="اندازهٔ آیکون‌ها و دکمه‌ها"
                    aria-label="اندازهٔ آیکون‌ها و دکمه‌ها"
                    :class="scaleTarget !== 'text'
                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                        : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)]'"
                    class="flex items-center justify-center w-7 h-7 rounded-lg active:scale-95 transition-all duration-200">
                <span class="material-symbols-rounded text-[16px]">zoom_in</span>
            </button>
            <button type="button" x-on:click="setScaleTarget('text')"
                    :aria-pressed="scaleTarget === 'text'"
                    title="اندازهٔ متن پیام‌ها"
                    aria-label="اندازهٔ متن پیام‌ها"
                    :class="scaleTarget === 'text'
                        ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'
                        : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)]'"
                    class="flex items-center justify-center w-7 h-7 rounded-lg active:scale-95 transition-all duration-200">
                <span class="material-symbols-rounded text-[16px]">text_increase</span>
            </button>
        </span>
    @endif
    <button
        type="button"
        x-on:click="{{ $down }}"
        :disabled="!({{ $canDown }})"
        title="{{ $targets ? 'کوچک‌کردن' : $downTitle }}"
        aria-label="{{ $targets ? 'کوچک‌کردن' : $downTitle }}"
        class="flex items-center justify-center w-7 h-7 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] active:scale-95 disabled:opacity-40 disabled:pointer-events-none transition-all duration-200"
    >
        <span class="material-symbols-rounded text-[18px]">remove</span>
    </button>
    <button
        type="button"
        x-on:click="{{ $reset }}"
        :disabled="{{ $isDefault }}"
        title="{{ $resetTitle }}"
        aria-label="{{ $resetTitle }}"
        class="flex items-center justify-center gap-0.5 min-w-[2.75rem] h-7 px-1.5 rounded-lg text-[11px] font-bold tabular-nums text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-primary)] hover:text-[var(--md-sys-color-on-primary)] active:scale-95 disabled:text-[var(--md-sys-color-on-surface-variant)] disabled:opacity-60 disabled:pointer-events-none transition-all duration-200"
    >
        <span x-show="!({{ $isDefault }})" x-cloak class="material-symbols-rounded text-[14px] leading-none">restart_alt</span>
        <span x-text="{{ $text }}">۱۰۰٪</span>
    </button>
    <button
        type="button"
        x-on:click="{{ $up }}"
        :disabled="!({{ $canUp }})"
        title="{{ $targets ? 'بزرگ‌کردن' : $upTitle }}"
        aria-label="{{ $targets ? 'بزرگ‌کردن' : $upTitle }}"
        class="flex items-center justify-center w-7 h-7 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] active:scale-95 disabled:opacity-40 disabled:pointer-events-none transition-all duration-200"
    >
        <span class="material-symbols-rounded text-[18px]">add</span>
    </button>
</div>
