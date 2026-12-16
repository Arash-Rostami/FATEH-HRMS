<div class="space-y-5 animate-fade" dir="rtl" role="status" aria-label="در حال بارگذاری اتصال دستیار">
    <div class="rounded-2xl bg-[var(--md-sys-color-error-container)]/40 p-5">
        <div class="flex gap-4 items-center">
            <x-ui.loaders.skeleton.bar width="w-10" height="h-10"/>
            <div class="flex-1 flex flex-col gap-2">
                <x-ui.loaders.skeleton.bar width="w-48" height="h-4"/>
                <x-ui.loaders.skeleton.bar width="w-3/5" height="h-3"/>
            </div>
        </div>
    </div>

    <x-ui.loaders.skeleton.bar width="w-full" height="h-12" class="!rounded-xl"/>

    <div class="rounded-2xl bg-[var(--md-sys-color-surface)] p-4 shadow-sm">
        <x-ui.loaders.skeleton.bar width="w-28" height="h-4" class="mb-3"/>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            @for($i = 0; $i < 3; $i++)
                <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="!rounded-xl {{ $i > 0 ? 'max-md:hidden' : '' }}"/>
            @endfor
        </div>
    </div>

    <div class="flex w-fit max-w-full items-center gap-1 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] p-1 shadow-sm">
        <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
        <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
    </div>
</div>
