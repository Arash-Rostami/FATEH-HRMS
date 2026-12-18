<div dir="rtl"
     x-data="dms()"
     @keydown.escape.window="onEscape($event)"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto"
     role="status" aria-label="در حال بارگذاری اسناد">
    <div class="max-w-[88rem] shell-wide mx-auto page-wrapper">
        <x-ui.title icon="folder_open" :title="($tab ?? 'systematic') === 'non_systematic' ? 'مدیریت اسناد (سوابق)' : 'مدیریت اسناد'" :short="($tab ?? 'systematic') === 'non_systematic' ? 'سوابق' : 'اسناد'">
            <x-slot:actions>
                <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="md:hidden">
            <x-ui.loaders.skeleton.table-stripe :columns="3" :rows="6"/>
        </div>
        <div class="hidden md:block">
            <x-ui.loaders.skeleton.table-stripe :columns="7" :rows="8"/>
        </div>
    </div>
</div>
