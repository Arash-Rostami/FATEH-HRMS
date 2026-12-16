<div class="space-y-5 animate-fade" dir="rtl" role="status" aria-label="در حال بارگذاری تنظیمات">
    <div class="flex w-fit max-w-full items-center gap-1 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] p-1 shadow-sm">
        @for($i = 0; $i < 6; $i++)
            <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl {{ $i > 1 ? 'max-sm:hidden' : '' }}"/>
        @endfor
    </div>
    <x-ui.loaders.skeleton.card :lines="2"/>
    <x-ui.loaders.skeleton.card :lines="2"/>
    <x-ui.loaders.skeleton.card :lines="2" class="max-md:hidden"/>
</div>
