@props(['items' => [], 'label' => 'آمار و وضعیت', 'width' => 'max-w-2xl'])

<div role="group" class="relative z-10 w-full {{ $width }} mx-auto mt-6" aria-label="{{ $label }}">
    <div @class(['grid grid-cols-2 gap-2.5 p-2 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm', 'sm:grid-cols-4' => count($items) >= 4, 'sm:grid-cols-3' => count($items) === 3])>
        @foreach($items as $item)
            <div class="flex items-center gap-3 p-2.5 rounded-xl transition-colors hover:bg-[var(--md-sys-color-surface-container-high)]">
                <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] shrink-0">
                    <span class="material-symbols-rounded text-[20px]" aria-hidden="true">{{ $item['icon'] }}</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-xs font-medium text-[var(--md-sys-color-on-surface-variant)] truncate">{{ $item['label'] }}</span>
                    @if(isset($item['expr']))
                        <span class="text-base font-bold tracking-tight text-[var(--md-sys-color-on-surface)]" x-text="{{ $item['expr'] }}"></span>
                    @else
                        <span class="text-base font-bold tracking-tight text-[var(--md-sys-color-on-surface)]">{{ convertToPersian((string) $item['value']) }}</span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
