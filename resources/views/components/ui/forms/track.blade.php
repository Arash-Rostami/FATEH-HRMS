@props(['size' => 'md', 'on' => false, 'alpine' => null])

@php
    $sizeClasses = $size === 'sm'
        ? 'w-9 h-5 rounded-lg after:size-3 after:rounded-xl data-[on=true]:after:translate-x-4 rtl:data-[on=true]:after:-translate-x-4 peer-checked:after:translate-x-4 rtl:peer-checked:after:-translate-x-4'
        : 'w-12 h-7 rounded-xl after:size-5 after:rounded-xl data-[on=true]:after:translate-x-full rtl:data-[on=true]:after:-translate-x-full peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full';
@endphp

<span
    @if($alpine) :data-on="!!({{ $alpine }})" @else data-on="{{ $on ? 'true' : 'false' }}" @endif
    {{ $attributes->class([
        "relative block shrink-0 bg-[var(--md-sys-color-surface-variant)] shadow-inner transition-colors duration-200 peer-focus:outline-none",
        "data-[on=true]:bg-[var(--md-sys-color-primary)] peer-checked:bg-[var(--md-sys-color-primary)]",
        "after:content-[''] after:absolute after:top-1 after:start-1 after:bg-white after:border after:border-gray-300 after:transition-all",
        "data-[on=true]:after:border-white peer-checked:after:border-white",
        $sizeClasses,
    ]) }}></span>
