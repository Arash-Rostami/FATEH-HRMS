<div data-greeting="{{ shortGreeting(auth()->user()?->casual_name ?? '') }}" x-data="home($el.dataset.greeting)"
     class="home-page animate-fade flex flex-col w-full max-w-[88rem] mx-auto !pt-0 pb-10" dir="rtl" role="status" aria-label="در حال بارگذاری خانه">
    <x-ui.title icon="home" title="خانه">
        <x-slot:actions>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
        </x-slot:actions>
    </x-ui.title>

    <div class="relative mb-8 min-h-[200px] md:min-h-[240px] overflow-hidden rounded-2xl bg-[var(--md-sys-color-primary-container)] border border-[var(--md-sys-color-outline-variant)]/10 shadow-sm shadow-[0_4px_30px_color-mix(in_srgb,var(--md-sys-color-primary)_16%,transparent)] p-5 flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3">
            <x-ui.loaders.skeleton.bar width="w-40" height="h-5"/>
            <x-ui.loaders.skeleton.bar width="w-28" height="h-6" class="max-md:hidden"/>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 flex-1">
            @for($i = 0; $i < 4; $i++)
                <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="md:h-24 {{ $i > 1 ? 'max-md:hidden' : '' }}"/>
            @endfor
        </div>
    </div>

    <div class="mb-8 rounded-2xl overflow-hidden ai-halo bg-[var(--md-sys-color-surface)] shadow-[0_2px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_8%,transparent)] p-4 sm:p-5">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 class="text-sm sm:text-base font-bold text-[var(--md-sys-color-on-surface)]">دسترسی سریع</h2>
            <x-ui.loaders.skeleton.bar width="w-20" height="h-8" class="max-sm:hidden"/>
        </div>
        <div class="flex flex-wrap gap-2.5">
            @for($i = 0; $i < 6; $i++)
                <x-ui.loaders.skeleton.bar width="w-28" height="h-12" class="!rounded-2xl {{ $i > 2 ? 'max-sm:hidden' : '' }}"/>
            @endfor
        </div>
    </div>

    <x-ui.title icon="architecture" title="دسترسی‌ها">
        <x-slot:actions>
            <x-ui.loaders.skeleton.bar width="w-48" height="h-7" class="hidden sm:block"/>
        </x-slot:actions>
    </x-ui.title>
    <div class="mb-8 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm overflow-hidden grid lg:grid-cols-[280px_1fr]">
        <div class="p-6 md:p-8 flex flex-col gap-4">
            <x-ui.loaders.skeleton.bar width="w-32" height="h-4"/>
            <x-ui.loaders.skeleton.bar width="w-full" height="h-32" class="!rounded-xl"/>
        </div>
        <div class="hidden lg:flex flex-col gap-3 p-6 md:p-8">
            @for($i = 0; $i < 4; $i++)
                <x-ui.loaders.skeleton.bar width="w-full" height="h-10"/>
            @endfor
        </div>
    </div>

    <div class="flex items-center gap-3 mb-4">
        <div class="w-8 h-8 rounded-lg bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] flex items-center justify-center">
            <span class="material-symbols-rounded text-base font-fill">layers</span>
        </div>
        <h2 class="text-base font-bold text-[var(--md-sys-color-on-surface)]">ماژول‌های سیستم</h2>
        <div class="flex-1 h-px bg-[var(--md-sys-color-outline-variant)]/50"></div>
        <x-ui.loaders.skeleton.bar width="w-16" height="h-6"/>
    </div>
    <div class="flex flex-col gap-2">
        @for($i = 0; $i < 5; $i++)
            <div @class(['rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm', 'max-md:hidden' => $i > 3])>
                <x-ui.loaders.skeleton.avatar-row :lines="1" class="py-4 md:py-5"/>
            </div>
        @endfor
    </div>
</div>
