@php($faqCards = (session('faqs_view_mode', 'list') === 'card' || tenantOff('faq:list')) && !tenantOff('faq:card'))
<div x-data="faq" class="relative w-full max-w-[88rem] mx-auto flex flex-col" dir="rtl" role="status" aria-label="در حال بارگذاری پرسش‌های متداول">
    <x-ui.title icon="help" title="پرسش‌های متداول" short="پرسش‌ها">
        <x-slot:actions>
            @unless(tenantOff('knowledge:media'))
                <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
            @endunless
            <div class="hidden md:flex items-center gap-2">
                <x-ui.loaders.skeleton.bar width="w-[4.25rem]" height="h-9" class="!rounded-xl"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
            </div>
            <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            <x-ui.loaders.skeleton.bar width="w-16" height="h-6" class="max-md:hidden"/>
        </x-slot:actions>
    </x-ui.title>

    @if($faqCards)
        <div class="hidden md:grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 items-start py-8">
            @for($i = 0; $i < 6; $i++)
                <x-ui.loaders.skeleton.card :lines="2"/>
            @endfor
        </div>
    @endif

    <div @class(['space-y-3 py-4 md:py-8', 'md:hidden' => $faqCards])>
        @for($i = 0; $i < 6; $i++)
            <div @class(['rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm', 'max-md:hidden' => $i > 3])>
                <x-ui.loaders.skeleton.avatar-row :lines="2" class="py-4"/>
            </div>
        @endfor
    </div>
</div>
