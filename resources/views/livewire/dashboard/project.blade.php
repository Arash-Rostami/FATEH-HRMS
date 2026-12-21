@use('App\Services\Menu\BadgeLegendCatalog')
<div dir="rtl" x-data="project()"
     x-on:keydown.escape.window="onEscape($event)"
     x-on:project-open-task.window="$wire.openProjectTask($event.detail.taskId)"
     x-on:project-open-task-create.window="$wire.openCreateModal()"
     x-on:project-duplicate-task.window="$wire.duplicateTask($event.detail.taskId)"
     x-on:project-switch-tab.window="$wire.switchTab($event.detail.tab)"
     class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden animate-fade-page"
    >

    <div class="max-w-[88rem] shell-full mx-auto page-wrapper h-full flex flex-col">
        <div class="contents" data-declutter-title>
        <x-ui.title icon="workspaces" title="پروژه‌ها" :count="$this->myProjectsTotal" countLabel="پروژه">
            <x-slot:actions>
                <x-ui.buttons.module-links :tabs="[
                    ['id' => 'tasks', 'icon' => 'dashboard', 'label' => 'برد وظایف', 'condition' => !tenantOff('taskboard'), 'route' => route('tasks')],
                    ['id' => 'tasksheet', 'icon' => 'assignment_turned_in', 'label' => 'تسک‌شیت', 'condition' => !tenantOff('tasksheet'), 'route' => route('tasksheet')],
                ]"/>
                <x-ui.buttons.title-more guide="projects">
                    <x-slot:actions>
                        <x-ui.buttons.chat-scale/>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="notifications"
                            @click="$dispatch('open-modal', { name: 'project-badge-legend' })"
                            title="راهنمای نشانگر اعلان" aria-label="راهنمای نشانگر اعلان"/>
                        <x-ui.buttons.form variant="tonal" size="sm-icon" icon="help"
                            @click="$dispatch('open-modal', { name: 'project-legend' })"
                            title="راهنمای پروژه‌ها" aria-label="راهنمای پروژه‌ها"/>
                    </x-slot:actions>
                    <x-slot:menu>
                        <div class="px-2 pt-1.5 pb-1" x-on:click.stop>
                            <p class="mb-1 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)]">اندازهٔ آیکون‌ها و دکمه‌ها</p>
                            <x-ui.buttons.chat-scale spread/>
                        </div>
                        <x-ui.modals.menu-row icon="notifications" label="راهنمای نشانگر اعلان" click="open = false; $dispatch('open-modal', { name: 'project-badge-legend' })"/>
                        <x-ui.modals.menu-row icon="help" label="راهنمای پروژه‌ها" click="open = false; $dispatch('open-modal', { name: 'project-legend' })"/>
                    </x-slot:menu>
                </x-ui.buttons.title-more>
            </x-slot:actions>
        </x-ui.title>
        </div>

        <x-dashboard.modal.badge-legend
            name="project-badge-legend"
            :items="[BadgeLegendCatalog::get('projects-controller'), BadgeLegendCatalog::get('projects-controller:edge')]"
        />

        <x-ui.modals.dialog name="project-legend" title="راهنمای پروژه‌ها">
            @include('livewire.dashboard.project.legend')
        </x-ui.modals.dialog>

        @include('components.dashboard.header.focus-chip')

        <x-ui.modals.max-backdrop/>

        <div class="chat-widget flex-1 min-h-0" :class="{ 'max-widget': max || maxLeaving, 'max-widget-leaving': maxLeaving }">

            @island(name: 'sidebar', always: true)
                @include('livewire.dashboard.project.sidebar')
            @endisland

            @island(name: 'workspace', always: true)
                <main class="flex-1 flex flex-col overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.2,0,0,1)] relative bg-[var(--md-sys-color-background)] md:flex"
                      :class="{ 'hidden': !mobileShowChat }" x-layer.mobile="mobileShowChat" x-layer-close="backToList()">
                    <div wire:ignore x-show="openingProject" x-cloak x-transition.opacity
                         class="absolute inset-0 z-30 bg-[var(--md-sys-color-surface-container-lowest)]/50 flex items-center justify-center">
                        <x-ui.loaders.spin-badge text="در حال باز کردن پروژه..."/>
                    </div>
                    @if($this->activeProject)
                        <div wire:key="pane-active" class="contents">
                        <div class="relative z-20 flex-shrink-0 px-3 md:px-5 py-3 transition-all duration-300 bg-[var(--md-sys-color-surface)] shadow-sm"
                             :class="headerDeclutter ? 'h-0! py-0! overflow-hidden! shadow-none! pointer-events-none!' : ''">
                            @include('livewire.dashboard.project.header')
                        </div>
                        <x-ui.buttons.form wire:key="project-declutter-show" variant="tonal" size="sm-icon" icon="unfold_more" x-on:click="toggleHeaderDeclutter()" x-show="headerDeclutter" x-cloak
                                x-bind:aria-pressed="headerDeclutter"
                                x-bind:aria-label="headerDeclutter ? 'نمایش سربرگ' : 'خلوت‌سازی سربرگ'"
                                x-bind:title="headerDeclutter ? 'نمایش سربرگ' : 'پنهان‌کردن سربرگ'"
                                class="!absolute top-4 end-5 z-30 [&_span]:rotate-90"/>
                        <x-ui.modals.maximize-button wire:key="project-declutter-maximize" x-show="headerDeclutter" x-cloak class="absolute top-4 end-[3.75rem] z-30"/>
                        <x-ui.buttons.form wire:key="project-declutter-back" variant="tonal" size="sm-icon" icon="arrow_forward" x-on:click="innerWidth < 768 ? backToList() : closeProject()" x-show="headerDeclutter" x-cloak
                                aria-label="بازگشت به فهرست پروژه‌ها" title="بازگشت به فهرست پروژه‌ها"
                                class="!absolute top-4 start-5 z-30"/>

                        <div class="flex-1 min-h-0 flex flex-col overflow-hidden p-4 md:p-6">
                            <div @class(['relative flex items-center gap-1.5 sm:gap-2 mb-4 sm:mb-6 flex-shrink-0', 'max-md:pe-10' => $this->presenter->reservesActionSlot($activeTab)])
                                 x-bind:class="{ 'pt-10': headerDeclutter }">
                                <x-ui.buttons.tab-selector
                                    :active-tab="$activeTab"
                                    has-a11y
                                    fast-switch
                                    :warm-ms="150"
                                    class="!mb-0"
                                    :tabs="$this->presenter->tabItems($this->tabDirty)"
                                />

                                @if($activeTab === 'teamChat')
                                    <div wire:key="project-chat-tab-tools" class="flex items-center gap-1 md:ms-auto md:me-auto max-md:contents">
                                @if($this->activeChannel)
                                        <x-ui.buttons.form wire:key="project-open-channel" variant="tonal" size="sm-icon" icon="campaign"
                                           :href="route('channels', ['open' => $this->activeChannel->id])" wire:navigate
                                           title="باز کردن گروه پروژه" aria-label="باز کردن گروه پروژه"
                                           class="max-md:absolute max-md:top-1 max-md:end-0"
                                           x-bind:class="headerDeclutter ? 'max-md:!top-11' : ''"/>
                                    @endif
                                    <div x-show="!headerDeclutter" x-cloak class="contents">@include('livewire.dashboard.messaging.pattern-picker')</div>
                                    </div>
                                @endif

                                @if($activeTab === 'kanban')
                                    <x-ui.buttons.form wire:key="project-open-taskboard" variant="tonal" size="sm-icon" icon="dashboard"
                                       :href="route('tasks', array_filter(['project' => $this->activeProjectId, 'open' => $editingTaskId]))" wire:navigate
                                       title="برد کامل: بایگانی، واگذاری و حذف" aria-label="برد کامل: بایگانی، واگذاری و حذف"
                                       class="max-md:absolute max-md:top-1 max-md:end-0 md:ms-auto md:me-auto"
                                       x-bind:class="headerDeclutter ? 'max-md:!top-11' : ''"/>
                                @endif
                            </div>

                            <div @class(['flex-1 min-h-0 flex flex-col', 'hidden' => $activeTab !== 'teamChat'])>
                                <livewire:dashboard.project.team-chat wire:key="team-chat-{{ $activeProjectId }}" :active-project-id="$activeProjectId" :initial-active="$activeTab === 'teamChat'" />
                            </div>

                            @if(isset($this->tabs[$activeTab]))
                                <div id="project-tab-pane" wire:key="project-tab-pane" @scroll.passive="$store.activityReactionPicker.close()" class="no-anchor flex-1 min-h-0 overflow-y-auto overscroll-contain custom-scrollbar p-2 -m-2">
                                    <livewire:dynamic-component
                                        :component="$this->tabs[$activeTab]['component']"
                                        :wire:key="$this->tabs[$activeTab]['key']"
                                        :lazy="$this->tabs[$activeTab]['lazy']"
                                        :active-project-id="$activeProjectId"
                                    />
                                </div>
                            @endif
                        </div>
                        </div>
                    @else
                        <div wire:key="pane-empty" class="contents">
                            <x-ui.modals.maximize-button class="absolute top-3 left-3 z-20"/>
                            @component('livewire.dashboard.messaging.empty-state', [
                                'icon' => 'workspaces',
                                'title' => 'پروژه‌ای انتخاب نشده',
                                'subtitle' => 'یک پروژه از فهرست کنار انتخاب کنید یا پروژهٔ جدیدی بسازید',
                                'mobileIcon' => 'workspaces',
                                'mobileText' => 'یک پروژه انتخاب کنید',
                            ])
                                <x-ui.stats-strip :items="[
                                    ['icon' => 'workspaces', 'label' => 'پروژه‌ها', 'value' => $this->projectsSummary['total']],
                                    ['icon' => 'event_busy', 'label' => 'دارای تاخیر', 'value' => $this->projectsSummary['late']],
                                    ['icon' => 'mail', 'label' => 'دعوت‌ها', 'value' => count($this->pendingInviteProjects)],
                                ]"/>
                            @endcomponent
                        </div>
                    @endif
                </main>
            @endisland
        </div>
    </div>

    @include('livewire.dashboard.project.form')

    @include('livewire.dashboard.taskboard.form', ['presenter' => $taskBoardPresenter])
</div>
