@props(['title', 'count' => null, 'searchPlaceholder', 'scrollId' => null, 'tools' => null, 'footer' => null])

<x-ui.forms.card class="!p-0 gap-0 overflow-hidden max-md:max-h-[calc(100vh-15rem)] md:h-[calc(130vh-6rem)] flex flex-col">

    <div class="p-3 flex flex-col gap-3 animate-enter stagger-1">

        <x-ui.title icon="format_list_bulleted" :title="$title" :count="$count"/>

        {{ $tools }}

        <div class="md:order-3">
            <x-ui.forms.search
                name="search"
                model="search"
                :placeholder="$searchPlaceholder"
                icon="manage_search"
                :clearable="true"
                class="max-w-md mx-auto"
            />
        </div>
    </div>

    <div class="flex-1 overflow-y-auto p-3 space-y-2" id="{{ $scrollId }}">

        {{ $slot }}

        <div wire:loading wire:target="search" class="p-4 flex justify-center">
            <x-ui.loaders.spin-badge text="در حال جستجو…"/>
        </div>

    </div>

    {{ $footer }}

</x-ui.forms.card>
