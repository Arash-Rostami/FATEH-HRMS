@props(['name', 'label' => null, 'options' => [], 'mark' => false])

@php($error = $errors->first($name) ?: $errors->first($name . '.*'))

<div {{ $attributes->whereDoesntStartWith('wire:model')->class('w-full md3-input-group') }}>
    @if($label)
        <p wire:key="forms-{{ $name }}-label" class="px-1 mb-1.5 text-xs font-medium {{ $error ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface-variant)]' }}">{{ $label }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif</p>
    @endif

    @if(!$slot->hasActualContent())
        <div wire:key="forms-{{ $name }}-checks" class="md3-input flex flex-col items-stretch gap-1 py-2 {{ $error ? 'md3-input-error' : '' }}">
            @foreach($options as $value => $text)
                <label class="group/cb flex items-start gap-2 min-h-10 px-2 py-2.5 rounded-lg cursor-pointer text-sm text-[var(--md-sys-color-on-surface)] hover:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_6%,transparent)] has-[:checked]:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_10%,transparent)] transition-colors duration-200">
                    <x-ui.forms.checkbox :attributes="$attributes->whereStartsWith('wire:model')" :value="$value" :halo="false"/>
                    <span class="group-hover/cb:text-[var(--md-sys-color-primary)] transition-colors duration-200">{{ $text }}</span>
                </label>
            @endforeach
        </div>
    @else
        {{ $slot }}
    @endif

    @if($error)
        <p wire:key="forms-{{ $name }}-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
            <span class="material-symbols-rounded text-[14px]">error</span>
            {{ $error }}
        </p>
    @endif
</div>
