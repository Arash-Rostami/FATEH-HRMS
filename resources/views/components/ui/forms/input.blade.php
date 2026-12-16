@props(['label', 'name', 'type' => 'text', 'disabled' => false, 'icon' => null, 'maximizable' => false, 'columnHint' => null, 'mark' => false, 'hint' => null])

<div
    class="relative group w-full md3-input-group"
    @if($maximizable)
        wire:ignore.self
        x-data="{ value: @entangle($attributes->wire('model')->value() ?? '').live, fullscreen: false }"
    @endif
>
    @if($icon)
        <div
            class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[var(--md-sys-color-on-surface-variant)] group-focus-within:text-[var(--md-sys-color-primary)] transition-colors">
            <span class="material-symbols-rounded text-[20px]">{{ $icon }}</span>
        </div>
    @endif

    <div class="{{ isset($actions) ? 'relative' : 'contents' }}">
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            {{ $disabled ? 'disabled' : '' }}
            {!! $attributes->merge(['class' => 'md3-input peer ' . ($icon ? 'pr-10' : '') . ($maximizable || isset($actions) ? ' pl-10' : '') . ($errors->has($name) ? ' md3-input-error' : '')]) !!}
            placeholder=" "
        />
        <label for="{{ $name }}"
               @if($columnHint) title="فیلد پایگاه داده: {{ $columnHint }}" @endif
               class="md3-label {{ $icon ? 'peer-placeholder-shown:right-10 peer-focus:right-4' : 'right-4' }}">
            {{ $label }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif
        </label>

        {{ $actions ?? '' }}
    </div>

    @if($maximizable)
        <x-ui.forms.maximize-trigger/>
        <x-ui.forms.maximize-overlay :icon="$icon ?? 'edit'" :title="$label" :disabled="$disabled" single/>
    @endif

    @if($hint && ! $errors->has($name))
        <p wire:key="forms-{{ $name }}-hint" class="mt-1.5 px-1 text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">{{ $hint }}</p>
    @endif

    @error($name)
    <p wire:key="forms-{{ $name }}-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
        <span class="material-symbols-rounded text-[14px]">error</span>
        {{ $message }}
    </p>
    @enderror
</div>
