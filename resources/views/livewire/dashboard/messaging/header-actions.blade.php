@php($grey = '!bg-[var(--md-sys-color-surface-variant)] hover:!bg-[color-mix(in_srgb,var(--md-sys-color-primary)_10%,transparent)] hover:!text-[var(--md-sys-color-primary)] hover:!translate-y-0')

<x-ui.buttons.form variant="tonal" size="sm-icon" icon="search" x-on:click="openMessageSearch()" aria-label="جستجوی پیام" title="جستجوی پیام"
        class="max-md:!hidden"
        x-bind:class="[headerBtnClass(false), searchMessages ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : '{{ $grey }}']"/>

<x-ui.buttons.form variant="tonal" size="sm-icon" icon="filter_alt" x-on:click="toggleFilterPanel()" aria-label="فیلتر نوع محتوا" title="فیلتر نوع محتوا"
        class="max-md:!hidden"
        x-bind:class="[headerBtnClass(false), typeFilterOpen ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : (typeFilter ? '{{ $grey }} !text-[var(--md-sys-color-primary)]' : '{{ $grey }}')]"/>

<x-ui.buttons.form variant="tonal" size="sm-icon" icon="bookmarks" x-on:click="toggleBookmarks()" aria-label="پیام‌های نشان‌شده" title="پیام‌های نشان‌شده"
        class="max-md:!hidden"
        x-bind:class="[headerBtnClass(false), bookmarksOpen ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : '{{ $grey }}']"/>

<span class="h-4 w-px self-center mx-1 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_100%,transparent)]" :class="headerBtnClass(false, 'block')" aria-hidden="true"></span>

{{ $sound ?? '' }}

<div class="items-center" :class="headerBtnClass(false, 'block')">
    @include('livewire.dashboard.messaging.pattern-picker')
</div>

<span class="h-4 w-px self-center mx-1 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_100%,transparent)]" :class="headerBtnClass(false, 'block')" aria-hidden="true"></span>

<x-ui.buttons.form variant="tonal" size="sm-icon" icon="info" x-on:click="showInfo = !showInfo" aria-label="اطلاعات بیشتر" title="اطلاعات بیشتر"
        class="max-md:!hidden {{ $grey }}" x-bind:class="headerBtnClass(false)"/>

<x-ui.buttons.form variant="tonal" size="sm-icon" icon="arrow_forward" x-on:click="backToList()" aria-label="{{ $closeLabel ?? 'بازگشت' }}" title="{{ $closeLabel ?? 'بازگشت' }}"
        class="max-md:!hidden {{ $grey }}" x-bind:class="headerBtnClass(false)"/>

<x-ui.modals.maximize-button alpine-class="headerBtnClass(false)"/>

<x-ui.buttons.form variant="tonal" size="sm-icon" x-on:click="toggleHeaderDeclutter()" x-bind:aria-pressed="headerDeclutter"
        x-bind:aria-label="headerDeclutter ? 'نمایش سربرگ' : 'خلوت‌سازی'"
        x-bind:title="headerDeclutter ? 'نمایش سربرگ' : 'پنهان‌کردن سربرگ'"
        class="max-md:!hidden {{ $grey }}"
        x-bind:class="{ 'mx-auto opacity-0': headerDeclutter }">
    <span class="material-symbols-rounded text-[18px] leading-none rotate-90" x-text="headerDeclutter ? 'unfold_more' : 'unfold_less'"></span>
</x-ui.buttons.form>
<div class="hidden min-[480px]:block md:hidden">
    <x-ui.modals.maximize-button/>
</div>
<div x-data="{ open: false, pos: {} }">
    <x-ui.buttons.form variant="tonal" size="sm-icon" icon="apps" id="chat-header-tools-trigger"
            x-on:click="pos = $el.getBoundingClientRect().toJSON(); open = !open"
            aria-label="ابزارهای بیشتر" title="ابزارهای بیشتر"
            class="md:!hidden {{ $grey }}"/>
    <template x-teleport="body">
        <div x-show="open" x-cloak dir="rtl"
             x-on:click.away="if (!document.getElementById('chat-header-tools-trigger')?.contains($event.target)) open = false"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             :style="{ position: 'fixed', top: (pos.bottom + 8) + 'px', left: pos.left + 'px' }"
             class="p-1.5 rounded-xl z-40 bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]"
             role="menu" aria-label="ابزارهای بیشتر">
            {{ $leadingOverflow ?? '' }}
            <button type="button" x-on:click="open = false; openMessageSearch()"
                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                <span class="material-symbols-rounded text-[16px]">search</span>
                <span>جستجوی پیام</span>
            </button>
            <button type="button" x-on:click="open = false; toggleFilterPanel()"
                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                <span class="material-symbols-rounded text-[16px]">filter_alt</span>
                <span>فیلتر نوع محتوا</span>
            </button>
            <button type="button" x-on:click="open = false; toggleBookmarks()"
                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                <span class="material-symbols-rounded text-[16px]">bookmarks</span>
                <span>پیام‌های نشان‌شده</span>
            </button>
            {{ $overflow ?? '' }}
            <button type="button" x-on:click="open = false; $dispatch('open-pattern', { bottom: document.getElementById('chat-header-tools-trigger').getBoundingClientRect().bottom, left: document.getElementById('chat-header-tools-trigger').getBoundingClientRect().left })"
                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                <span class="material-symbols-rounded text-[16px]">texture</span>
                <span>پیش زمینه چت</span>
            </button>
            <button type="button" x-on:click="open = false; showInfo = !showInfo"
                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                <span class="material-symbols-rounded text-[16px]">info</span>
                <span>اطلاعات بیشتر</span>
            </button>
            <div class="min-[480px]:hidden">
                <button type="button" x-on:click="open = false; toggleMaximize()"
                        class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                    <span class="material-symbols-rounded text-[16px]" x-text="max ? 'close_fullscreen' : 'open_in_full'" aria-hidden="true"></span>
                    <span x-text="max ? 'کوچک کردن' : 'بزرگ کردن'"></span>
                </button>
            </div>
            <button type="button" x-on:click="open = false; toggleHeaderDeclutter()"
                    class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                <span class="material-symbols-rounded text-[16px] rotate-90" aria-hidden="true">unfold_less</span>
                <span>خلوت‌سازی</span>
            </button>
        </div>
    </template>
</div>