@php
    $tier = $tier ?? 'member';
    $compact = $compact ?? false;
    $showToggle = $showToggle ?? false;
    $deptCode = $deptCode ?? '';
    $childCount = $childCount ?? 0;
    $key = $key ?? ('orgc-node-' . $user->id);
    $d = $statusPresenter->nodeData($user, $tier);
    $p = $d['p'];
    $obscured = $d['obscured'];
    $position = $d['position'];
    $deptName = $d['deptName'];
    $rankMeta = $d['rankMeta'];
    $tierConfig = $d['tierConfig'];
    $aboutPayload = $d['aboutPayload'];
@endphp

<div
    wire:key="{{ $key }}"
    tabindex="0"
    role="button"
    aria-label="{{ $user->name }} — {{ $position }}"
    x-on:click.stop="$dispatch('open-about-me', {{ \Illuminate\Support\Js::from($aboutPayload) }}); $wire.openAboutMe({{ $user->id }})"
    x-on:keydown.enter.prevent="$dispatch('open-about-me', {{ \Illuminate\Support\Js::from($aboutPayload) }}); $wire.openAboutMe({{ $user->id }})"
    x-on:keydown.space.prevent="$dispatch('open-about-me', {{ \Illuminate\Support\Js::from($aboutPayload) }}); $wire.openAboutMe({{ $user->id }})"
    @class([
        'group relative flex cursor-pointer select-none items-center border focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-primary)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--md-sys-color-surface)]',
        'min-w-0 gap-2 rounded-xl border-[var(--md-sys-color-outline-variant)]/60 bg-[var(--md-sys-color-surface)] px-2.5 py-1.5 text-start transition-colors hover:bg-[var(--md-sys-color-surface-container-high)]' => $compact,
        "orgc-node flex-col {$tierConfig['width']} {$tierConfig['surface']} {$tierConfig['shadow']} {$tierConfig['spacing']} {$tierConfig['border']} rounded-2xl px-3 pt-3.5 pb-3 transition-[box-shadow,border-color] duration-200 hover:shadow-xl" => !$compact,
    ])
>
    <div class="absolute top-0 inset-x-5 h-[2px] rounded-full {{ $tierConfig['accent'] }} opacity-90 {{ $compact ? 'hidden' : '' }}"></div>

    @if($showToggle && $tier === 'apex')
        <button
            type="button"
            x-on:click.stop="toggleDept(@js($deptCode))"
            aria-label="نمایش/پنهان‌سازی اعضای دپارتمان"
            title="نمایش یا پنهان‌کردن اعضا"
            class="absolute !-bottom-3.5 left-1/2 -translate-x-1/2 w-7 h-7 rounded-full bg-[var(--md-sys-color-surface-container-high)] hover:bg-[var(--md-sys-color-surface-container-highest)] border border-[var(--md-sys-color-outline-variant)] flex items-center justify-center text-[var(--md-sys-color-on-surface-variant)] hover:text-[var(--md-sys-color-primary)] shadow-md transition-colors duration-150 z-20 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--md-sys-color-primary)]"
        >
            <span class="material-symbols-rounded text-[16px] transition-transform duration-200 ease-out" :class="collapsed[@js($deptCode)] ? '' : 'rotate-180'">keyboard_arrow_down</span>
        </button>
    @endif

    <div class="relative shrink-0 {{ $compact ? 'size-10' : 'mb-2.5 ' . $tierConfig['avatar'] }} {{ $obscured ? 'opacity-50 grayscale' : '' }} transition-[opacity,filter] duration-200">
        <x-dashboard.user-avatar :user="$user" :size="null" class="{{ $p->imageClasses() }}"/>
    </div>

    <div class="{{ $compact ? 'min-w-0 flex-1' : 'w-full space-y-1.5 text-center' }} {{ $obscured ? 'opacity-60 blur-[1.5px]' : '' }} transition-[opacity,filter] duration-200 group-hover:opacity-100 group-hover:blur-none">
        <h4 class="font-bold text-[var(--md-sys-color-on-surface)] flex items-center gap-1 tracking-tight leading-snug {{ $compact ? 'text-sm' : 'justify-center text-[12.5px]' }}" title="{{ $user->name }}">
            @if($tier === 'head' && $childCount > 1)
                <span class="inline-flex shrink-0 items-center gap-0.5 rounded-md bg-[var(--md-sys-color-tertiary-container)] px-1.5 py-[2px] text-[10px] font-bold leading-none text-[var(--md-sys-color-on-tertiary-container)]" title="سرپرست {{ convertToPersian($childCount) }} دپارتمان زیرمجموعه">
                    <span class="material-symbols-rounded text-[12px] leading-none">account_tree</span>
                    {{ convertToPersian($childCount) }}
                </span>
            @endif
            <span class="truncate">{{ $user->name }}</span>
        </h4>

        <div class="flex {{ $compact ? 'mt-0.5' : 'justify-center' }}">
            <span class="inline-flex items-center gap-1 px-2 py-[3px] rounded-full text-[10px] font-medium tracking-tight {{ $rankMeta['chip'] }} max-w-full leading-none" title="{{ $position }}">
                <span class="material-symbols-rounded text-[12px] shrink-0 leading-none">{{ $rankMeta['icon'] }}</span>
                <span class="truncate">{{ $position }}</span>
            </span>
        </div>

        @if($deptName && $tier !== 'member')
            <p class="text-[9.5px] font-normal text-[var(--md-sys-color-on-surface-variant)]/85 truncate leading-none pt-0.5">
                {{ $deptName }}
            </p>
        @endif
    </div>

    @if($compact)
        <span class="material-symbols-rounded shrink-0 !text-base text-[var(--md-sys-color-on-surface-variant)]" aria-hidden="true">chevron_left</span>
    @endif
</div>
