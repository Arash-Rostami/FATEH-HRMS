@php($onboarding = request()->query('tab') === 'onboarding' && ! tenantOff('onboarding'))
@php($profileTabs = ['info', 'details', 'skills', 'about', 'documents', 'credentials', 'agent', 'tickets', 'notifications', 'onboarding', 'settings'])
@php($tabOff = ['tickets' => 'ths', 'agent' => 'mcp'])
<div dir="rtl" class="relative w-full h-full p-4 md:p-8 overflow-y-auto" role="status" aria-label="در حال بارگذاری پروفایل">
    <div class="max-w-[88rem] mx-auto">
        <x-ui.title :icon="$onboarding ? 'apartment' : 'person'" :title="$onboarding ? 'آنبوردینگ' : 'پروفایل کاربری'" :short="$onboarding ? 'آنبوردینگ' : 'پروفایل'">
            <x-slot:actions>
                @unless(tenantOff('onboarding'))
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-8" class="max-sm:!w-8"/>
                @endunless
                <div class="hidden md:flex items-center gap-2">
                    @unless($onboarding)
                        <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                    @endunless
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="md:hidden"/>
            </x-slot:actions>
        </x-ui.title>

        @unless($onboarding)
            <div class="mb-5 rounded-2xl bg-[var(--md-sys-color-surface)] p-6 shadow-sm sm:p-8">
                <div class="flex flex-col items-start gap-6 sm:flex-row sm:items-center">
                    <x-ui.loaders.skeleton.bar width="w-20" height="h-20" class="!rounded-2xl shrink-0"/>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <x-ui.loaders.skeleton.bar width="w-48" height="h-6"/>
                        <x-ui.loaders.skeleton.bar width="w-24" height="h-4"/>
                        <x-ui.loaders.skeleton.bar width="w-40" height="h-3" class="max-sm:hidden"/>
                    </div>
                </div>
            </div>
        @endunless

        <div class="flex flex-col items-start gap-6 lg:flex-row">
            <aside class="w-full shrink-0 rounded-2xl bg-[var(--md-sys-color-surface)] p-3 shadow-sm lg:w-64">
                <div class="mb-2 flex items-center gap-3 px-3 pt-2 pb-4">
                    <x-ui.loaders.skeleton.bar width="w-8" height="h-8" class="shrink-0"/>
                    <x-ui.loaders.skeleton.bar width="w-24" height="h-3"/>
                </div>
                <div class="flex flex-col gap-1">
                    @foreach($profileTabs as $key)
                        @continue(tenantOff($tabOff[$key] ?? $key))
                        <x-ui.loaders.skeleton.avatar-row :lines="2"/>
                    @endforeach
                </div>
                <div class="mt-2 flex flex-col gap-2 pt-2">
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-10" class="!rounded-xl"/>
                    <x-ui.loaders.skeleton.bar width="w-full" height="h-14" class="!rounded-xl"/>
                </div>
            </aside>

            <div class="min-h-[600px] w-full min-w-0 flex-1 rounded-2xl bg-[var(--md-sys-color-surface)] p-4 shadow-sm">
                <div class="mb-4 flex items-center gap-2">
                    <x-ui.loaders.skeleton.bar width="w-6" height="h-6" class="shrink-0"/>
                    <x-ui.loaders.skeleton.bar width="w-40" height="h-4"/>
                </div>
                <x-ui.loaders.skeleton.bar width="w-full" height="h-24" class="!rounded-xl"/>
            </div>
        </div>
    </div>
</div>
