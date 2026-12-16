<x-ui.forms.filters
    searchModel="search"
    activeCondition="this.$wire.get('activeFilter') !== 'active'"
    clearAction="this.$wire.setFilter('active'); this.$wire.set('search', '');"
    filterTitle="وضعیت"
    placeholder="جستجو در عنوان، مهارت‌ها..."
    :open="true"
>
    <div wire:key="ads-status-radio" class="w-full sm:w-72">
        <x-ui.forms.radio label="وضعیت" name="activeFilter" wire:model.live="activeFilter"
                          :options="[
                              'active' => 'فعال ' . convertToPersian($this->stats['active']),
                              'archived' => 'بایگانی شده ' . convertToPersian($this->stats['archived']),
                          ]"/>
    </div>
</x-ui.forms.filters>
