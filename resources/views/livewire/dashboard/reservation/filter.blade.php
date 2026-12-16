@foreach($this->facets as $facet)
    <div wire:key="resv-facet-{{ $facet['key'] }}" class="w-full {{ $loop->first ? '' : 'mt-4' }}">
        <label
            class="text-[11px] uppercase tracking-widest font-bold text-[var(--md-sys-color-primary)] flex items-center gap-2 mb-3">
            <span class="material-symbols-rounded text-[16px]">{{ $facet['icon'] }}</span>
            فیلتر {{ $facet['label'] }} (اختیاری)
        </label>
        <div class="flex gap-2 flex-wrap w-full">
            @foreach($facet['options'] as $opt)
                @php($active = ($facetFilters[$facet['key']] ?? null) === $opt['value'])
                <x-ui.buttons.form
                    variant="none"
                    wire:key="resv-facet-{{ $facet['key'] }}-{{ $opt['value'] }}"
                    wire:click="setFacet('{{ $facet['key'] }}', '{{ $opt['value'] }}')"
                    aria-pressed="{{ $active ? 'true' : 'false' }}"
                    :icon="$active ? 'check' : $facet['icon']"
                    class="h-10 px-4 gap-2 rounded-xl text-sm font-bold transition-colors whitespace-nowrap {{ $active ? 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]' : 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]' }}"
                >{{ $opt['label'] }}</x-ui.buttons.form>
            @endforeach
        </div>
    </div>
@endforeach
