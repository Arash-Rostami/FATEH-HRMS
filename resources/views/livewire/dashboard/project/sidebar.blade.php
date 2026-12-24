@use('App\Models\Project')
<aside class="chat-scale flex-shrink-0 flex flex-col overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.2,0,0,1)] md:flex w-full md:w-[320px] lg:w-[360px] bg-[var(--md-sys-color-surface)] border-l border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]"
       :class="{ 'hidden': mobileShowChat, 'sb-collapsed': sbCollapsed, 'animate-sidebar-slide': sbSlide }"
       aria-label="لیست پروژه‌ها">

    <div class="flex-shrink-0 px-4 pt-4 pb-3">
        <div class="sb-head flex items-center justify-between">
            <div class="sb-fade flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]">
                    <span class="material-symbols-rounded text-[18px] font-fill">workspaces</span>
                </div>
                <div>
                    <h1 class="text-sm font-semibold tracking-tight text-[var(--md-sys-color-on-surface)]">پروژه‌ها</h1>
                    <p class="text-[10px] text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_60%,transparent)]">فضای‌کاری تیمی</p>
                </div>
                @if(count($this->pendingInviteProjects))
                    <span class="flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-lg text-[10px] font-bold bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]" title="دعوت‌های در انتظار پاسخ">
                        {{ convertToPersian(count($this->pendingInviteProjects)) }}
                    </span>
                @endif
            </div>
            <div class="sb-cluster ms-auto flex items-center gap-1.5">
                @include('livewire.dashboard.messaging.sidebar-toggle', ['margin' => 'ms-0'])
                <x-ui.modals.maximize-button size="rail" class="sb-fade md:hidden"/>
                @if(count($this->myProjects['rows']))
                    <button type="button"
                            x-on:click="$store.sound.toggleAll('project')"
                            :aria-pressed="$store.sound.isAllMuted('project')"
                            :aria-label="$store.sound.isAllMuted('project') ? 'باصدا کردن همه پروژه‌ها' : 'بی‌صدا کردن همه پروژه‌ها'"
                            :title="$store.sound.isAllMuted('project') ? 'باصدا کردن همه پروژه‌ها' : 'بی‌صدا کردن همه پروژه‌ها'"
                            class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] active:scale-90"
                            :class="$store.sound.isAllMuted('project') ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'hover:brightness-95'">
                        <span class="material-symbols-rounded text-[14px]" x-text="$store.sound.isAllMuted('project') ? 'volume_off' : 'volume_up'"></span>
                    </button>
                @endif
                <button type="button" x-show="$store.push.supported" x-cloak
                        x-on:click="$store.push.toggle('project')"
                        :aria-pressed="$store.push.isEnabled('project')"
                        :aria-label="$store.push.isEnabled('project') ? 'غیرفعال کردن اعلان مرورگر' : 'فعال کردن اعلان مرورگر'"
                        :title="$store.push.isEnabled('project') ? 'خاموش‌کردن اعلان مرورگر' : 'روشن‌کردن اعلان مرورگر'"
                        class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] active:scale-90"
                        :class="$store.push.isEnabled('project') ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : 'hover:brightness-95'">
                    <span class="material-symbols-rounded text-[14px]"
                          x-text="$store.push.isEnabled('project') ? 'notifications_active' : 'notifications_off'"></span>
                </button>
                <button type="button" x-on:click="$wire.openCreate()" title="ایجاد پروژه جدید" aria-label="ایجاد پروژه جدید"
                        class="sb-fade w-6 h-6 rounded-lg flex items-center justify-center transition-all bg-[var(--md-sys-color-surface-variant)] text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-primary)] hover:text-[var(--md-sys-color-on-primary)] active:scale-90">
                    <span class="material-symbols-rounded text-[14px]">add</span>
                </button>
            </div>
        </div>

        <div class="sb-fold mt-3">
            <x-ui.forms.search-field model="search" name="search" id="search"
                                     placeholder="جستجوی پروژه..." aria-label="جستجوی پروژه" overlay-title="جستجوی پروژه"
                                     show-label />
        </div>
    </div>

    <div class="h-px mx-4 flex-shrink-0 bg-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_30%,transparent)]"></div>

    <div class="sb-fold flex-shrink-0 px-4 pt-2.5 pb-2 flex items-center gap-1.5" role="tablist" aria-label="فیلتر پروژه‌ها">
        @foreach(['all' => 'همه', 'done' => 'انجام‌شده', 'archived' => 'آرشیو'] as $value => $label)
            <x-ui.buttons.form size="sm" variant="none" wire:key="project-sidebar-filter-{{ $value }}" role="tab"
                wire:click="$set('listFilter', '{{ $value }}')" wire:loading.attr="disabled" wire:target="listFilter"
                :aria-selected="$listFilter === $value ? 'true' : 'false'"
                :class="$listFilter === $value ? 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]' : 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-variant)]'">{{ $label }}</x-ui.buttons.form>
        @endforeach
    </div>

    <div class="flex flex-col overflow-y-auto py-1 contact-scrollbar" role="listbox" aria-label="فهرست پروژه‌ها">
        @forelse($this->myProjects['rows'] as $project)
            <div wire:key="project-row-{{ $project['id'] }}" x-data="{ tagOpen: false }"
                    x-on:click="selectProject({{ $project['id'] }})"
                    x-on:keydown.enter.prevent="selectProject({{ $project['id'] }})"
                    x-on:keydown.space.prevent="selectProject({{ $project['id'] }})"
                    data-rf="project-{{ $project['id'] }}" :title="sbCollapsed ? @js($project['name']) : null"
                    role="option" tabindex="0" aria-selected="{{ $activeProjectId === $project['id'] ? 'true' : 'false' }}"
                    :style="{ order: $store.pinned.isPinned({{ $project['id'] }}, 'project') ? -1 : 0 }"
                    @class([
                        'sb-row group ripple-effect relative isolate w-full shrink-0 flex items-center gap-3 px-4 py-2.5 text-right transition-all duration-200 cursor-pointer rounded-md',
                        'bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_40%,transparent)] border-r-2 border-[var(--md-sys-color-primary)] rounded-r-none' => $activeProjectId === $project['id'],
                        'hover:bg-[var(--md-sys-color-surface-variant)]' => $activeProjectId !== $project['id'],
                    ])>

                <x-ui.row-actions :id="$project['id']" scope="project" pin-noun="پروژه" mute-noun="پروژه" :for="(new Project)->forceFill(['id' => $project['id']])"/>

                @php($badge = $this->presenter->badgeColors($project['id']))
                <span class="relative flex-shrink-0">
                    <span class="w-10 h-10 rounded-[28%] flex items-center justify-center text-sm font-bold select-none {{ $badge['bg'] }} {{ $badge['text'] }}">{{ mb_substr($project['name'], 0, 1) }}</span>
                    @if($project['pending'])
                        <span class="absolute -top-0.5 -left-0.5 w-2 h-2 rounded-full bg-[var(--md-sys-color-error)] ring-2 ring-[var(--md-sys-color-surface)]" title="دعوت در انتظار"></span>
                    @endif
                </span>

                <div class="sb-fade flex flex-col gap-0.5 flex-1 min-w-0">
                    <span @class([
                            'truncate text-[13px] leading-tight',
                            'font-bold text-[var(--md-sys-color-on-surface)]' => $activeProjectId === $project['id'],
                            'font-medium text-[var(--md-sys-color-on-surface-variant)]' => $activeProjectId !== $project['id'],
                        ]) dir="auto">{{ $project['name'] }}</span>

                    <div class="flex items-center gap-1.5 justify-end">
                        <x-ui.decor.progress-ring :percent="$project['percent']" :size="18" :stroke="2" label="" class="shrink-0"
                            :color="$project['percent'] >= 100 ? 'var(--md-sys-color-tertiary)' : 'var(--md-sys-color-primary)'"/>
                        <span class="text-[10px] font-medium tabular-nums text-[color-mix(in_srgb,var(--md-sys-color-on-surface-variant)_70%,transparent)]">{{ convertToPersian((int) round($project['percent'])) }}٪</span>

                        @if($project['workflowCount'] > 0)
                            <span wire:key="project-workflow-badge-{{ $project['id'] }}"
                                  class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-lg bg-[color-mix(in_srgb,var(--md-sys-color-secondary)_14%,transparent)] text-[var(--md-sys-color-secondary)] text-[10px] font-bold tabular-nums shrink-0"
                                  title="{{ $project['workflowCount'] === 1 ? 'چرخهٔ کاری — مرحلهٔ '.convertToPersian($project['workflowStep']).' از '.convertToPersian($project['workflowTotal']) : convertToPersian($project['workflowCount']).' چرخهٔ کاری فعال' }}">
                                <span class="material-symbols-rounded text-[13px]">conversion_path</span>
                                {{ $project['workflowCount'] === 1 ? convertToPersian($project['workflowStep']).'/'.convertToPersian($project['workflowTotal']) : '×'.convertToPersian($project['workflowCount']) }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            @if($search !== '')
                <div wire:key="project-sidebar-empty-search" class="px-4 py-6">
                    <x-ui.empty icon="search_off" title="نتیجه‌ای یافت نشد" description="پروژه‌ای با این نام پیدا نشد" variant="search"/>
                </div>
            @elseif($listFilter === 'archived')
                <div wire:key="project-sidebar-empty-archive" class="px-4 py-6">
                    <x-ui.empty icon="archive" title="پروژه‌ای در آرشیو نیست" variant="list"/>
                </div>
            @elseif($listFilter === 'done')
                <div wire:key="project-sidebar-empty-done" class="px-4 py-6">
                    <x-ui.empty icon="task_alt" title="پروژهٔ انجام‌شده‌ای نیست" variant="list"/>
                </div>
            @else
                <div wire:key="project-sidebar-empty-none" class="px-4 py-6">
                    <x-ui.empty icon="workspaces" :title="$this->hasArchivedProjects ? 'پروژهٔ فعالی ندارید' : 'پروژه‌ای ندارید'" :description="$this->hasArchivedProjects ? 'پروژه‌های قبلی در آرشیو هستند' : 'با دکمهٔ بالا اولین پروژهٔ خود را بسازید'" variant="list"/>
                </div>
            @endif
        @endforelse

        @if($this->myProjects['hasMore'])
            <x-ui.buttons.load-more compact action="loadMoreProjects" class="sb-fold" wire:key="project-sidebar-load-more"/>
        @endif
    </div>
</aside>
