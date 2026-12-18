<div class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto" dir="rtl" role="status" aria-label="در حال بارگذاری فرصت‌های شغلی">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        <x-ui.title icon="work" title="فرصت‌های شغلی" short="فرصت‌ها">
            <x-slot:actions>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4 pb-12">
            @for($i = 0; $i < 6; $i++)
                <x-ui.loaders.skeleton.card :lines="2" image="h-40" @class(['min-h-[380px] w-full', 'max-md:hidden' => $i > 1])/>
            @endfor
        </div>
    </div>
</div>
