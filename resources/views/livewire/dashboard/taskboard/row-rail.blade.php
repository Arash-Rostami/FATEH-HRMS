@foreach($c['rail'] as $a)
    @switch($a['k'] ?? null)
        @case('assign')
            @if($a['show'])
                @include('livewire.dashboard.taskboard.assign-popover', ['btn' => $c['btn'], 'btnTone' => $c['btnTone'], 'assignAlign' => 'top-0 left-0 origin-top-left'])
            @endif
            @break

        @case('fav')
            @if($a['show'])
                <button type="button" wire:key="{{ $kp }}-fav-btn" x-show="!$store.focus.hideTools" x-cloak x-on:click="toggleFavorite({{ $taskId }})"
                        :class="isFavorite({{ $taskId }}) ? '!opacity-100' : '{{ $hov }}'"
                        class="{{ $c['btn'] }} {{ $c['btnTone']['pri'] }}" title="سنجاق" aria-label="سنجاق">
                    <span class="material-symbols-rounded !text-[14px] !scale-100" :class="isFavorite({{ $taskId }}) ? 'font-fill' : ''">push_pin</span>
                </button>
            @endif
            @break

        @case('copy')
            <x-ui.buttons.copy wire:key="{{ $kp }}-copy-btn" :text="route('tasks', ['open' => $taskId])" message="پیوند وظیفه کپی شد" x-show="!$store.focus.hideTools" x-cloak
                               class="{{ $hov }} !w-6 !h-6 !p-0 !rounded-lg [&_span]:!text-[14px] [&_span]:!scale-100 transition-all duration-200"/>
            @break

        @case('palette')
            @if(! ($m['isPending'] || ($task['is_archived'] ?? false)))
                @include('livewire.dashboard.taskboard.tag-palette', ['btn' => $c['btn'], 'btnTone' => $c['btnTone'], 'paletteAlign' => 'top-full mt-1 left-0'])
            @endif
            @break

        @case('reminder')
            @break

        @default
            <button wire:key="{{ $kp }}-{{ $a[0] }}-btn" type="button" {{ $a[1] }}="{{ $a[2] }}"
                    class="{{ ($a[6] ?? false) ? '' : $hov }} {{ $c['btn'] }} {{ $c['btnTone'][$a[5]] }}"
                    title="{{ $a[3] }}" aria-label="{{ $a[3] }}">
                <span class="material-symbols-rounded !text-[14px] !scale-100">{{ $a[4] }}</span>
            </button>
    @endswitch
@endforeach
