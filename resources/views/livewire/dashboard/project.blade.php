<div dir="rtl" x-data="project()"
     x-on:keydown.escape.window="onEscape($event)"
     x-on:project-open-task.window="$wire.openProjectTask($event.detail.taskId)"
     x-on:project-open-task-create.window="$wire.openCreateModal()"
     x-on:project-duplicate-task.window="$wire.duplicateTask($event.detail.taskId)"
     x-on:project-switch-tab.window="$wire.switchTab($event.detail.tab)"
     class="w-full h-[calc(100dvh-60px)] md:h-[max(640px,calc(100dvh-80px))] relative px-4 py-4 md:px-6 md:py-8 overflow-hidden animate-fade"
    >

    <div class="max-w-[88rem] mx-auto page-wrapper h-full flex flex-col">
        <x-ui.title icon="workspaces" title="پروژه‌ها" :count="$this->myProjectsTotal" countLabel="پروژه">
            <x-slot:actions>
                <x-ui.buttons.module-links :tabs="[
                    ['id' => 'tasks', 'icon' => 'dashboard', 'label' => 'برد وظایف', 'route' => route('tasks')],
                    ['id' => 'tasksheet', 'icon' => 'assignment_turned_in', 'label' => 'تسک‌شیت', 'route' => route('tasksheet'), 'blank' => true],
                ]"/>
                <x-ui.buttons.title-more guide="projects">
                    <x-slot:actions>
                        <x-ui.buttons.chat-scale/>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'project-badge-legend' })"
                            title="راهنمای نشانگر اعلان"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">notifications</span>
                        </button>
                        <button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'project-legend' })"
                            title="راهنمای پروژه‌ها"
                            class="flex items-center justify-center w-8 h-8 rounded-lg text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)] transition-colors"
                        >
                            <span class="material-symbols-rounded text-lg">help</span>
                        </button>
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

        <x-dashboard.modal.badge-legend
            name="project-badge-legend"
            :items="[\App\Services\Menu\BadgeLegendCatalog::get('projects-controller'), \App\Services\Menu\BadgeLegendCatalog::get('projects-controller:edge')]"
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
                      :class="{ 'hidden': !mobileShowChat }">
                    <div wire:ignore x-show="openingProject" x-cloak x-transition.opacity
                         class="absolute inset-0 z-30 bg-[var(--md-sys-color-surface-container-lowest)]/50 flex items-center justify-center">
                        <x-ui.loaders.spin-badge text="در حال باز کردن پروژه..."/>
                    </div>
                    @if($this->activeProject)
                        <div wire:key="pane-active" class="contents">
                        <div class="relative z-20 flex-shrink-0 border-b max-md:border-b-0! px-3 md:px-5 py-3 transition-all duration-300 bg-[color-mix(in_srgb,var(--md-sys-color-surface)_92%,transparent)] border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_60%,transparent)] shadow-[0_8px_32px_color-mix(in_srgb,var(--md-sys-color-primary)_15%,transparent)]"
                             :class="headerDeclutter ? 'h-0! py-0! overflow-hidden! border-b-0! shadow-none! pointer-events-none!' : ''">
                            @include('livewire.dashboard.project.header')
                        </div>
                        <button type="button" x-on:click="toggleHeaderDeclutter()" :aria-pressed="headerDeclutter"
                                :aria-label="headerDeclutter ? 'نمایش سربرگ' : 'خلوت‌سازی سربرگ'"
                                :title="headerDeclutter ? 'نمایش سربرگ' : 'پنهان‌کردن سربرگ'"
                                class="absolute top-4 end-5 z-30 h-8 w-8 items-center justify-center rounded-xl bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 ease-out active:scale-95"
                                :class="headerDeclutter ? 'flex' : 'hidden'">
                            <span class="material-symbols-rounded text-base rotate-90">unfold_more</span>
                        </button>
                        <button type="button" x-on:click="innerWidth < 768 ? backToList() : closeProject()" aria-label="بازگشت به فهرست پروژه‌ها" title="بازگشت به فهرست پروژه‌ها"
                                class="absolute top-4 start-5 z-30 h-8 w-8 items-center justify-center rounded-xl bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)] shadow-[0_4px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_40%,transparent)] transition-all duration-200 ease-out active:scale-95"
                                :class="headerDeclutter ? 'flex' : 'hidden'">
                            <span class="material-symbols-rounded text-base">arrow_forward</span>
                        </button>

                        @if($activeTab === 'teamChat' && $this->activeChannel)
                            <a wire:key="project-open-channel-float" href="{{ route('channels', ['open' => $this->activeChannel->id]) }}" target="_blank" rel="noopener noreferrer"
                               title="گروه پروژه در زبانهٔ تازه"
                               class="absolute top-4 start-15 z-30 items-center justify-center w-8 h-8 rounded-xl shadow-sm bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] hover:brightness-110 transition-colors"
                               :class="headerDeclutter ? 'flex md:hidden' : 'hidden'">
                                <span class="material-symbols-rounded text-base">open_in_new</span>
                            </a>
                        @endif

                        @if($activeTab === 'kanban')
                            <a wire:key="project-open-taskboard-float" href="{{ route('tasks', array_filter(['project' => $this->activeProjectId, 'open' => $editingTaskId])) }}" target="_blank" rel="noopener noreferrer"
                               title="برد کامل: بایگانی، واگذاری و حذف"
                               class="absolute top-4 start-15 z-30 items-center justify-center w-8 h-8 rounded-xl shadow-sm bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] hover:brightness-110 transition-colors"
                               :class="headerDeclutter ? 'flex md:hidden' : 'hidden'">
                                <span class="material-symbols-rounded text-base">open_in_new</span>
                            </a>
                        @endif

                        <div class="flex-1 min-h-0 flex flex-col overflow-hidden p-4 md:p-6">
                            <div class="relative flex items-center gap-1.5 sm:gap-2 mb-4 sm:mb-6 flex-shrink-0"
                                 x-bind:class="{ 'pt-10': headerDeclutter }">
                                <x-ui.buttons.tab-selector
                                    :active-tab="$activeTab"
                                    has-a11y
                                    fast-switch
                                    :warm-ms="150"
                                    class="!mb-0"
                                    :tabs="[
                                        ['id' => 'workflow', 'icon' => 'conversion_path', 'label' => 'چرخهٔ کاری'],
                                        ['id' => 'activity', 'icon' => 'timeline', 'label' => 'فعالیت‌ها و نظرات', 'description' => 'رویدادهای سیستمی وظایف به‌همراه نظرات باز؛ قابل مشاهده و مشارکت برای همهٔ اعضای پروژه', 'unread' => $this->tabDirty['activity'] ? 1 : 0],
                                        ['id' => 'teamChat', 'icon' => 'forum', 'label' => 'چت زندهٔ تیم', 'description' => 'برای هماهنگی، به همهٔ اعضای پروژه پیام بفرستید.', 'unread' => $this->tabDirty['teamChat'] ? 1 : 0],
                                        ['id' => 'projectCalendar', 'icon' => 'calendar_month', 'label' => 'تقویم', 'unread' => $this->tabDirty['projectCalendar'] ? 1 : 0],
                                        ['id' => 'kanban', 'icon' => 'view_kanban', 'label' => 'برد وظایف', 'unread' => ($this->tabDirty['kanban'] ?? false) ? 1 : 0],
                                        ['id' => 'report', 'icon' => 'summarize', 'label' => 'گزارش', 'unread' => ($this->tabDirty['report'] ?? false) ? 1 : 0],
                                        ['id' => 'analytics', 'icon' => 'monitoring', 'label' => 'تحلیل‌ها', 'unread' => ($this->tabDirty['analytics'] ?? false) ? 1 : 0],
                                    ]"
                                />

                                @if($activeTab === 'teamChat' && $this->activeChannel)
                                    <a wire:key="project-open-channel" href="{{ route('channels', ['open' => $this->activeChannel->id]) }}" target="_blank" rel="noopener noreferrer"
                                       title="گروه پروژه در زبانهٔ تازه"
                                       class="max-md:absolute max-md:top-1 max-md:end-0 md:ms-auto md:me-auto flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-xl shadow-sm bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] hover:brightness-110 transition-colors"
                                       :class="headerDeclutter ? 'max-md:hidden' : ''">
                                        <span class="material-symbols-rounded text-base">open_in_new</span>
                                    </a>
                                @endif

                                @if($activeTab === 'kanban')
                                    <a wire:key="project-open-taskboard" href="{{ route('tasks', array_filter(['project' => $this->activeProjectId, 'open' => $editingTaskId])) }}" target="_blank" rel="noopener noreferrer"
                                       title="برد کامل: بایگانی، واگذاری و حذف"
                                       class="max-md:absolute max-md:top-1 max-md:end-0 md:ms-auto md:me-auto flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-xl shadow-sm bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)] hover:brightness-110 transition-colors"
                                       :class="headerDeclutter ? 'max-md:hidden' : ''">
                                        <span class="material-symbols-rounded text-base">open_in_new</span>
                                    </a>
                                @endif
                            </div>

                            <div @class(['flex-1 min-h-0 flex flex-col', 'hidden' => $activeTab !== 'teamChat'])>
                                <livewire:dashboard.project.team-chat wire:key="team-chat-{{ $activeProjectId }}" :active-project-id="$activeProjectId" :initial-active="$activeTab === 'teamChat'" />
                            </div>

                            @if(isset($this->tabs[$activeTab]))
                                <div id="project-tab-pane" wire:key="project-tab-pane" @scroll.passive="$store.activityReactionPicker.close()" class="no-anchor flex-1 min-h-0 overflow-y-auto overscroll-contain custom-scrollbar">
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
                            <x-ui.empty icon="workspaces" title="پروژه‌ای انتخاب نشده" description="یک پروژه از فهرست کنار انتخاب کنید یا پروژهٔ جدیدی بسازید." fill/>
                        </div>
                    @endif
                </main>
            @endisland
        </div>
    </div>

    @include('livewire.dashboard.project.form')

    @include('livewire.dashboard.taskboard.form', ['presenter' => $taskBoardPresenter])
</div>
