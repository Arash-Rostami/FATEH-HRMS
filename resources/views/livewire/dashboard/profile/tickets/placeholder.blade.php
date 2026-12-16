<div class="space-y-5 animate-fade" dir="rtl" role="status" aria-label="در حال بارگذاری تیکت‌ها">
    <div class="flex w-fit max-w-full items-center gap-1 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] p-1 shadow-sm">
        <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
        <x-ui.loaders.skeleton.bar width="w-28" height="h-9" class="!rounded-xl"/>
    </div>
    <div class="md:hidden">
        <x-ui.loaders.skeleton.table-stripe :columns="4" :rows="5"/>
    </div>
    <div class="hidden md:block">
        <x-ui.loaders.skeleton.table-stripe :columns="7" :rows="5"/>
    </div>
</div>
