@php
    $meta = 'inline-flex items-center gap-1.5 border-s border-[var(--md-sys-color-on-primary-container)]/40 pe-3 ps-3 first-of-type:border-s-0 first-of-type:ps-0';    $ico ='flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]';
    $cnt = 'rounded-lg bg-[var(--md-sys-color-primary-container)] px-2.5 py-1 text-[11px] font-bold tabular-nums text-[var(--md-sys-color-on-primary-container)]';
@endphp

<div x-data="status()"
     x-on:open-about-me.window="openAboutMe($event.detail)">

    <x-ui.modals.action
        wire:model="showAboutModal"
        title="درباره من"
        :readonly="true"
        content-class="modal-docked !w-full md:!w-7xl">

        <div dir="rtl" class="modal-inner-card !w-full !max-w-none !p-0 overflow-hidden text-start text-sm">

            <header class="relative flex shrink-0 flex-col gap-3 overflow-hidden border-b border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-primary-container)] px-4 py-4 text-[var(--md-sys-color-on-primary-container)] sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-6 sm:py-5">
                <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
                     style="background-image: radial-gradient(circle, var(--md-sys-color-on-primary-container) 1px, transparent 1px); background-size: 24px 24px;"></div>

                <div class="relative flex min-w-0 items-center gap-3 sm:gap-4">
                    <div class="relative shrink-0">
                        <template x-for="selected in aboutAvatars" :key="selected.id">
                            <x-ui.avatar size="xl" loading="eager" alt="" x-bind:src="selected.image"/>
                        </template>
                        @if($this->aboutMeUser)
                            <div wire:key="status-about-avatar" x-show="showAboutDetails" x-cloak class="absolute inset-0">
                                <x-dashboard.user-avatar :user="$this->aboutMeUser" size="xl"/>
                            </div>
                        @endif
                    </div>

                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="truncate text-xl font-bold leading-tight tracking-tight" x-text="aboutName"></h3>
                        </div>
                        <div class="flex flex-wrap items-center gap-y-1 text-xs font-medium">
                            <span x-show="user?.position" class="{{ $meta }} text-sm font-semibold" x-text="user?.position"></span>
                            <template x-for="item in aboutMetadata" :key="item.key">
                                <span class="{{ $meta }}">
                                    <span class="material-symbols-rounded text-[14px] opacity-70" x-text="item.icon"></span>
                                    <span x-text="user[item.key]"></span>
                                </span>
                            </template>
                            <span x-show="aboutColors.length" class="{{ $meta }}">
                                <span class="material-symbols-rounded text-[14px] opacity-70">palette</span>
                                <template x-for="(item, index) in aboutColors" :key="index">
                                    <span class="h-3.5 w-3.5 rounded-full ring-1 ring-[var(--md-sys-color-on-primary-container)]/30" :style="item.style" :title="item.color"></span>
                                </template>
                            </span>
                        </div>
                    </div>
                </div>

                @if($this->aboutMeUser)
                    <div wire:key="status-about-service-slot" x-show="showAboutDetails" x-cloak class="relative w-full sm:w-auto">
                        @include('livewire.dashboard.tab.status.service-badges', ['badges' => $this->aboutMeUser->profile?->serviceBadges(), 'variant' => 'header'])
                    </div>
                @endif
            </header>

            <div class="p-4 text-[var(--md-sys-color-on-surface)] sm:p-6">
                <div class="flex flex-col gap-8">

                    @if($this->aboutMeDirectReports->isNotEmpty())
                        <section wire:key="status-about-direct-reports" x-show="showAboutDetails" x-cloak class="space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="{{ $ico }}"><span class="material-symbols-rounded text-base">account_tree</span></div>
                                <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">زیرمجموعه‌ها</h4>
                                <div class="h-px flex-1 bg-[var(--md-sys-color-outline-variant)]/50"></div>
                                <span class="{{ $cnt }}">{{ convertToPersian($this->aboutMeDirectReports->count()) }}</span>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                @foreach($this->aboutMeDirectReports as $report)
                                    @include('livewire.dashboard.tab.status.node', ['user' => $report, 'tier' => 'member', 'key' => 'orgc-report-' . $report->id])
                                @endforeach
                            </div>
                            <p class="flex items-center gap-1.5 text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">
                                <span class="material-symbols-rounded text-[14px] opacity-70">info</span>
                                این فهرست بر اساس رتبهٔ شغلی همکاران در همان واحد تنظیم شده است. برای دیدن جزئیات هر همکار، کارت او را باز کنید.
                            </p>
                        </section>
                    @endif

                    <section x-show="aboutMe.bio" class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="{{ $ico }}"><span class="material-symbols-rounded text-base font-fill">auto_stories</span></div>
                            <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">معرفی کوتاه</h4>
                            <div class="h-px flex-1 bg-[var(--md-sys-color-outline-variant)]/50"></div>
                        </div>
                        <div class="relative overflow-hidden rounded-2xl bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_35%,var(--md-sys-color-surface))] p-6 shadow-sm">
                            <div class="absolute inset-x-0 top-0 h-[3px] bg-[var(--md-sys-color-primary)] shadow-[0_2px_8px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)]"></div>
                            <span class="material-symbols-rounded font-fill pointer-events-none absolute -bottom-6 -left-6 -rotate-12 text-[160px] text-[var(--md-sys-color-primary)] opacity-[0.04]">format_quote</span>
                            <p class="relative text-pretty text-[15px] font-medium leading-[2.2] text-[var(--md-sys-color-on-surface)]" x-text="aboutMe.bio"></p>
                        </div>
                    </section>

                    <div x-show="aboutFields.length" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <template x-for="field in aboutFields" :key="field.key">
                            <article :style="aboutTone(field.tone)" :class="field.layout"
                                     class="group relative overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] p-5 shadow-sm transition-all duration-300">
                                <x-ui.card-bar/>
                                <div class="flex items-start gap-4">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--b)] text-[var(--f)] transition-transform duration-300 group-hover:scale-105">
                                        <span class="material-symbols-rounded font-fill text-xl" x-text="field.icon"></span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h5 class="mb-1 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]" x-text="field.label"></h5>
                                        <p class="break-words text-sm font-medium leading-7 text-[var(--md-sys-color-on-surface)]" x-text="aboutMe[field.key]"></p>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    <div x-show="aboutEmpty" x-cloak>
                        <x-ui.empty icon="contact_page" title="هنوز اطلاعاتی ثبت نشده است" description="این همکار هنوز بخش «درباره من» پروفایل خود را تکمیل نکرده است."/>
                    </div>

                    @if($this->aboutMeSkills->isNotEmpty())
                        <section wire:key="status-about-skills" x-show="showAboutDetails" x-cloak class="space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="{{ $ico }}"><span class="material-symbols-rounded text-base">workspace_premium</span></div>
                                <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">مهارت‌ها</h4>
                                <div class="h-px flex-1 bg-[var(--md-sys-color-outline-variant)]/50"></div>
                                <span class="{{ $cnt }}">{{ convertToPersian($this->aboutMeSkills->count()) }}</span>
                            </div>
                            <div class="divide-y divide-[var(--md-sys-color-outline-variant)]/30 overflow-hidden rounded-2xl bg-[var(--md-sys-color-surface)] px-4 shadow-sm">
                                @foreach($this->aboutMeSkills as $skillUser)
                                    @include('livewire.dashboard.profile.skill-row', [
                                        'skillUser' => $skillUser,
                                        'owner' => $skillUser->user,
                                        'viewer' => Auth::user(),
                                        'skillUserPresenter' => $skillUserPresenter,
                                        'skillPresenter' => $skillPresenter,
                                    ])
                                @endforeach
                            </div>
                        </section>
                    @endif

                </div>
            </div>
        </div>
    </x-ui.modals.action>
</div>
