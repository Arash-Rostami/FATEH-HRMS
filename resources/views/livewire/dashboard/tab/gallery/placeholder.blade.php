<x-ui.scroll-panel gap="gap-0" dir="rtl" role="status" aria-label="در حال بارگذاری گالری">
    @foreach($preload as $url)
        <link rel="preload" as="image" href="{{ $url }}" fetchpriority="high">
    @endforeach

    <x-ui.title icon="photo_library" title="گالری">
        <x-slot:actions>
            <div class="hidden md:flex items-center gap-2">
                <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </div>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
        </x-slot:actions>
    </x-ui.title>

    @if((session('gallery_view_mode', 'filmstrip') === 'wall' || tenantOff('gallery:filmstrip')) && !tenantOff('gallery:wall'))
        <div class="md:hidden flex flex-col gap-3 pb-6">
            @for($i = 0; $i < 4; $i++)
                <x-ui.loaders.skeleton.card :lines="1" image="h-40" class="w-full"/>
            @endfor
        </div>
        <div class="flex-1 min-h-0 pb-6 hidden md:block columns-3 lg:columns-5 gap-4">
            @for($i = 0; $i < 6; $i++)
                <x-ui.loaders.skeleton.card :lines="1" image="h-40" class="mb-4 break-inside-avoid"/>
            @endfor
        </div>
    @else
        <div class="flex-1 min-h-0 hidden md:flex items-stretch gap-6 px-4 md:px-12">
            @for($i = 0; $i < 3; $i++)
                <x-ui.loaders.skeleton.card :lines="1" image="h-64" class="shrink-0 w-[400px] md:h-[70vh]"/>
            @endfor
        </div>
        <div class="md:hidden flex flex-col gap-3">
            @for($i = 0; $i < 4; $i++)
                <x-ui.loaders.skeleton.card :lines="1" image="h-44" class="w-full"/>
            @endfor
        </div>
    @endif
</x-ui.scroll-panel>
