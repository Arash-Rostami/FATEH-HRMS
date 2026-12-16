@php($statusChart = session('status_view_mode') === 'chart' && !tenantOff('status:chart'))
<div class="animate-fade w-full max-w-[88rem] mx-auto flex flex-col gap-4" dir="rtl" role="status" aria-label="در حال بارگذاری وضعیت همکاران">
    <x-ui.title icon="badge" title="وضعیت همکاران">
        <x-slot:actions>
            <div class="hidden md:flex items-center gap-2">
                <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </div>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
        </x-slot:actions>
    </x-ui.title>

    <div class="md:hidden flex flex-col gap-4">
        @for($i = 0; $i < 4; $i++)
            <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                <x-ui.loaders.skeleton.avatar-row :lines="2" class="py-4"/>
            </div>
        @endfor
    </div>

    <div @class(['hidden md:grid md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 2xl:grid-cols-8 gap-4', 'md:!hidden' => $statusChart])>
        @for($i = 0; $i < 8; $i++)
            <x-ui.loaders.skeleton.bar width="w-full" height="h-auto" class="aspect-square !rounded-2xl"/>
        @endfor
    </div>

    @if($statusChart)
        <div class="hidden md:flex flex-col gap-3 max-w-md mx-auto w-full">
            @for($i = 0; $i < 5; $i++)
                <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm">
                    <x-ui.loaders.skeleton.avatar-row :lines="1" class="py-3"/>
                </div>
            @endfor
        </div>
    @endif
</div>
