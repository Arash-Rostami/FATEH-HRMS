@props([
    'label',
    'name',
    'tags' => [],
    'max' => null,
    'maxLength' => null,
    'addAction' => 'addTag',
    'removeAction' => 'removeTag',
    'disabled' => false,
    'prefix' => 'tags',
    'placeholder' => 'افزودن برچسب جدید و فشردن Enter…',
    'addLabel' => 'افزودن برچسب',
    'removeLabel' => 'حذف برچسب',
    'empty' => null,
    'suggestions' => [],
])

@php
    $full = $max !== null && count($tags) >= $max;
    $options = collect($suggestions)->diff($tags)->unique()->take(50)->values();
@endphp

<div {{ $attributes->class('relative group md3-input-group') }}>
    <div class="md3-input flex flex-wrap items-center gap-2 min-h-14 cursor-text {{ $errors->has($name) ? 'md3-input-error' : '' }}">
        @if(count($tags) > 0)
            <div wire:key="{{ $prefix }}-chips" class="contents">
                @foreach($tags as $index => $tag)
                    <span wire:key="{{ $prefix }}-{{ $index }}-{{ $tag }}"
                          class="inline-flex items-center gap-1 min-h-8 py-1 ps-3 {{ $disabled ? 'pe-3' : 'pe-1' }} rounded-xl text-xs font-medium bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface)] transition-all">
                        <span>{{ $tag }}</span>
                        @unless($disabled)
                            <button type="button"
                                    wire:click="{{ $removeAction }}(@js($tag))"
                                    class="w-6 h-6 rounded-lg flex items-center justify-center transition-colors hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)]"
                                    aria-label="{{ $removeLabel }}">
                                <span class="material-symbols-rounded text-[16px]">close</span>
                            </button>
                        @endunless
                    </span>
                @endforeach
            </div>
        @endif

        @unless($disabled || $full)
            <div
                wire:key="{{ $prefix }}-adder"
                x-data="tagInput()"
                data-add="{{ $addAction }}"
                class="flex flex-1 items-center gap-1 min-w-24">
                <input type="text"
                       id="{{ $name }}"
                       x-model="value"
                       @keydown.enter.prevent="add()"
                       @if($maxLength) maxlength="{{ $maxLength }}" @endif
                       @if($options->isNotEmpty()) list="{{ $prefix }}-suggestions" @endif
                       placeholder="{{ $placeholder }}"
                       class="flex-1 min-w-0 min-h-8 bg-transparent p-0 text-base text-[var(--md-sys-color-on-surface)] placeholder-[var(--md-sys-color-outline)] outline-none border-none focus:ring-0"/>
                @if($options->isNotEmpty())
                    <datalist wire:key="{{ $prefix }}-suggestions" id="{{ $prefix }}-suggestions">
                        @foreach($options as $option)
                            <option value="{{ $option }}"></option>
                        @endforeach
                    </datalist>
                @endif
                <button type="button"
                        @click="add()"
                        x-bind:disabled="blank"
                        class="shrink-0 flex items-center justify-center w-8 h-8 rounded-lg bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] transition-all hover:opacity-90 active:scale-95 disabled:opacity-40 disabled:pointer-events-none"
                        aria-label="{{ $addLabel }}">
                    <span class="material-symbols-rounded text-lg">add</span>
                </button>
            </div>
        @endunless
    </div>
    <label for="{{ $name }}" class="md3-label right-4 group-focus-within:text-[var(--md-sys-color-primary)]">{{ $label }}</label>

    @error($name)
        <p wire:key="{{ $prefix }}-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
            <span class="material-symbols-rounded text-[14px]">error</span>
            {{ $message }}
        </p>
    @enderror

    @if(count($tags) === 0 && $empty)
        <div wire:key="{{ $prefix }}-empty" class="w-full py-4 text-center">
            <p class="text-xs text-[var(--md-sys-color-outline)] font-medium">{{ $empty }}</p>
        </div>
    @endif
</div>
