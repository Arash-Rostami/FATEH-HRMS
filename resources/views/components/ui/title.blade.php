@props(['icon', 'title', 'count' => null, 'countLabel' => 'مورد', 'ai' => false, 'guide' => null, 'short' => null, 'wrap' => false, 'mark' => false, 'flush' => false])

<div class="group/title flex {{ $wrap ? 'flex-nowrap' : 'flex-wrap max-md:flex-nowrap' }} items-center gap-3{{ $flush ? '' : ' mb-8' }}">
    <div
        class="w-8 h-8 {{ $wrap ? 'shrink-0' : '' }} rounded-lg {{ $ai ? 'bg-[var(--ai-bg)] text-[var(--ai-color)]' : 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-tertiary-container)]' }} flex items-center justify-center">
        <span class="material-symbols-rounded text-base font-fill">{{ $icon }}</span>
    </div>
    <h2 title="{{ $title }}" class="text-base font-bold text-[var(--md-sys-color-on-surface)] {{ $wrap ? 'min-w-0 wrap-break-word' : 'max-md:min-w-0 max-md:truncate' }}"><span class="md:hidden">{{ $short ?? $title }}</span><span class="max-md:hidden">{{ $title }}</span>@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif</h2>
    <div class="flex-1 min-w-0 h-px bg-[var(--md-sys-color-outline-variant)]/50"></div>
    @if(isset($actions) || $guide)
        <div class="title-actions flex items-center gap-2 shrink-0">
            @isset($actions)
                {{ $actions }}
            @endisset
            @if($guide)
                <x-ui.buttons.title-more :guide="$guide"/>
            @endif
        </div>
    @endif
    @if($count !== null)
        <span wire:key="ui-title-count" class="title-count max-md:hidden text-[11px] font-bold px-2.5 py-1 rounded-lg group-has-[[data-unread]]/title:hidden
                     bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-tertiary-container)]">
            {{ convertToPersian($count) }} {{ $countLabel }}
        </span>
    @endif
</div>
