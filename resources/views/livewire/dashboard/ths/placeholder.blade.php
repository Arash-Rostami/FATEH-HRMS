@php($tab = in_array($tab ?? 'new', ['new', 'log', 'rate'], true) ? ($tab ?? 'new') : 'new')

<div dir="rtl"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto"
     role="status" aria-label="در حال بارگذاری تیکتینگ">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="support_agent" :title="match($tab) { 'rate' => 'تیکتینگ (ارزیابی)', 'log' => 'تیکتینگ (تاریخچه)', default => 'تیکتینگ' }" short="تیکتینگ">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                @if($tab === 'log')
                    <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
                @endif
            </x-slot:actions>
        </x-ui.title>

        @if($tab === 'log')
            <div class="mb-4 flex items-center justify-between gap-3 rounded-2xl bg-[var(--md-sys-color-surface)] p-4 sm:p-5 shadow-sm">
                <div class="flex items-center gap-3">
                    <x-ui.loaders.skeleton.bar width="w-10" height="h-10"/>
                    <div class="flex flex-col gap-1.5">
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
                        <x-ui.loaders.skeleton.bar width="w-40" height="h-3"/>
                    </div>
                </div>
                <x-ui.loaders.skeleton.bar width="w-6" height="h-6"/>
            </div>
            <div class="md:hidden">
                <x-ui.loaders.skeleton.table-stripe :columns="3" :rows="6"/>
            </div>
            <div class="hidden md:block lg:hidden">
                <x-ui.loaders.skeleton.table-stripe :columns="5" :rows="8"/>
            </div>
            <div class="hidden lg:block">
                <x-ui.loaders.skeleton.table-stripe :columns="7" :rows="8"/>
            </div>
        @elseif($tab === 'rate')
            <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm py-10 px-4 flex flex-col items-center gap-4">
                <x-ui.loaders.skeleton.bar width="w-16" height="h-16" class="!rounded-2xl"/>
                <x-ui.loaders.skeleton.bar width="w-48" height="h-5"/>
                <x-ui.loaders.skeleton.bar width="w-64" height="h-3"/>
                <div class="flex items-center gap-3">
                    @for($i = 0; $i < 5; $i++)
                        <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    @endfor
                </div>
            </div>
        @else
            <div class="rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm py-4 px-4 md:px-6 min-h-[400px]">
                <x-ui.title icon="tune" title="دسته‌بندی تیکت"/>
                <div class="w-full md:w-1/4">
                    <x-ui.loaders.skeleton.field/>
                </div>
            </div>
        @endif
    </div>
</div>
