@props([
    'state',
    'icon',
    'title' => '',
    'action' => null,
    'iconClass' => '',
])

<button
    type="button"
    @click="{{ $action ?? $state . ' = !' . $state }}"
    title="{{ $title }}"
    {{ $attributes->merge(['class' => 'hidden md:flex items-center justify-center w-8 h-8 rounded-lg transition-all duration-200']) }}
    :class="{{ $state }} ? 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]' : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]'">
    <span class="material-symbols-rounded text-[18px] {{ $iconClass }}">{{ $icon }}</span>
</button>