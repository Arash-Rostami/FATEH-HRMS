@php($launch = (session('links_view_mode') === 'launch' || tenantOff('links:rail')) && !tenantOff('links:launch'))
<div class="w-full max-w-[88rem] shell-wide mx-auto relative space-y-6" dir="rtl" role="status" aria-label="در حال بارگذاری لینک‌ها">
    <x-ui.title icon="open_in_new" title="لینک‌های سازمان" short="لینک‌ها">
        <x-slot:actions>
            <div class="hidden md:flex items-center gap-2">
                <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </div>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
        </x-slot:actions>
    </x-ui.title>

    @if($launch)
        @for($section = 0; $section < 2; $section++)
            <div class="flex flex-col gap-3">
                <x-ui.loaders.skeleton.bar width="w-28" height="h-5"/>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 xl:grid-cols-10 gap-3 md:gap-4">
                    @for($i = 0; $i < 8; $i++)
                        <x-ui.loaders.skeleton.card :lines="1" image="h-10" @class(['!p-3', 'max-sm:hidden' => $i > 3, 'max-md:hidden' => $i > 5])/>
                    @endfor
                </div>
            </div>
        @endfor
    @else
        <div class="md:hidden flex gap-2">
            <x-ui.loaders.skeleton.bar width="flex-1" height="h-10" class="!rounded-xl"/>
            <x-ui.loaders.skeleton.bar width="flex-1" height="h-10" class="!rounded-xl"/>
        </div>
        @for($section = 0; $section < 2; $section++)
            <div @class(['flex flex-col gap-3', 'max-md:hidden' => $section > 0])>
                <div class="flex items-center gap-3">
                    <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-5"/>
                </div>
                <div class="grid grid-cols-1 gap-3 md:flex md:gap-5 md:overflow-hidden">
                    @for($i = 0; $i < 6; $i++)
                        <x-ui.loaders.skeleton.bar width="w-full" height="h-auto" class="aspect-[16/7] md:aspect-[4/3] md:w-40 md:shrink-0 !rounded-2xl {{ $i > 1 ? 'max-md:hidden' : '' }}"/>
                    @endfor
                </div>
            </div>
        @endfor
    @endif
</div>
