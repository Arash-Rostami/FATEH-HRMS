@php($view = in_array($view ?? 'card', ['card', 'list', 'table', 'timeline'], true) ? ($view ?? 'card') : 'card')

<div dir="rtl"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto animate-fade"
     role="status" aria-label="در حال بارگذاری برد وظایف">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="dashboard" title="برد وظایف">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-7"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="mb-3 flex items-center justify-end gap-2 rounded-2xl border border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-surface-container-low)] px-3 py-2 lg:px-4">
            @for($i = 0; $i < 6; $i++)
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            @endfor
        </div>

        @if($view === 'list')
            <div class="flex flex-col gap-3 pt-2">
                @for($g = 0; $g < 3; $g++)
                    <div class="overflow-hidden rounded-2xl border border-[var(--md-sys-color-outline-variant)] bg-[var(--md-sys-color-surface)]">
                        <div class="flex items-center gap-3 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                            <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                            <x-ui.loaders.skeleton.bar width="w-32" height="h-4"/>
                            <x-ui.loaders.skeleton.bar width="w-56 ms-auto" height="h-3"/>
                        </div>
                        @for($r = 0; $r < 3; $r++)
                            <div class="flex items-center gap-3 border-t border-[var(--md-sys-color-outline-variant)]/40 px-4 py-3.5">
                                <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                                <x-ui.loaders.skeleton.bar width="w-5" height="h-5"/>
                                <div class="flex w-1/4 flex-col gap-1.5">
                                    <x-ui.loaders.skeleton.bar width="w-full" height="h-3.5"/>
                                    <x-ui.loaders.skeleton.bar width="w-1/2" height="h-2.5"/>
                                </div>
                                <x-ui.loaders.skeleton.bar width="w-20" height="h-6"/>
                                <x-ui.loaders.skeleton.bar width="w-16" height="h-6"/>
                                <x-ui.loaders.skeleton.bar width="w-24" height="h-6"/>
                                <x-ui.loaders.skeleton.bar width="w-7 ms-auto" height="h-7"/>
                            </div>
                        @endfor
                    </div>
                @endfor
            </div>
        @elseif($view === 'table')
            <div class="flex flex-col gap-3 pt-2">
                <div class="flex items-center justify-end gap-2">
                    @for($i = 0; $i < 4; $i++)
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-9"/>
                    @endfor
                </div>
                <x-ui.loaders.skeleton.bar width="w-full" height="h-2"/>
                <x-ui.loaders.skeleton.table-stripe :columns="7" :rows="8"/>
            </div>
        @elseif($view === 'timeline')
            <div class="flex flex-col gap-3 pt-2">
                <div class="flex items-center justify-between">
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-9" height="h-9"/>
                </div>
                <div class="overflow-hidden rounded-2xl border border-[var(--md-sys-color-outline-variant)]/40">
                    <div class="flex items-center gap-2 bg-[var(--md-sys-color-surface-container-low)] px-4 py-3">
                        <x-ui.loaders.skeleton.bar width="w-1/4" height="h-3"/>
                        <x-ui.loaders.skeleton.bar width="flex-1" height="h-3"/>
                    </div>
                    @for($r = 0; $r < 8; $r++)
                        <div class="flex items-center gap-2 border-t border-[var(--md-sys-color-outline-variant)]/20 px-4 py-3.5">
                            <div class="w-1/4"><x-ui.loaders.skeleton.bar width="w-3/4" height="h-3.5"/></div>
                            <div class="flex flex-1 {{ ['justify-start', 'justify-center', 'justify-end'][$r % 3] }}">
                                <x-ui.loaders.skeleton.bar width="w-1/3" height="h-4"/>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        @else
            <div class="flex flex-row flex-1 min-h-0 items-start gap-3 md:gap-4 overflow-x-auto pb-2 pt-2">
                @for($i = 0; $i < 4; $i++)
                    <div class="shrink-0 w-full sm:w-[calc(100%-2rem)] md:w-1/3 md:flex-1 min-w-[280px] sm:min-w-[320px] md:min-w-0 max-w-full md:max-w-md">
                        <x-ui.loaders.skeleton.column-stack :cards="3" class="!w-full"/>
                    </div>
                @endfor
            </div>
        @endif
    </div>
</div>
