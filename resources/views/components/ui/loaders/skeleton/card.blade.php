@props(['lines' => 2, 'image' => 'h-24'])

<div {{ $attributes->merge(['class' => 'rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 flex flex-col gap-2']) }}>
    <x-ui.loaders.skeleton.bar width="w-full" :height="$image"/>
    <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3.5"/>
    @if($lines > 1)
        <x-ui.loaders.skeleton.bar width="w-2/5" height="h-3"/>
    @endif
</div>
