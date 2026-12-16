@if(count($this->facets) > 0)
    <div wire:key="resv-facets-panel-{{ $panelKey }}" class="contents">
        <x-ui.forms.filters
            placeholder="جستجو با نام مورد رزرو…"
            searchModel="resourceSearch"
            filterTitle="پیدا کردن مورد رزرو"
            activeCondition="Object.keys(this.$wire.get('facetFilters') || {}).length > 0"
            clearAction="this.$wire.call('resetFilters', true)"
        >
            @include('livewire.dashboard.reservation.filter')
        </x-ui.forms.filters>
    </div>
@endif
