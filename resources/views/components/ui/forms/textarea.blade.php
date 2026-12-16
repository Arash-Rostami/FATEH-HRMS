@props(['label', 'name', 'disabled' => false, 'icon' => null, 'rows' => 3, 'maximizable' => false, 'mark' => false, 'hint' => null])

<div
    class="relative group w-full md3-input-group"
    @if($maximizable)
        wire:ignore.self
        x-data="{ value: @entangle($attributes->wire('model')->value() ?? '').live, fullscreen: false }"
    @endif
>
    @if($icon)
        <div class="absolute top-4 right-0 pr-3 flex items-start pointer-events-none text-[var(--md-sys-color-on-surface-variant)] group-focus-within:text-[var(--md-sys-color-primary)] transition-colors">
            <span class="material-symbols-rounded text-[20px]">{{ $icon }}</span>
        </div>
    @endif

    <div class="{{ isset($actions) ? 'relative' : 'contents' }}">
        <textarea
            name="{{ $name }}"
            id="{{ $name }}"
            rows="{{ $rows }}"
            {{ $disabled ? 'disabled' : '' }}
            {!! $attributes->merge([
                'class' => 'md3-input peer ' . ($icon ? 'pr-10' : '') . ($maximizable ? ' pl-10' : '') . (isset($actions) ? ' pb-10 resize-none' : '') . ($errors->has($name) ? ' md3-input-error' : '')
            ]) !!}
            placeholder=" "
        >{{ $slot }}</textarea>
        <label for="{{ $name }}"
               class="md3-label {{ $icon ? 'peer-placeholder-shown:right-10 peer-focus:right-4' : 'right-4' }}">
            {{ $label }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif
        </label>

        {{ $actions ?? '' }}
    </div>

    @if($maximizable)
        <x-ui.forms.maximize-trigger class="top-3 left-0"/>
        <x-ui.forms.maximize-overlay :icon="$icon ?? 'edit'" :title="$label" :disabled="$disabled"/>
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
