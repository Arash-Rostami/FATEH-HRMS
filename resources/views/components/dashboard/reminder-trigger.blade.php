@props(['for', 'tooltipPosition' => 'bottom', 'variant' => 'icon', 'keySuffix' => null])

@use('App\Livewire\Dashboard\Reminder\Presentation\ReminderPresenter')

@unless(tenantOff('reminder'))
    @php ['key' => $hostKey, 'token' => $token, 'due' => $due, 'look' => $look] = ReminderPresenter::triggerFor($for, $variant); @endphp
    <button type="button"
            wire:key="reminder-{{ strtolower($hostKey) }}{{ $keySuffix ? '-'.$keySuffix : '' }}-{{ $due ?? 'off' }}"
            aria-label="یادآوری‌ها"
            data-host="{{ $token }}"
            x-data="{ due: @js($due) }"
            x-on:reminder-due.window="due = $event.detail.hosts?.['{{ $hostKey }}'] ?? null"
            x-on:click="$dispatch('open-reminders-top', { host: $el.dataset.host })"
            @if($look)
                @if($due === null) data-tool-hide @endif
                x-bind:data-tool-hide="due === null ? '' : false"
                x-bind:class="{ '{{ $look['on'] }}': due !== null, '{{ $look['off'] }}': due === null }"
                class="{{ $look['base'] }} {{ $due === null ? $look['off'] : $look['on'] }}"
            @else
                class="group relative w-10 h-10 active:scale-95 transition-all duration-200 flex items-center justify-center"
            @endif>
        @if($look)
            <span class="material-symbols-rounded text-[14px] scale-75">alarm</span>
        @else
            <span class="material-symbols-rounded text-[22px] opacity-70 group-hover:opacity-100 transition-opacity">alarm</span>
        @endif
        <span x-show="due > 0" @style(['display: none' => ! ($due > 0)])
              class="absolute {{ $look['dot'] ?? 'top-2 right-2 w-2 h-2' }} rounded-full bg-[var(--md-sys-color-error)] animate-pulse"></span>
        @unless($look)
            <x-ui.modals.tooltip text="یادآوری‌ها" :position="$tooltipPosition"/>
        @endunless
    </button>
@endunless
