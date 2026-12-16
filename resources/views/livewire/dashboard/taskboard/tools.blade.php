<div class="relative flex w-full flex-col gap-3">
    <x-ui.buttons.form wire:key="taskboard-tools-declutter" variant="tonal" size="sm-icon" icon="unfold_more" x-on:click="toggleHeaderDeclutter()" x-bind:aria-pressed="headerDeclutter"
                       aria-label="نمایش نوار ابزار" title="نمایش نوار ابزار"
                       x-show="headerDeclutter" x-cloak class="self-end [&_span]:rotate-90"/>

    <x-ui.tools-panel wire:key="taskboard-tools-panel" x-show="!headerDeclutter" x-cloak class="z-30 !overflow-visible [&>div:first-child]:inset-x-4" hintShort="برای جستجو و فیلتر، دکمه پایین را بزنید" hint="ابزارهای اولیه در همین بخش در دسترس هستند؛ برای جستجو، فیلترها و سایر امکانات، روی دکمه پایین صفحه کلیک کنید.">
        <div class="flex w-full flex-col gap-3">
            <div class="flex w-full items-center justify-end">
                    <x-ui.table.tools :maximize="false" class="!w-auto">
                        @if($viewMode === 'card')
                            <div wire:key="taskboard-tools-card" class="contents">
                                <x-ui.table.density-toggle/>

                                <x-ui.table.sort-popover :options="['created' => 'تاریخ ایجاد', 'updated' => 'آخرین به‌روزرسانی', 'deadline' => 'مهلت', 'priority' => 'اولویت', 'title' => 'عنوان']"
                                                         :sort="$sort" :sortDir="$sortDir" :isDefault="$sort === ''"/>

                                <x-ui.table.col-toggle :scope="'taskboard'" icon="dashboard_customize" title="نمایش و مخفی کردن بخش‌های کارت" heading="بخش‌های کارت" :columns="$presenter->cardFieldOptions()"/>
                            </div>
                        @elseif($viewMode === 'list')
                            <div wire:key="taskboard-tools-list" class="contents">
                                <x-ui.table.density-toggle/>

                                <x-ui.table.sort-popover :options="['created' => 'تاریخ ایجاد', 'updated' => 'آخرین به‌روزرسانی', 'deadline' => 'مهلت', 'priority' => 'اولویت', 'title' => 'عنوان']"
                                                         :sort="$sort" :sortDir="$sortDir" :isDefault="$sort === ''"/>

                                <x-ui.table.col-toggle scope="taskboard-list" :columns="['status' => 'وضعیت', 'priority' => 'اولویت', 'deadline' => 'مهلت', 'checklist' => 'چک‌لیست', 'people' => 'افراد']"/>
                            </div>
                        @endif

                        <x-ui.forms.date-span-popover :active="$this->dateSpanActive()" :currentBasis="$dateBasis"/>

                        <span aria-hidden="true" class="mx-1 h-4 w-px shrink-0 bg-[var(--md-sys-color-outline-variant)]/40 max-sm:hidden"></span>

                        @if($viewMode !== 'timeline')
                            <x-ui.buttons.form wire:key="taskboard-tools-selection" variant="ghost" size="sm-icon" :icon="$selectionMode ? 'close' : 'checklist'"
                                               wire:click="toggleSelectionMode" title="انتخاب گروهی" aria-label="انتخاب گروهی" aria-pressed="{{ $selectionMode ? 'true' : 'false' }}"
                                               class="{{ $selectionMode ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : '' }}">
                                @if($selectionMode)
                                    <span wire:key="taskboard-selection-count" class="absolute -top-1.5 -left-1.5 rounded-lg bg-[var(--md-sys-color-tertiary)] px-2 py-0.5 text-[10px] font-bold whitespace-nowrap text-[var(--md-sys-color-on-tertiary)]">{{ convertToPersian(count($selectedTasks ?? [])) }}</span>
                                @endif
                            </x-ui.buttons.form>
                        @endif

                        <x-ui.buttons.form wire:key="taskboard-tools-export" variant="ghost" size="sm-icon" icon="download" wire:click="exportTasks" loading="exportTasks"
                                           title="خروجی اکسل همهٔ وظایف من" aria-label="خروجی اکسل همهٔ وظایف من"/>

                        <span aria-hidden="true" class="mx-1 h-4 w-px shrink-0 bg-[var(--md-sys-color-outline-variant)]/40 max-sm:hidden"></span>

                        <x-ui.buttons.form wire:key="taskboard-tools-mine" variant="ghost" size="sm-icon" :icon="$this->isMyTasks ? 'person' : 'assignment_ind'"
                                           wire:click="switchTab('{{ $this->isMyTasks ? 'assigned-tasks' : 'my-tasks' }}')"
                                           :title="$this->isMyTasks ? 'نمایش وظایف محول‌شده' : 'نمایش وظایف من'" :aria-label="$this->isMyTasks ? 'نمایش وظایف محول‌شده' : 'نمایش وظایف من'"
                                           class="{{ $this->isMyTasks ? '' : '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' }}"/>

                        @include('livewire.dashboard.taskboard.today')

                        <x-ui.buttons.form wire:key="taskboard-tools-tasksheet" variant="ghost" size="sm-icon" icon="assignment_turned_in" :href="route('tasksheet')" wire:navigate
                                           title="تسک‌شیت" aria-label="تسک‌شیت"/>

                        @if(in_array($viewMode, ['card', 'list', 'table'], true))
                            <x-ui.buttons.form wire:key="taskboard-tools-pin" variant="ghost" size="sm-icon" icon="push_pin" @click="toggleFavoritesOnly()" ::aria-pressed="showFavoritesOnly"
                                               title="فقط وظایف سنجاق‌شده" ::title="showFavoritesOnly ? 'نمایش همهٔ وظایف' : 'فقط وظایف سنجاق‌شده'" ::aria-label="showFavoritesOnly ? 'نمایش همهٔ وظایف' : 'فقط وظایف سنجاق‌شده'"
                                               ::class="showFavoritesOnly ? '!bg-[var(--md-sys-color-primary)] !text-[var(--md-sys-color-on-primary)]' : ''"/>
                        @endif
                    </x-ui.table.tools>
            </div>

            <x-ui.forms.filters placeholder="جستجو در وظایف..." searchModel="search"
                                activeCondition="this.$wire.get('activeFilterCount') > 0"
                                clearAction="this.$wire.call('clearFilters'); this.$wire.set('search', '')">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 px-1 py-2">
                    <div class="min-w-0">
                        <x-ui.forms.select
                            label="مهلت"
                            name="deadlineFilter"
                            wire:model.live="deadlineFilter"
                            icon="schedule"
                        >
                            @php($deadlineOptions = $presenter->deadlineFilterOptions($this->deadlineFilterCounts))

                            <option value="">همه مهلت‌ها</option>

                            @foreach($deadlineOptions as $opt)
                                <option value="{{ $opt['value'] }}">
                                    {{ $opt['label'] }}@if($opt['count'] > 0) ({{ convertToPersian($opt['count']) }})@endif
                                </option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>

                    @unless(tenantOff('projects'))
                    <div class="min-w-0">
                        <x-ui.forms.select
                            label="پروژه"
                            name="projectFilter"
                            wire:model.live="projectFilter"
                            icon="workspaces"
                        >
                            <option value="">همه پروژه‌ها</option>

                            @foreach($this->projectOptions as $id => $name)
                                <option value="{{ $id }}">
                                    {{ $name }}
                                </option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>
                    @endunless

                    <div class="min-w-0">
                        <x-ui.forms.select
                            label="اولویت"
                            name="priorityFilter"
                            wire:model.live="priorityFilter"
                            icon="flag"
                        >
                            <option value="">همه اولویت‌ها</option>

                            @foreach(\App\Enums\TaskPriority::cases() as $p)
                                <option value="{{ $p->value }}">
                                    {{ $p->getLabel() }}
                                </option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>

                    <div class="min-w-0">
                        <x-ui.forms.select
                            label="مسئول پیگیری"
                            name="responsibleFilter"
                            wire:model.live="responsibleFilter"
                            icon="support_agent"
                        >
                            <option value="">همهٔ مسئولان پیگیری</option>

                            @foreach($staffMembers as $staff)
                                <option value="{{ $staff['id'] }}">
                                    {{ $staff['full_name'] }}
                                </option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>

                    <div class="min-w-0">
                        <x-ui.forms.select
                            label="بخش سازمانی"
                            name="departmentFilter"
                            wire:model.live="departmentFilter"
                            icon="corporate_fare"
                        >
                            <option value="">همهٔ بخش‌های سازمانی</option>

                            @foreach($departmentOptions as $code => $label)
                                <option value="{{ $code }}">
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-ui.forms.select>
                    </div>

                    @if(count($this->assigneeOptions))
                        <div wire:key="taskboard-filter-assignee" class="min-w-0">
                            <x-ui.forms.select
                                label="مسئول انجام"
                                name="assigneeFilter"
                                wire:model.live="assigneeFilter"
                                icon="assignment_ind"
                            >
                                <option value="">همه مسئول‌ها</option>

                                @foreach($this->assigneeOptions as $id => $name)
                                    <option value="{{ $id }}">
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                    @endif

                    @if(count($this->schemeOptions))
                        <div wire:key="taskboard-filter-scheme" class="min-w-0">
                            <x-ui.forms.select
                                label="طرح"
                                name="schemeFilter"
                                wire:model.live="schemeFilter"
                                icon="schema"
                            >
                                <option value="">همه طرح‌ها</option>

                                @foreach($this->schemeOptions as $scheme)
                                    <option value="{{ $scheme }}">
                                        {{ $scheme }}
                                    </option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                    @endif

                    @if(count($this->unitOptions))
                        <div wire:key="taskboard-filter-unit" class="min-w-0">
                            <x-ui.forms.select
                                label="واحد"
                                name="unitFilter"
                                wire:model.live="unitFilter"
                                icon="account_tree"
                            >
                                <option value="">همه واحدها</option>

                                @foreach($this->unitOptions as $unit)
                                    <option value="{{ $unit }}">
                                        {{ $unit }}
                                    </option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                    @endif

                    @if(count($this->sectionOptions))
                        <div wire:key="taskboard-filter-section" class="min-w-0">
                            <x-ui.forms.select
                                label="بخش"
                                name="sectionFilter"
                                wire:model.live="sectionFilter"
                                icon="segment"
                            >
                                <option value="">همه بخش‌ها</option>

                                @foreach($this->sectionOptions as $section)
                                    <option value="{{ $section }}">
                                        {{ $section }}
                                    </option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                    @endif

                    @if(count($this->actionSourceDomainOptions))
                        <div wire:key="taskboard-filter-source-domain" class="min-w-0">
                            <x-ui.forms.select
                                label="دستهٔ منبع درخواست"
                                name="actionSourceDomainFilter"
                                wire:model.live="actionSourceDomainFilter"
                                icon="hub"
                            >
                                <option value="">همه حوزه‌ها</option>

                                @foreach($this->actionSourceDomainOptions as $domain)
                                    <option value="{{ $domain }}">
                                        {{ $domain }}
                                    </option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                    @endif

                    @if(count($this->actionSourceOptions))
                        <div wire:key="taskboard-filter-source" class="min-w-0">
                            <x-ui.forms.select
                                label="منبع درخواست"
                                name="actionSourceFilter"
                                wire:model.live="actionSourceFilter"
                                icon="input"
                            >
                                <option value="">همه منابع</option>

                                @foreach($this->actionSourceOptions as $source)
                                    <option value="{{ $source }}">
                                        {{ $source }}
                                    </option>
                                @endforeach
                            </x-ui.forms.select>
                        </div>
                    @endif

                    @if(count($this->labelOptions))
                        <div wire:key="taskboard-filter-labels" class="min-w-0 sm:col-span-2">
                            <x-dashboard.member-picker model="labelFilter" live size="sm" :search="false" :collapsed="false" listLabel="برچسب‌ها" noResult="برچسبی یافت نشد" icon="sell" :avatars="false" height="max-h-44"
                                                       :candidates="collect($this->labelOptions)->map(fn ($label) => ['id' => $label, 'name' => $label])->all()"/>
                        </div>
                    @endif
                </div>
            </x-ui.forms.filters>
        </div>
    </x-ui.tools-panel>

    <div
        x-show="!swipeHintDismissed && $wire.viewMode === 'card'"
        x-cloak
        @click="dismissSwipeHint()"
        role="button"
        aria-label="بستن راهنما"
        class="mx-auto flex w-max cursor-pointer items-center gap-2 rounded-lg bg-[var(--md-sys-color-surface-container-highest)] px-2.5 py-1 text-[11px] font-medium text-[var(--md-sys-color-on-surface-variant)] md:hidden"
    >
        <span class="material-symbols-rounded text-[14px]">
            chevron_right
        </span>

        <span>
            برای دیدن سایر ستون‌ها بکشید
        </span>

        <span class="material-symbols-rounded text-[14px]">
            chevron_left
        </span>
    </div>
</div>
