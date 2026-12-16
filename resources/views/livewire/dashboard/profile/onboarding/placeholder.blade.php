<div class="space-y-6 animate-fade" dir="rtl" role="status" aria-label="در حال بارگذاری آنبوردینگ">
    <div class="overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
        <div class="flex items-center gap-3 px-4 py-4 md:px-6">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl shrink-0"/>
            <x-ui.loaders.skeleton.bar width="w-36" height="h-4"/>
        </div>
        <div class="flex flex-col gap-2 px-4 pb-6 md:px-6">
            <x-ui.loaders.skeleton.bar width="w-full" height="h-3"/>
            <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3"/>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
        <div class="flex items-center gap-3 px-4 py-4 md:px-6">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl shrink-0"/>
            <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
        </div>
        <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3 md:p-6">
            @for($i = 0; $i < 3; $i++)
                <x-ui.loaders.skeleton.bar width="w-full" height="h-auto" class="aspect-video !rounded-xl {{ $i > 0 ? 'max-sm:hidden' : '' }}"/>
            @endfor
        </div>
    </div>
</div>
