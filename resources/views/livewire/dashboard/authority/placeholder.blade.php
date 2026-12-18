@php($tab = ($tab ?? 'manager') === 'employee' ? 'employee' : 'manager')

<div dir="rtl"
     x-data="{ allOpen: false, fold: 'close', toggleAll(state) { this.allOpen = state; this.fold = state ? 'open' : 'close'; this.$dispatch('authority-toggle-all', { open: state }); }, init() { this.$watch('fold', value => { const open = value === 'open'; if (open === this.allOpen) return; this.toggleAll(open); }); } }"
     class="w-full h-full relative px-4 py-4 md:px-6 md:py-8 overflow-y-auto"
     role="status" aria-label="در حال بارگذاری اختیارات سازمانی">
    <div class="max-w-[88rem] mx-auto page-wrapper">
        <x-ui.title icon="verified_user" :title="$tab === 'employee' ? 'اختیارات سازمانی (نمای خلاصه)' : 'اختیارات سازمانی (نمای جزئیات)'" short="اختیارات">
            <x-slot:actions>
                <div class="hidden md:flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
                <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        <div class="flex flex-col gap-3">
            @for($i = 0; $i < 8; $i++)
                <div @class(['rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm', 'max-md:hidden' => $i > 4])>
                    <x-ui.loaders.skeleton.avatar-row :lines="2" class="py-3"/>
                </div>
            @endfor
        </div>
    </div>
</div>
