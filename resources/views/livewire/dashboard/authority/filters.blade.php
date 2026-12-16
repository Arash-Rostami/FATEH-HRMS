<x-ui.forms.filters
    placeholder="جست‌وجو در شرح وظایف…"
    searchModel="search"
    activeCondition="this.$wire.get('search') !== '' || this.$wire.get('activeDept') !== this.$wire.get('homeDept')"
    clearAction="this.$wire.set('search', ''); this.$wire.setDept(this.$wire.get('homeDept'))"
    filterTitle="واحدها"
    :open="true"
>
    <x-ui.buttons.tab-selector wire:key="authority-dept-tabs" class="!mb-0" :tabs="$presenter->departmentTabs($this->departments)"/>
</x-ui.forms.filters>
