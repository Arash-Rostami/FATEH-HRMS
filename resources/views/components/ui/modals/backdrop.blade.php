@props([
    'minimizable' => false,
    'onMinimize'  => 'minimize()',
    'onClose'     => 'closeModal()',
    'width'       => 'max-w-md',
    'label'       => null,
])

<div
    x-init="if (open) $store.toolStack.open($el); $watch('open', value => value ? $store.toolStack.open($el) : $store.toolStack.close($el))"
    x-trap.noreturn="open && $store.toolStack.top === $el"
    :style="{ zIndex: $store.toolStack.top === $el ? 50 : 49 }"
    role="dialog" :aria-modal="$store.toolStack.top === $el" aria-label="{{ $label }}"
    :inert="$store.toolStack.top !== $el"
    {{ $attributes->merge(['class' => 'fixed inset-0 flex items-center justify-center bg-[var(--md-sys-color-primary)]/60']) }}
    @click.self="{{ $minimizable ? $onMinimize : null }}"
    x-transition x-cloak
>
    <div class="w-full {{ $width }} mx-4 max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl shadow-lg"
         style="background:var(--md-sys-color-surface);box-shadow:0 24px 80px rgba(0,0,0,.28);">

        <div class="relative overflow-hidden rounded-t-2xl px-5 py-4"
             style="background:linear-gradient(135deg,var(--md-sys-color-primary),color-mix(in srgb,var(--md-sys-color-primary) 78%,#000 22%));border-bottom:1px solid rgba(255,255,255,.08);">
            <div class="absolute inset-0 pointer-events-none opacity-25"
                 style="background:linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);animation:shimmer 6s linear infinite;"></div>

            <div class="relative flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                         style="background:rgba(255,255,255,.12);">{{ $icon }}</div>
                    <div class="min-w-0 flex-1">{{ $heading }}</div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($minimizable)
                        <x-ui.buttons.form variant="none" size="icon" icon="remove"
                            x-on:click="{{ $onMinimize }}" aria-label="کوچک‌کردن" title="کوچک‌کردن"
                            class="text-[var(--md-sys-color-on-primary)] bg-white/10 hover:bg-white/14"/>
                    @endif
                    <x-ui.modals.close-button :close="$onClose" size="lg" tone="on-primary"/>
                </div>
            </div>
        </div>

        {{ $slot }}
    </div>
</div>
