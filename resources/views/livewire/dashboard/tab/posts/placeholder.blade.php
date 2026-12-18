<div class="w-full max-w-[88rem] mx-auto relative flex flex-col gap-6 lg:h-full lg:max-h-[calc(100svh-6rem)] lg:overflow-hidden" dir="rtl" role="status" aria-label="در حال بارگذاری اعلانات">
    <x-ui.title icon="campaign" title="اعلانات">
        <x-slot:actions>
            @unless(tenantOff('feed'))
                <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
            @endunless
            <div class="hidden md:flex items-center gap-2">
                <x-ui.loaders.skeleton.bar width="w-[4.25rem]" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </div>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
        </x-slot:actions>
    </x-ui.title>

    @if((session('posts_view_mode', 'card') === 'list' || tenantOff('announce:card')) && !tenantOff('announce:list'))
        <div class="w-full">
            <x-ui.title icon="feed" title="تازه‌ترین‌ها"/>
            <div class="space-y-3">
                @for($i = 0; $i < 6; $i++)
                    <div @class(['rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm', 'max-md:hidden' => $i > 3])>
                        <x-ui.loaders.skeleton.avatar-row :lines="2" class="py-3"/>
                    </div>
                @endfor
            </div>
        </div>
    @else
        <div class="w-full relative flex flex-col lg:flex-row gap-6 lg:flex-1 lg:overflow-hidden">
            <div class="w-full lg:w-1/3 xl:w-2/5 flex-shrink-0 flex flex-col">
                <x-ui.title icon="keep" title="سنجاق‌شده"/>
                <x-ui.loaders.skeleton.card :lines="2" image="h-52"/>
            </div>
            <div class="flex-1 min-w-0">
                <x-ui.title icon="feed" title="تازه‌ترین‌ها"/>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-2 2xl:grid-cols-3 gap-4 md:gap-5">
                    @for($i = 0; $i < 6; $i++)
                        <x-ui.loaders.skeleton.card :lines="2" image="h-52" @class(['max-md:hidden' => $i > 1])/>
                    @endfor
                </div>
            </div>
        </div>
    @endif
</div>
