@props(['icon', 'title', 'count' => null, 'countLabel' => 'مورد', 'ai' => false, 'guide' => null])

<div class="group/title flex flex-wrap items-center gap-3 mb-8">
    <div
        class="w-8 h-8 rounded-lg {{ $ai ? 'bg-[var(--ai-bg)] text-[var(--ai-color)]' : 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-tertiary-container)]' }} flex items-center justify-center">
        <span class="material-symbols-rounded text-base font-fill">{{ $icon }}</span>
    </div>
    <h2 class="text-base font-bold text-[var(--md-sys-color-on-surface)]">{{ $title }}</h2>
    <div class="flex-1 h-px bg-[var(--md-sys-color-outline-variant)]/50"></div>
    @if(isset($actions) || $guide)
        <div class="flex items-center gap-2">
            @isset($actions)
                {{ $actions }}
            @endisset
            @if($guide)
                <x-ui.buttons.title-more :guide="$guide"/>
            @endif
        </div>
    @endif
    @if($count !== null)
        <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg group-has-[[data-unread]]/title:hidden
                     bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
            {{ convertToPersian($count) }} {{ $countLabel }}
        </span>
    @endif
</div>
