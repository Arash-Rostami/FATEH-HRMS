@php($savedView = session('reservation_view_mode', 'classic'))
@php($avantgarde = $savedView === 'avantgarde' && ! tenantOff('reservation:avantgarde'))
<div class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade" dir="rtl" role="status" aria-label="در حال بارگذاری سامانه رزرواسیون">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="event_available" title="رزرواسیون">
            <x-slot:actions>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-8" class="!rounded-xl"/>
                    @unless(tenantOff('reservation:classic') || tenantOff('reservation:avantgarde'))
                        <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl"/>
                    @endunless
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="mb-6">
            <x-ui.loaders.skeleton.bar width="w-full" height="h-3" class="max-w-3xl"/>
            <x-ui.loaders.skeleton.bar width="w-4/5" height="h-3" class="mt-1 md:hidden"/>
        </div>

        @if($avantgarde)
            <div class="w-fit max-w-full mx-auto md:mx-0 mb-6 flex items-center gap-1 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] p-1 shadow-sm">
                <x-ui.loaders.skeleton.bar width="w-20" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-9" class="!rounded-xl"/>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pb-12 w-full items-start">
                <div class="flex flex-col gap-5 min-w-0">
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-14" class="!rounded-xl"/>
                    <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm p-4 md:p-5">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <x-ui.loaders.skeleton.bar width="w-28" height="h-5"/>
                            <div class="flex items-center gap-1.5">
                                <x-ui.loaders.skeleton.bar width="w-16" height="h-8"/>
                                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                            </div>
                        </div>
                        <div class="grid grid-cols-7 gap-1.5 mb-2">
                            @for($i = 0; $i < 7; $i++)
                                <x-ui.loaders.skeleton.bar width="w-full" height="h-3"/>
                            @endfor
                        </div>
                        <div class="grid grid-cols-7 gap-1.5">
                            @for($i = 0; $i < 35; $i++)
                                <x-ui.loaders.skeleton.bar width="w-full" height="h-auto" class="aspect-[1/0.85] !rounded-xl"/>
                            @endfor
                        </div>
                    </div>
                </div>
                <div class="min-w-0">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        <x-ui.loaders.skeleton.card :lines="2" image="h-56 lg:h-80" class="col-span-full"/>
                        @for($i = 0; $i < 3; $i++)
                            <x-ui.loaders.skeleton.bar width="w-full" height="h-16" class="!rounded-2xl {{ $i > 1 ? 'max-md:hidden' : '' }}"/>
                        @endfor
                    </div>
                </div>
            </div>
        @else
            <div class="w-fit max-w-full mx-auto md:mx-0 mb-4 flex items-center gap-1 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] p-1 shadow-sm">
                @for($i = 0; $i < 4; $i++)
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl"/>
                @endfor
            </div>

            <div class="lg:hidden mb-4">
                <x-ui.loaders.skeleton.bar width="w-40" height="h-9" class="!rounded-xl"/>
            </div>

            <div class="mb-8">
                <div class="flex items-center justify-between mb-3">
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-20" height="h-9" class="!rounded-xl"/>
                </div>
                <div class="flex gap-3 overflow-hidden">
                    @for($i = 0; $i < 7; $i++)
                        <x-ui.loaders.skeleton.bar width="w-[85px]" height="h-[105px]" class="shrink-0 !rounded-xl {{ $i > 2 ? 'max-md:hidden' : '' }}"/>
                    @endfor
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pb-12 w-full items-start">
                <div class="lg:col-span-8 min-w-0">
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 md:gap-6">
                        @for($i = 0; $i < 4; $i++)
                            <x-ui.loaders.skeleton.card :lines="2" image="h-56" @class(['max-md:hidden' => $i > 1])/>
                        @endfor
                    </div>
                </div>
                <div class="lg:col-span-4 min-w-0">
                    <div class="flex items-center gap-3 mb-4">
                        <x-ui.loaders.skeleton.bar width="w-10" height="h-10" class="!rounded-xl shrink-0"/>
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
                    </div>
                    <div class="w-fit max-w-full mx-auto md:mx-0 mb-4 flex items-center gap-1 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface-container-highest)] p-1 shadow-sm">
                        @for($i = 0; $i < 4; $i++)
                            <x-ui.loaders.skeleton.bar width="w-16" height="h-9" class="!rounded-xl"/>
                        @endfor
                    </div>
                    <div class="rounded-2xl bg-[var(--md-sys-color-surface)] p-2 shadow-sm flex flex-col gap-2">
                        @for($i = 0; $i < 5; $i++)
                            <div @class(['rounded-xl bg-[var(--md-sys-color-surface-container-highest)]', 'max-md:hidden' => $i > 2])>
                                <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
