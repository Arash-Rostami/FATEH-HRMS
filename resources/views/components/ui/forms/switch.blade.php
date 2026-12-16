@props(['name' => null, 'live' => false, 'disabled' => false, 'status' => true])

<div class="relative inline-flex items-center">
    <input type="checkbox"
           @if($live) wire:model.live="{{ $name }}" @elseif($name) wire:model="{{ $name }}" @endif
           @if($disabled) disabled @endif
           {{ $attributes->merge(['class' => 'sr-only peer']) }}>

    <x-ui.forms.track/>

    @if($status)
        <span class="order-first me-2 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)] peer-checked:hidden">خاموش</span>
        <span class="order-first me-2 hidden text-xs font-bold text-[var(--md-sys-color-on-surface-variant)] peer-checked:inline">روشن</span>
    @endif
</div>