@php
    $contact = $this->activeContact;
    $profile = $contact->profile;
    $hasPosition = (bool) $profile?->has_display_position;
    $department = $profile?->department;
@endphp

<div x-show="showInfo" x-layer="showInfo"
     x-transition:enter="animate-slide-fade-from-left"
     x-transition:leave="animate-slide-fade-to-left"
     x-on:click.outside="if (!$event.target.closest('.fancybox__dialog, .fancybox__container')) showInfo = false"
     class="absolute inset-y-0 left-0 z-30 flex w-72 md:w-80 flex-col overflow-hidden rounded-xl border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)] bg-[var(--md-sys-color-surface)] shadow-[0_16px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_24%,transparent)]"
     role="dialog"
     aria-label="اطلاعات همکار">

    <div class="flex flex-shrink-0 flex-col gap-3 px-4 pt-3.5 pb-3">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]">
                    <span class="material-symbols-rounded text-[15px]">badge</span>
                </span>
                <h3 class="text-xs font-bold tracking-tight text-[var(--md-sys-color-on-surface)]">اطلاعات همکار</h3>
            </div>
            <x-ui.modals.close-button close="showInfo = false"/>
        </div>

        <x-ui.buttons.tab-selector
            hasA11y
            :activeTab="''"
            :buttonBaseClass="'flex-1 justify-center px-2 py-1.5 rounded-lg text-[11px] font-bold transition-all duration-150'"
            :iconBaseClass="'material-symbols-rounded text-[14px]'"
            class="!mb-0 !w-full"
            :tabs="[
                ['id' => 'info', 'icon' => 'person', 'label' => 'مشخصات', 'description' => 'اطلاعات همکار',
                 'alpine' => 'if (filesOpen) toggleFiles()', 'activeExpr' => '!filesOpen'],
                ['id' => 'files', 'icon' => 'folder_open', 'label' => 'پیوست‌ها', 'description' => 'همهٔ فایل‌های ردوبدل‌شدهٔ این گفتگو',
                 'alpine' => 'if (!filesOpen) toggleFiles()', 'activeExpr' => 'filesOpen', 'countExpr' => 'filesList.length'],
            ]"/>
    </div>

    <div x-show="!filesOpen" class="flex flex-1 min-h-0 flex-col gap-3 p-4 overflow-y-auto contact-scrollbar">
        <div class="flex flex-col items-center gap-2.5 px-2 pt-2 pb-3 text-center">
            <div class="flex">
                <x-dashboard.user-avatar :user="$contact" size="xl"/>
            </div>
            <div class="min-w-0 max-w-full">
                <p class="truncate text-sm font-bold text-[var(--md-sys-color-on-surface)]">{{ $contact->name }}</p>
                @if($hasPosition)
                    <p class="mt-0.5 truncate text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">{{ $profile->display_position }}</p>
                @endif
            </div>
        </div>

        <div class="shrink-0 overflow-hidden rounded-xl bg-[var(--md-sys-color-surface-container-highest)]">
            @if($department)
                <div wire:key="contact-info-department"
                     @class(['flex items-center gap-3 px-3.5 py-2.5', 'border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_25%,transparent)]' => $contact->email || $profile?->cellphone])>
                    <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]" aria-hidden="true">apartment</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">واحد سازمانی</p>
                        <p class="truncate text-xs font-bold text-[var(--md-sys-color-on-surface)]" title="{{ $department->tooltipLabel() }}">
                            {{ $department->displayLabel() }}
                        </p>
                    </div>
                </div>
            @endif

            @if($contact->email)
                <div wire:key="contact-info-email"
                     @class(['flex items-center gap-3 px-3.5 py-2.5', 'border-b border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_25%,transparent)]' => (bool) $profile?->cellphone])>
                    <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]" aria-hidden="true">email</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">ایمیل</p>
                        <p class="truncate text-xs font-bold text-[var(--md-sys-color-on-surface)]" dir="ltr" title="{{ $contact->email }}">
                            {{ $contact->email }}
                        </p>
                    </div>
                </div>
            @endif

            @if($profile?->cellphone)
                <div wire:key="contact-info-phone" class="flex items-center gap-3 px-3.5 py-2.5">
                    <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-primary)]" aria-hidden="true">phone</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] text-[var(--md-sys-color-on-surface-variant)]">تلفن</p>
                        <p class="truncate text-xs font-bold text-[var(--md-sys-color-on-surface)]" dir="ltr">
                            {{ $profile->cellphone }}
                        </p>
                    </div>
                </div>
            @endif

            @if(contactAiOn())
                <div wire:key="contact-info-ai-quota" class="flex items-center gap-3 px-3.5 py-2.5 [&:not(:first-child)]:border-t [&:not(:first-child)]:border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_25%,transparent)]">
                    <span class="material-symbols-rounded text-[18px] text-[var(--ai-text)]" aria-hidden="true">auto_awesome</span>
                    <div class="flex min-w-0 flex-1 items-center justify-between gap-2">
                        <p class="shrink-0 text-[10px] text-[var(--md-sys-color-on-surface-variant)]">توکن هوش مصنوعی</p>
                        <div wire:ignore x-init="$watch('showInfo', (v) => v && loadAiQuota())" x-html="aiQuota" class="shrink-0"></div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @include('livewire.dashboard.messaging.files')
</div>
