@props(['label', 'name', 'options' => [], 'disabled' => false, 'columnHint' => null, 'mark' => false])

<div class="relative group w-full md3-input-group">
    @if(count($options) <= 4)
        <p @if($columnHint) title="فیلد پایگاه داده: {{ $columnHint }}" @endif
           class="px-1 mb-1.5 text-xs font-medium {{ $errors->has($name) ? 'text-[var(--md-sys-color-error)]' : 'text-[var(--md-sys-color-on-surface-variant)]' }}">{{ $label }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif</p>

        <div {{ $disabled ? 'aria-disabled="true"' : '' }}
             class="md3-radio flex gap-1 p-1 rounded-xl bg-[color-mix(in_srgb,var(--md-sys-color-primary)_10%,var(--md-sys-color-surface))] dark:bg-[color-mix(in_srgb,var(--md-sys-color-primary)_16%,var(--md-sys-color-surface))] {{ $errors->has($name) ? 'ring-2 ring-[var(--md-sys-color-error)]' : '' }}">
            @foreach($options as $value => $optionText)
                <label class="flex flex-1 items-center justify-center min-h-10 px-2 rounded-lg text-sm font-bold text-center cursor-pointer select-none text-[var(--md-sys-color-on-surface-variant)] transition-colors duration-200 hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] has-[:checked]:bg-[var(--md-sys-color-primary)] has-[:checked]:text-[var(--md-sys-color-on-primary)] has-[:checked]:hover:bg-[var(--md-sys-color-primary)] has-[:checked]:hover:text-[var(--md-sys-color-on-primary)] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-[var(--md-sys-color-primary)] has-[:disabled]:opacity-55 has-[:disabled]:cursor-not-allowed">
                    <input type="radio" name="{{ $name }}" value="{{ $value }}" {{ $disabled ? 'disabled' : '' }}
                           {!! $attributes->merge(['class' => 'md3-radio-dot sr-only peer']) !!}>
                    <span>{{ $optionText }}</span>
                </label>
            @endforeach
        </div>
    @else
        <div {{ $disabled ? 'aria-disabled="true"' : '' }}
             class="md3-radio md3-input flex flex-wrap items-center gap-x-5 gap-y-2 pt-6 pb-2.5 {{ $errors->has($name) ? 'md3-input-error' : '' }}">
            @foreach($options as $value => $optionText)
                <label class="group/rd flex items-center gap-2 cursor-pointer text-sm text-[var(--md-sys-color-on-surface)]">
                    <span class="relative isolate inline-flex items-center justify-center w-5 h-5 shrink-0">
                        <input type="radio" name="{{ $name }}" value="{{ $value }}" {{ $disabled ? 'disabled' : '' }}
                               {!! $attributes->merge(['class' => 'md3-radio-dot peer m-0 appearance-none w-5 h-5 rounded-md border-2 border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_80%,transparent)] bg-[color-mix(in_srgb,var(--md-sys-color-surface-container-highest)_40%,transparent)] checked:border-[var(--md-sys-color-primary)] checked:bg-[var(--md-sys-color-primary)] hover:border-[color-mix(in_srgb,var(--md-sys-color-primary)_70%,transparent)] focus:outline-none focus-visible:ring-4 focus-visible:ring-[color-mix(in_srgb,var(--md-sys-color-primary)_20%,transparent)] transition-all duration-300 ease-out cursor-pointer disabled:cursor-not-allowed disabled:opacity-50']) !!}>
                        <span class="material-symbols-rounded absolute text-[var(--md-sys-color-on-primary)] text-[15px] font-black scale-0 opacity-0 peer-checked:scale-100 peer-checked:opacity-100 pointer-events-none transition-all duration-300 ease-out">check</span>
                        <span class="absolute -inset-2.5 -z-10 rounded-xl pointer-events-none transition-colors duration-200 group-hover/rd:bg-[var(--md-sys-color-primary-container)] peer-disabled:hidden"></span>
                    </span>
                    <span>{{ $optionText }}</span>
                </label>
            @endforeach
        </div>

        <label @if($columnHint) title="فیلد پایگاه داده: {{ $columnHint }}" @endif
               class="md3-label right-4 pointer-events-none">{{ $label }}@if($mark)<span class="text-[var(--md-sys-color-error)]"> *</span>@endif</label>
    @endif

    @error($name)
    <p wire:key="forms-{{ $name }}-error" class="flex items-center gap-1 mt-1 text-[12px] font-medium text-[var(--md-sys-color-error)] animate-toast-in">
        <span class="material-symbols-rounded text-[14px]">error</span>
        {{ $message }}
    </p>
    @enderror
</div>