@props(['name', 'fill' => false, 'title' => 'بارگذاری انجام نشد'])

<div x-show="$store.chrome[@js($name)].loading && !$store.chrome[@js($name)].html" x-cloak class="{{ $fill ? 'flex-1' : 'py-16' }} grid place-items-center">
    <x-ui.loaders.spin-badge text="در حال بارگذاری..."/>
</div>

<div x-show="$store.chrome[@js($name)].failed && !$store.chrome[@js($name)].html" x-cloak class="{{ $fill ? 'flex-1 grid place-items-center' : '' }}">
    <x-ui.empty icon="cloud_off" :title="$title" description="دوباره تلاش کنید">
        <x-ui.buttons.form variant="tonal" icon="refresh" x-on:click="$store.chrome.load('{{ $name }}')">تلاش دوباره</x-ui.buttons.form>
    </x-ui.empty>
</div>

<div x-show="$store.chrome[@js($name)].html" x-html="$store.chrome[@js($name)].html" class="{{ $fill ? 'flex-1 min-h-0 flex flex-col' : '' }}"></div>
