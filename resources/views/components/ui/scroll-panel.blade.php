@props(['maxHeight' => 'md:max-h-[calc(100svh-8rem)] lg:max-h-[calc(100svh-6rem)]', 'gap' => 'gap-4'])

<div {{ $attributes->merge(['class' => "relative w-full max-w-[88rem] shell-wide mx-auto md:h-screen overflow-x-visible md:overflow-y-clip flex flex-col $gap $maxHeight"]) }}>
    {{ $slot }}
</div>
