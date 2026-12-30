@use('App\Livewire\Dashboard\Form\Presentation\FormPresenter')
@php($legend = FormPresenter::legend())

<div x-data="{ tab: 'fill' }">
    <x-ui.buttons.tab-selector wire:key="form-legend-tabs" class="!w-full !mb-5 [&>button]:flex-1 [&>button]:justify-center" :tabs="$legend['tabs']"/>

    @foreach($legend['sections'] as $id => $section)
        <div x-show="tab === '{{ $id }}'" x-cloak class="space-y-2">
            <p class="text-[12px] text-[var(--md-sys-color-on-surface-variant)] px-1 mb-1">{{ $section['intro'] }}</p>
            @foreach($section['rows'] as $row)
                <div class="flex items-start gap-3 rounded-xl bg-[var(--md-sys-color-surface-container-highest)] px-4 py-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $row['chip'] }}">
                        <span class="material-symbols-rounded text-[16px]">{{ $row['icon'] }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[12px] font-bold text-[var(--md-sys-color-on-surface)] mb-0.5">{{ $row['label'] }}</p>
                        <p class="text-[12px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $row['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach

    <div x-show="tab === 'notes'" x-cloak class="space-y-2">
        @foreach($legend['notes'] as $note)
            <div class="flex items-start gap-2 px-1">
                <span class="material-symbols-rounded text-[15px] mt-0.5 text-[var(--md-sys-color-on-surface-variant)] opacity-70">info</span>
                <p class="text-[11.5px] leading-6 text-[var(--md-sys-color-on-surface-variant)]">{{ $note }}</p>
            </div>
        @endforeach
    </div>
</div>
