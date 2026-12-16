<div dir="rtl" class="w-full h-full px-4 py-4 md:px-6 md:py-8" role="status" aria-label="در حال بارگذاری دانش سازمانی">
    <div class="max-w-[88rem] mx-auto">
        <div class="contents" data-declutter-title>
        <x-ui.title icon="video_library" :title="request()->query('tab') === 'media' ? 'رسانه' : 'کتابخانه (گزارشات)'">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-7"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6"/>
            </x-slot:actions>
        </x-ui.title>
        </div>
    </div>
</div>
