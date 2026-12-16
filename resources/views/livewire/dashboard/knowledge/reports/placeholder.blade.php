@php($view = session('reports_view_mode', 'list') === 'card' ? 'card' : 'list')

<div class="animate-fade w-full max-w-[88rem] mx-auto flex flex-col" dir="rtl" role="status" aria-label="در حال بارگذاری گزارشات">
    @if($view === 'card')
        <div class="hidden md:flex w-full items-center gap-6 overflow-hidden" style="height: clamp(420px, calc(100svh - 200px), 800px);">
            @for($i = 0; $i < 4; $i++)
                <x-ui.loaders.skeleton.card :lines="3" image="h-48" class="shrink-0 !w-[380px] h-[90%]"/>
            @endfor
        </div>
    @endif

    <div @class(['w-full flex flex-col gap-4', 'md:hidden' => $view === 'card'])>
        @for($i = 0; $i < 4; $i++)
            <div @class(['flex flex-col md:flex-row items-center gap-4 p-4 rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm w-full', 'max-md:hidden' => $i > 2])>
                <x-ui.loaders.skeleton.bar width="w-full md:w-32" height="h-56 md:h-24" class="!rounded-xl shrink-0"/>
                <div class="flex-1 flex flex-col gap-2 w-full">
                    <x-ui.loaders.skeleton.bar width="w-2/3" height="h-4"/>
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-3"/>
                    <x-ui.loaders.skeleton.bar width="w-1/3" height="h-3"/>
                </div>
            </div>
        @endfor
    </div>
</div>
