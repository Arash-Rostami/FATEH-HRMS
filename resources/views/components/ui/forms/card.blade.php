@props(['title' => null, 'description' => null, 'actions' => null])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-6 transition-all']) }}>
    @if($title)
        <div class="mb-6 flex items-center justify-between border-b border-[var(--md-sys-color-outline-variant)] pb-4">
            <div>
                <h3 class="text-lg font-bold leading-6 text-[var(--md-sys-color-on-surface)]">{{ $title }}</h3>
                @if($description)
                    <p class="mt-1 text-sm text-[var(--md-sys-color-on-surface-variant)]">{{ $description }}</p>
                @endif
            </div>
            @if($actions)
                <div class="flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif
    
    {{ $slot }}
</div>
