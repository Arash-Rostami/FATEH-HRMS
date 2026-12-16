@props([
    'name' => 'search',
    'model' => 'search',
    'placeholder' => 'جستجو...',
    'debounce' => 500,
    'icon' => 'search',
    'clearable' => true,
    'disabled' => false,
    'maximizable' => true,
])

<div class="relative group w-full"
     wire:ignore.self
     x-data="{ value: @entangle($model).live, fullscreen: false }">

    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[var(--md-sys-color-on-surface-variant)] group-focus-within:text-[var(--md-sys-color-primary)] transition-colors z-10">
        <span class="material-symbols-rounded text-[20px]">{{ $icon }}</span>
    </div>

    @if($maximizable)
        <x-ui.forms.maximize-trigger class="inset-y-0 left-10"/>
    @endif

    <input
        type="text"
        name="{{ $name }}"
        id="{{ $name }}"
        wire:model.live.debounce.{{ $debounce }}ms="{{ $model }}"
        {{ $disabled ? 'disabled' : '' }}
        {{ $attributes->merge([
            'class' => 'md3-input md3-noring peer pr-10 pl-20 h-10 leading-[40px] py-0 shadow-sm text-base outline-none transition-all
                       text-[var(--md-sys-color-on-surface)]
                       placeholder-transparent focus:placeholder-transparent'
        ]) }}
        placeholder="{{ $placeholder }}"
        autocomplete="off"
        spellcheck="false"
    />

    @if($clearable)
        <button
            title="حذف"
            type="button"
            wire:click="$set('{{ $model }}', '')"
            wire:loading.attr="disabled"
            class="absolute top-1/2 -translate-y-1/2 left-1 z-10 flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors duration-200"
            x-show="value && value.length > 0"
            x-transition:opacity
            style="display: none;"
        >
            <span class="material-symbols-rounded text-[18px]">close</span>
        </button>
    @endif

    <label for="{{ $name }}"
           class="md3-label absolute top-1/2 -translate-y-1/2 pointer-events-none peer-placeholder-shown:right-10 peer-focus:right-4 right-4 transition-all duration-200">
        {{ $placeholder }}
    </label>

    @error($name)
    <p wire:key="forms-{{ $name }}-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
        <span class="material-symbols-rounded text-[14px]">error</span>
        {{ $message }}
    </p>
    @enderror

    @if($maximizable)
        <x-ui.forms.maximize-overlay :icon="$icon" :title="$placeholder" :disabled="$disabled" :debounce="$debounce" single/>
    @endif
</div>
