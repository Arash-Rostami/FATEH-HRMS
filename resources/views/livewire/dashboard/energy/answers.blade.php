<div class="p-4 space-y-2.5">
    @foreach($qs as $idx => $question)
        @php
            $isChecked = $answers[$cat][$idx] ?? false;
            $isNone    = $idx === $lastIdx;
        @endphp
        <label wire:key="opt-{{ $cat }}-{{ $idx }}"
               @class([
                   'group/cb flex items-start gap-3 p-3.5 rounded-xl cursor-pointer select-none transition-colors duration-200',
                   'bg-[var(--md-sys-color-primary-container)]/35' => $isChecked && !$isNone,
                   'bg-[var(--md-sys-color-secondary-container)]/35' => $isChecked && $isNone,
                   'bg-[var(--md-sys-color-surface-container-highest)]/40 hover:bg-[var(--md-sys-color-surface-container-highest)]/70' => !$isChecked,
               ])>
            <span class="mt-0.5 shrink-0">
                <x-ui.forms.checkbox :name="'answers.'.$cat.'.'.$idx" :live="true"/>
            </span>
            <span @class([
                      'text-sm leading-relaxed',
                      'text-[var(--md-sys-color-on-primary-container)] font-medium' => $isChecked && !$isNone,
                      'text-[var(--md-sys-color-on-secondary-container)] font-bold' => $isChecked && $isNone,
                      'text-[var(--md-sys-color-on-surface)]' => !$isChecked && !$isNone,
                      'text-[var(--md-sys-color-on-surface-variant)] font-semibold' => !$isChecked && $isNone,
                  ])>
                {{ $question }}
            </span>
        </label>
    @endforeach
</div>
