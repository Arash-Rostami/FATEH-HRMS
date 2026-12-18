@php($calView = session('calendar_view_mode', 'month'))
<div dir="rtl" class="relative w-full max-w-[88rem] shell-wide mx-auto flex flex-col gap-4 h-auto" role="status" aria-label="در حال بارگذاری تقویم">
    <x-ui.title icon="calendar_month" title="تقویم کاری" short="تقویم">
        <x-slot:actions>
            <div class="hidden md:flex items-center gap-2">
                <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </div>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
        </x-slot:actions>
    </x-ui.title>

    @if($calView === 'week' && !tenantOff('calendar:week'))
        <div class="w-full rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm overflow-hidden p-4 md:p-6">
            <div class="hidden md:grid gap-2 min-h-[24rem]" style="grid-template-columns: 3rem repeat(7, minmax(0, 1fr))">
                <x-ui.loaders.skeleton.bar width="w-full" height="h-full" class="!rounded-xl"/>
                @for($i = 0; $i < 7; $i++)
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-full" class="!rounded-xl"/>
                @endfor
            </div>
            <div class="md:hidden flex flex-col gap-2">
                @for($i = 0; $i < 4; $i++)
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="!rounded-2xl"/>
                @endfor
            </div>
        </div>
    @elseif($calView === 'day' && !tenantOff('calendar:day'))
        <div class="w-full rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm overflow-hidden p-4 md:p-6">
            <div class="hidden md:flex flex-col gap-2 min-h-[24rem]">
                @for($i = 0; $i < 8; $i++)
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10"/>
                @endfor
            </div>
            <div class="md:hidden flex flex-col gap-2">
                @for($i = 0; $i < 4; $i++)
                    <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                @endfor
            </div>
        </div>
    @else
        <div class="w-full flex flex-col min-h-0 bg-[var(--md-sys-color-surface)] shadow-sm rounded-2xl overflow-hidden">
            <div class="w-full grid grid-cols-1 md:grid-cols-[30%_1fr] items-stretch min-h-0">
                <div class="flex flex-col gap-4 p-3 md:p-6 max-md:order-1">
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-12" class="!rounded-xl md:!rounded-2xl"/>
                    <div class="hidden md:flex flex-col gap-2">
                        @for($i = 0; $i < 4; $i++)
                            <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                        @endfor
                    </div>
                </div>
                <div class="p-4 md:p-6 max-md:order-2">
                    <div class="hidden md:block">
                        <div class="grid grid-cols-7 gap-2 mb-2">
                            @for($i = 0; $i < 7; $i++)
                                <x-ui.loaders.skeleton.bar width="w-full" height="h-4"/>
                            @endfor
                        </div>
                        <div class="grid grid-cols-7 gap-2">
                            @for($i = 0; $i < 35; $i++)
                                <x-ui.loaders.skeleton.bar width="w-full" height="h-auto" class="aspect-[1/0.85] !rounded-2xl"/>
                            @endfor
                        </div>
                    </div>
                    <div class="md:hidden flex flex-col gap-2">
                        @for($i = 0; $i < 4; $i++)
                            <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="!rounded-2xl"/>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
