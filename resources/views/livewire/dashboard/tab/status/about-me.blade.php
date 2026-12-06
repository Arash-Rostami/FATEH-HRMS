@php
    $meta = 'inline-flex items-center gap-1.5 border-s border-[var(--md-sys-color-on-primary-container)]/40 pe-3 ps-3 first-of-type:border-s-0 first-of-type:ps-0';    $ico ='flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]';
    $cnt = 'rounded-lg bg-[var(--md-sys-color-primary-container)] px-2.5 py-1 text-[11px] font-bold tabular-nums text-[var(--md-sys-color-on-primary-container)]';
@endphp

<div x-data="status()"
     @open-about-me.window="user = $event.detail.user; aboutMe = $event.detail.aboutMe || {}; $wire.showAboutModal = true;">

    <x-ui.modals.base
        wire:model="showAboutModal"
        contentClass="!w-full md:!w-7xl modal-lift relative flex max-h-[90dvh] flex-col overflow-hidden rounded-2xl !p-0 [scrollbar-gutter:auto] [&>.modal-message]:mb-0! [&>.modal-message]:flex [&>.modal-message]:min-h-0 [&>.modal-message]:flex-1 [&>.modal-message]:flex-col [&>.modal-message]:opacity-100! bg-[color-mix(in_srgb,var(--md-sys-color-surface)_92%,transparent)] backdrop-blur-xl dark:bg-[var(--md-sys-color-surface)]">

        <div dir="rtl" class="relative flex min-h-0 flex-1 flex-col overflow-hidden text-start text-sm"
             x-data="{ ready: false, showAppreciations: false }"
             x-on:open-about-me.window="showAppreciations = false"
             x-effect="if (show && !ready) { setTimeout(() => { if (show) ready = true }, 600) } else if (!show) { ready = false }"
             x-show="ready"
             x-transition.opacity.duration.300ms>

            <header class="relative flex shrink-0 flex-col gap-3 overflow-hidden border-b border-[var(--md-sys-color-outline-variant)]/40 bg-[var(--md-sys-color-primary-container)] px-4 py-4 text-[var(--md-sys-color-on-primary-container)] sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:px-6 sm:py-5">
                <div class="pointer-events-none absolute inset-0 opacity-[0.07]"
                     style="background-image: radial-gradient(circle, var(--md-sys-color-on-primary-container) 1px, transparent 1px); background-size: 24px 24px;"></div>

                <div class="relative flex min-w-0 items-center gap-3 sm:gap-4">
                    @if($this->aboutMeUser)
                        <div wire:key="status-about-avatar" class="shrink-0">
                            <x-dashboard.user-avatar :user="$this->aboutMeUser" size="xl"/>
                        </div>
                    @endif

                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="truncate text-xl font-bold leading-tight tracking-tight" x-text="user?.name || 'دربارهٔ همکار'"></h3>
                        </div>
                        <div class="flex flex-wrap items-center gap-y-1 text-xs font-medium">
                            <span x-show="user?.position" class="{{ $meta }} text-sm font-semibold" x-text="user?.position"></span>
                            <template x-for="o in [{ k: 'department', i: 'domain' }, { k: 'division', i: 'account_tree' }, { k: 'section', i: 'view_module' }, { k: 'tenure', i: 'schedule' }].filter(o => user?.[o.k])" :key="o.k">
                                <span class="{{ $meta }}">
                                    <span class="material-symbols-rounded text-[14px] opacity-70" x-text="o.i"></span>
                                    <span x-text="user[o.k]"></span>
                                </span>
                            </template>
                            <span x-show="user?.favoriteColors?.length" class="{{ $meta }}">
                                <span class="material-symbols-rounded text-[14px] opacity-70">palette</span>
                                <template x-for="c in user?.favoriteColors" :key="c">
                                    <span class="h-3.5 w-3.5 rounded-full ring-1 ring-[var(--md-sys-color-on-primary-container)]/30" :style="{ background: c }" :title="c"></span>
                                </template>
                            </span>
                        </div>
                    </div>
                </div>

                @if($this->aboutMeUser)
                    <div wire:key="status-about-service-slot" class="relative w-full sm:w-auto">
                        @include('livewire.dashboard.tab.status.service-badges', ['badges' => $this->aboutMeUser->profile?->serviceBadges(), 'variant' => 'header'])
                    </div>
                @endif
            </header>

            @unless(tenantOff('status:appreciations'))
                <div wire:key="status-profile-section-tabs" role="group" aria-label="بخش‌های پروفایل"
                     class="flex shrink-0 gap-2 border-b border-[var(--md-sys-color-outline-variant)] px-4 py-2 sm:px-6">
                    <x-ui.buttons.form variant="ghost" x-on:click="showAppreciations = false"
                        x-bind:aria-pressed="!showAppreciations"
                        x-bind:class="!showAppreciations && '!bg-[var(--md-sys-color-secondary-container)] !text-[var(--md-sys-color-on-secondary-container)]'">
                        درباره من
                    </x-ui.buttons.form>
                    <x-ui.buttons.form variant="ghost" x-on:click="showAppreciations = true"
                        x-bind:aria-pressed="showAppreciations"
                        x-bind:class="showAppreciations && '!bg-[var(--md-sys-color-secondary-container)] !text-[var(--md-sys-color-on-secondary-container)]'">
                        قدردانی‌ها
                    </x-ui.buttons.form>
                </div>

                <div wire:key="status-profile-appreciations" x-show="showAppreciations" x-cloak
                     class="custom-scrollbar min-h-0 flex-1 overflow-y-auto p-4 sm:p-6">
                    @if($this->aboutMeUser)
                        <div wire:key="status-profile-appreciations-content">
                            <livewire:dashboard.profile.appreciations :owner-id="$aboutMeUserId"
                                :wire:key="'status-profile-appreciations-'.$aboutMeUserId" />
                        </div>
                    @endif
                </div>
            @endunless

            <div x-show="!showAppreciations" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 text-[var(--md-sys-color-on-surface)] sm:p-6"
                 x-data="{
                    F: [
                        { k: 'movies', i: 'movie', l: 'فیلم، سریال و تئاتر', t: 'tertiary' },
                        { k: 'music', i: 'headphones', l: 'موسیقی و پادکست', t: 'secondary' },
                        { k: 'hobbies', i: 'palette', l: 'سرگرمی‌ها و علایق', t: 'primary', w: true },
                        { k: 'food', i: 'restaurant', l: 'غذا و خوراکی', t: 'gold' },
                        { k: 'sports', i: 'directions_bike', l: 'ورزش و تفریح', t: 'sage' },
                    ],
                    list(extra, me) {
                        return [...this.F, ...extra.map(k => ({ k, i: 'edit_note', l: k.replace(/_/g, ' '), t: 'neutral' }))].filter(f => me[f.k]);
                    },
                    tone(t) {
                        if (t === 'gold' || t === 'sage') return `--c:var(--tool-${t}-color);--b:var(--tool-${t}-bg);--f:var(--tool-${t}-color)`;
                        if (t === 'neutral') return '--c:var(--md-sys-color-outline-variant);--b:var(--md-sys-color-surface-variant);--f:var(--md-sys-color-on-surface-variant)';
                        return `--c:var(--md-sys-color-${t});--b:var(--md-sys-color-${t}-container);--f:var(--md-sys-color-on-${t}-container)`;
                    },
                 }">
                <div class="flex flex-col gap-8">

                    @if($this->aboutMeDirectReports->isNotEmpty())
                        <section class="space-y-4">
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
                        <div class="relative overflow-hidden rounded-2xl border border-[var(--md-sys-color-primary)]/10 bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_35%,var(--md-sys-color-surface))] p-6 shadow-sm">
                            <div class="absolute inset-x-0 top-0 h-[3px] bg-[var(--md-sys-color-primary)] shadow-[0_2px_8px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)]"></div>
                            <span class="material-symbols-rounded font-fill pointer-events-none absolute -bottom-6 -left-6 -rotate-12 text-[160px] text-[var(--md-sys-color-primary)] opacity-[0.04]">format_quote</span>
                            <p class="relative text-pretty text-[15px] font-medium leading-[2.2] text-[var(--md-sys-color-on-surface)]" x-text="aboutMe.bio"></p>
                        </div>
                    </section>

                    <div x-show="list(extraKeys, aboutMe).length" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <template x-for="f in list(extraKeys, aboutMe)" :key="f.k">
                            <article :style="tone(f.t)" :class="f.w && 'md:col-span-2'"
                                     class="group relative overflow-hidden rounded-2xl border border-[var(--md-sys-color-outline-variant)]/50 bg-[var(--md-sys-color-surface)] p-5 shadow-sm transition-all duration-300 hover:shadow-[0_8px_24px_color-mix(in_srgb,var(--c)_16%,transparent)]">
                                <div class="absolute inset-x-0 top-0 h-[3px] bg-[var(--c)] opacity-0 shadow-[0_2px_8px_color-mix(in_srgb,var(--c)_40%,transparent)] transition-opacity duration-300 group-hover:opacity-100"></div>
                                <div class="flex items-start gap-4">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--b)] text-[var(--f)] transition-transform duration-300 group-hover:scale-105">
                                        <span class="material-symbols-rounded font-fill text-xl" x-text="f.i"></span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h5 class="mb-1 text-xs font-bold text-[var(--md-sys-color-on-surface-variant)]" x-text="f.l"></h5>
                                        <p class="break-words text-sm font-medium leading-7 text-[var(--md-sys-color-on-surface)]" x-text="aboutMe[f.k]"></p>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    <div x-show="!aboutMe.bio && !list(extraKeys, aboutMe).length" class="flex flex-col items-center justify-center px-4 py-16 text-center">
                        <div class="mb-6 flex h-24 w-24 items-center justify-center rounded-3xl bg-[var(--md-sys-color-surface-container-high)]">
                            <span class="material-symbols-rounded font-fill text-[56px] text-[var(--md-sys-color-on-surface-variant)]/60">contact_page</span>
                        </div>
                        <h4 class="mb-1 text-lg font-bold text-[var(--md-sys-color-on-surface)]">هنوز اطلاعاتی ثبت نشده است</h4>
                        <p class="max-w-xs text-xs leading-6 text-[var(--md-sys-color-on-surface-variant)]">
                            این همکار هنوز بخش "درباره من" پروفایل خود را تکمیل نکرده است.
                        </p>
                    </div>

                    @if($this->aboutMeSkills->isNotEmpty())
                        <section class="space-y-4">
                            <div class="flex items-center gap-3">
                                <div class="{{ $ico }}"><span class="material-symbols-rounded text-base">workspace_premium</span></div>
                                <h4 class="text-sm font-bold text-[var(--md-sys-color-on-surface)]">مهارت‌ها</h4>
                                <div class="h-px flex-1 bg-[var(--md-sys-color-outline-variant)]/50"></div>
                                <span class="{{ $cnt }}">{{ convertToPersian($this->aboutMeSkills->count()) }}</span>
                            </div>
                            <div class="divide-y divide-[var(--md-sys-color-outline-variant)]/30 overflow-hidden rounded-2xl border border-[var(--md-sys-color-outline-variant)]/50 bg-[var(--md-sys-color-surface)] px-4 shadow-sm">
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

            <div class="pointer-events-none absolute inset-x-0 bottom-0 z-20 h-8 bg-gradient-to-t from-[var(--md-sys-color-surface)] to-transparent"></div>
        </div>
    </x-ui.modals.base>
</div>
