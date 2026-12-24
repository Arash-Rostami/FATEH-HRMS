@php
    $project = $this->activeProject;
    $summary = $this->reportSummary;
    $memberCount = $this->projectMemberUsers->count();
    [
        'riskChips' => $riskChips, 'settingsSummary' => $settingsSummary, 'otherSettings' => $otherSettings,
        'badge' => $badge, 'isOwner' => $isOwner, 'hasSpecs' => $hasSpecs, 'hasMobilePopoverData' => $hasMobilePopoverData,
    ] = $this->presenter->headerState($project, $summary);
@endphp

<div class="chat-scale flex flex-shrink-0 items-center justify-between gap-2.5 md:gap-4">
    <div class="flex min-w-0 flex-1 items-center gap-2.5 md:gap-3.5">
        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="arrow_forward" x-on:click="backToList()" aria-label="بازگشت به فهرست پروژه‌ها" class="md:!hidden"/>

        <div class="flex h-11 w-11 flex-shrink-0 select-none items-center justify-center rounded-[28%] text-xl font-bold {{ $badge['bg'] }} {{ $badge['text'] }}">
            {{ mb_substr($project->name, 0, 1) }}
        </div>

        <div class="relative min-w-0 flex-1"
             x-data="{ membersOpen: false, specsOpen: false }"
             x-on:keydown.escape.window="membersOpen = false; specsOpen = false">

            <div class="flex min-w-0 items-center gap-2">
                <h2 class="truncate text-[13px] md:text-base font-bold tracking-tight text-[var(--md-sys-color-on-surface)]">
                    {{ $project->name }}
                </h2>

                <div class="hidden md:flex flex-shrink-0 items-center">
                    <x-ui.buttons.copy :text="route('projects', ['open' => $project->id, 'tab' => $activeTab])" message="لینک پروژه کپی شد"/>
                </div>

                @if(!empty($riskChips))
                    <div class="hidden lg:flex min-w-0 items-center gap-1.5 overflow-hidden">
                        <span class="h-3 w-px flex-shrink-0 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_100%,transparent)] opacity-60"></span>
                        @foreach($riskChips as $chip)
                            @include('livewire.dashboard.project.header.chip', ['chipClass' => 'flex-shrink-0'])
                        @endforeach
                    </div>
                @endif

                <button type="button"
                        x-on:click=" specsOpen = false; membersOpen = !membersOpen"
                        :aria-expanded="membersOpen"
                        aria-label="لیست اعضای پروژه"
                        class="inline-flex flex-shrink-0 items-center gap-0.5 rounded-lg px-2 py-0.5 text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:bg-[var(--md-sys-color-surface-variant)] md:hidden">
                    <span class="material-symbols-rounded text-[11px]" aria-hidden="true">group</span>
                    <span>{{ convertToPersian($memberCount) }}</span>
                </button>

                @if($hasMobilePopoverData)
                    <button type="button"
                            x-on:click="membersOpen = false; specsOpen = !specsOpen"
                            :aria-expanded="specsOpen"
                            title="تنظیمات و مشخصات پروژه"
                            aria-label="تنظیمات و مشخصات پروژه"
                            class=" inline-flex flex-shrink-0 items-center gap-1 rounded-lg bg-[var(--md-sys-color-surface-container-highest)]/80 px-2 py-0.5 text-[10px] font-bold text-[var(--md-sys-color-on-surface-variant)] transition-colors hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] {{ $hasSpecs ? '' : 'lg:hidden' }}">
                        <span class="material-symbols-rounded text-[11px]">tune</span>
                        @if(!empty($otherSettings))
                            <span class="hidden sm:inline">{{ convertToPersian(count($otherSettings)) }}</span>
                        @endif
                    </button>
                @endif
            </div>

            <div class="mt-0.5 flex min-w-0 items-center gap-2 text-[11px] max-md:text-[10px] text-[var(--md-sys-color-on-surface-variant)]">
                <span class="hidden md:inline-flex flex-shrink-0 items-center gap-1 font-medium">
                    <span class="material-symbols-rounded text-[12px]">person</span>
                    <span class="max-w-[140px] truncate">{{ $project->owner?->name ?? '—' }}</span>
                </span>

                <span class="hidden md:inline h-1 w-1 flex-shrink-0 rounded-full bg-current opacity-40"></span>

                <button type="button"
                        x-on:click="specsOpen = false; membersOpen = !membersOpen"
                        :aria-expanded="membersOpen"
                        class="hidden md:inline-flex flex-shrink-0 items-center gap-1 font-medium transition-colors hover:text-[var(--md-sys-color-primary)]">
                    <span class="material-symbols-rounded text-[12px]">group</span>
                    <span>{{ convertToPersian($memberCount) }} عضو</span>
                </button>

                <span class="hidden md:inline h-1 w-1 flex-shrink-0 rounded-full bg-current opacity-40"></span>

                <span class="inline-flex flex-shrink-0 items-center gap-1 font-medium">
                    <span class="material-symbols-rounded text-[12px]">task_alt</span>
                    <span>{{ convertToPersian($summary['done']) }} از {{ convertToPersian($summary['total']) }}</span>
                </span>

                @if(!empty($riskChips))
                    <div class="hidden md:flex lg:hidden min-w-0 items-center gap-1.5 overflow-hidden">
                        @foreach($riskChips as $chip)
                            <span class="h-1 w-1 flex-shrink-0 rounded-full bg-current opacity-40"></span>
                            @include('livewire.dashboard.project.header.chip', ['chipClass' => 'flex-shrink-0'])
                        @endforeach
                    </div>
                @endif

                @if($settingsSummary !== '—')
                    <span class="hidden xl:inline h-1 w-1 flex-shrink-0 rounded-full bg-current opacity-40"></span>
                    <span class="hidden xl:inline min-w-0 truncate text-[11px] opacity-75" title="{{ $settingsSummary }}">
                        {{ $settingsSummary }}
                    </span>
                @endif
            </div>

            <div x-show="membersOpen"
                 x-cloak
                 x-on:click.outside="membersOpen = false"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                 class="absolute top-full mt-2 start-0 z-40 w-64 max-h-72 overflow-y-auto custom-scrollbar p-1.5 rounded-2xl bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]">
                @foreach($this->projectMembers as $member)
                    <div class="flex items-center gap-2 px-2 py-1.5 rounded-xl hover:bg-[var(--md-sys-color-surface-variant)]/50 transition-colors">
                        <div class="flex-shrink-0">
                            <x-ui.avatar :existingImage="$member['avatar_url']" :alt="$member['name']"
                                         size="sm" :online="$member['is_online']" :status="$member['presence']" :focus="$member['focus']" :uid="$member['id']"/>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1 flex-wrap">
                                <span class="truncate text-xs font-bold text-[var(--md-sys-color-on-surface)]">{{ $member['name'] }}</span>
                                @if($member['is_owner'])
                                    <x-ui.badge variant="info" class="flex-shrink-0 !px-2 !py-0.5 !text-[10px] !font-bold">مالک</x-ui.badge>
                                @endif
                                @if($member['presence_label'])
                                    <span class="flex-shrink-0 inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $member['presence_class'] }}">{{ $member['presence_label'] }}</span>
                                @endif
                                @if($member['occasion'])
                                    <span class="flex-shrink-0 inline-flex items-center gap-0.5 px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $member['occasion']['chip'] }}">
                                        <span class="material-symbols-rounded text-[11px]">{{ $member['occasion']['icon'] }}</span>
                                        {{ $member['occasion']['label'] }}
                                    </span>
                                @endif
                            </div>
                            @if($member['org_title'])
                                <p class="truncate text-[10px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">{{ $member['org_title'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if($hasMobilePopoverData)
                <div x-show="specsOpen"
                     x-cloak
                     x-on:click.outside="specsOpen = false"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                     class="absolute top-full mt-2 start-0 z-40 w-72 max-w-[calc(100vw-2rem)] p-3 rounded-2xl bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]">
                    <div class="flex flex-col gap-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2 md:hidden">
                            <span class="text-[var(--md-sys-color-on-surface-variant)]">مالک پروژه:</span>
                            <span class="truncate font-bold text-[var(--md-sys-color-on-surface)]">{{ $project->owner?->name ?? '—' }}</span>
                        </div>

                        @if(!empty($riskChips))
                            <div class="flex flex-wrap items-center gap-1 md:hidden">
                                @foreach($riskChips as $chip)
                                    @include('livewire.dashboard.project.header.chip')
                                @endforeach
                            </div>
                        @endif

                        @if($settingsSummary !== '—')
                            <p class="text-[11px] leading-relaxed text-[var(--md-sys-color-on-surface-variant)]">
                                {{ $settingsSummary }}
                            </p>
                        @endif

                        @if(!empty($otherSettings))
                            <div class="flex flex-wrap items-center gap-1">
                                @foreach($otherSettings as $key => $chip)
                                    <x-ui.badge class="gap-0.5 !px-2 !py-0.5 !text-[10px] !font-bold"
                                          title="{{ $chip['label'] }}: {{ $chip['text'] }}">
                                        <span class="material-symbols-rounded text-[11px]">tune</span>
                                        <span class="max-w-[180px] truncate" dir="auto">{{ $chip['label'] }}: {{ $chip['text'] }}</span>
                                    </x-ui.badge>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="flex flex-shrink-0 items-center gap-1">
        <div x-bind:class="headerDeclutter ? '!hidden' : 'contents'" class="contents">
            <x-dashboard.reminder-trigger :for="$project"/>
        </div>

        @if($isOwner)
            <x-ui.buttons.form wire:key="project-header-edit" variant="tonal" size="sm-icon" icon="edit" x-on:click="$wire.openEdit()" title="ویرایش پروژه" aria-label="ویرایش پروژه" x-bind:class="headerBtnClass(false)" class="max-md:!hidden"/>
            <x-ui.buttons.form wire:key="project-header-archive" variant="tonal" size="sm-icon" :icon="$project->archived_at ? 'unarchive' : 'archive'" x-on:click="$wire.toggleArchive()" loading="toggleArchive" :title="$project->archived_at ? 'خروج از آرشیو' : 'آرشیو پروژه'" :aria-label="$project->archived_at ? 'خروج از آرشیو' : 'آرشیو پروژه'" x-bind:class="headerBtnClass(false)" class="max-md:!hidden"/>
            <x-ui.buttons.form wire:key="project-header-clone" variant="tonal" size="sm-icon" icon="content_copy" x-on:click="$wire.openCreateLike()" title="تکثیر پروژه" aria-label="تکثیر پروژه" x-bind:class="headerBtnClass(false)" class="max-md:!hidden"/>
        @endif


        <x-ui.buttons.form wire:key="project-header-close" variant="tonal" size="sm-icon" icon="arrow_forward" x-on:click="closeProject()" aria-label="بازگشت (بستن پروژه)" title="بازگشت (بستن پروژه)" x-bind:class="headerBtnClass(false)" class="max-md:!hidden"/>

        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="unfold_less" x-on:click="toggleHeaderDeclutter()" x-bind:aria-pressed="headerDeclutter"
                x-bind:aria-label="headerDeclutter ? 'نمایش سربرگ' : 'خلوت‌سازی'"
                x-bind:title="headerDeclutter ? 'نمایش سربرگ' : 'پنهان‌کردن سربرگ'"
                x-bind:class="{ 'mx-auto opacity-0': headerDeclutter }" class="max-md:!hidden [&_span]:rotate-90"/>

        <x-ui.buttons.form wire:key="project-header-maximize" variant="tonal" size="sm-icon" x-on:click="toggleMaximize()"
                x-bind:title="max ? 'کوچک کردن' : 'بزرگ کردن'" x-bind:aria-label="max ? 'کوچک کردن' : 'بزرگ کردن'"
                x-bind:class="max ? 'flex !bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'max-md:!hidden'">
            <span class="material-symbols-rounded text-[18px] leading-none" aria-hidden="true" x-text="max ? 'close_fullscreen' : 'open_in_full'"></span>
        </x-ui.buttons.form>

        <div x-data="{ open: false, pos: {} }" class="flex items-center md:hidden">
            <x-ui.buttons.form variant="tonal" size="sm-icon" icon="apps" x-ref="kebabTrigger"
                    x-on:click="pos = $refs.kebabTrigger.getBoundingClientRect().toJSON(); open = !open"
                    aria-label="ابزارهای بیشتر" title="ابزارهای بیشتر"/>
            <template x-teleport="body">
                <div x-show="open"
                     x-cloak
                     dir="rtl"
                     x-on:click.away="if (!$refs.kebabTrigger?.contains($event.target)) open = false"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     :style="{ position: 'fixed', top: (pos.bottom + 8) + 'px', left: pos.left + 'px' }"
                     class="p-1.5 rounded-xl z-[100] bg-[var(--md-sys-color-surface)] border border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_35%,transparent)] shadow-[0_12px_48px_color-mix(in_srgb,var(--md-sys-color-shadow)_18%,transparent)]"
                     role="menu"
                     aria-label="ابزارهای بیشتر">
                    <x-ui.modals.menu-row wire:key="project-kebab-pattern" x-show="$wire.activeTab === 'teamChat'" icon="texture" label="پیش زمینه چت"
                            click="open = false; $dispatch('open-pattern', { bottom: $refs.kebabTrigger.getBoundingClientRect().bottom, left: $refs.kebabTrigger.getBoundingClientRect().left })"/>
                    <x-ui.modals.menu-row wire:key="project-kebab-maximize" icon="open_in_full" label="بزرگ کردن"
                            icon-expr="max ? 'close_fullscreen' : 'open_in_full'" label-expr="max ? 'کوچک کردن' : 'بزرگ کردن'"
                            click="open = false; toggleMaximize()"/>
                    @if($isOwner)
                        <x-ui.modals.menu-row wire:key="project-kebab-edit" icon="edit" label="ویرایش پروژه" click="open = false; $wire.openEdit()"/>
                        <x-ui.modals.menu-row wire:key="project-kebab-archive" :icon="$project->archived_at ? 'unarchive' : 'archive'" :label="$project->archived_at ? 'خروج از آرشیو' : 'آرشیو پروژه'" click="open = false; $wire.toggleArchive()"/>
                        <x-ui.modals.menu-row wire:key="project-kebab-clone" icon="content_copy" label="تکثیر پروژه" click="open = false; $wire.openCreateLike()"/>
                    @endif
                    <button type="button"
                            wire:key="project-kebab-declutter"
                            x-on:click="open = false; toggleHeaderDeclutter()"
                            class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs font-medium hover:bg-[var(--md-sys-color-surface-container-high)]/50">
                        <span class="material-symbols-rounded text-[16px] rotate-90">unfold_less</span>
                        <span>خلوت‌سازی</span>
                    </button>
                </div>
            </template>
        </div>
    </div>
</div>
