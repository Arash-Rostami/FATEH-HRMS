@php($summary = $this->reportSummary)
@php($activeWorkflowCount = $this->activeWorkflowCount)
@php($data = $this->reportData)
@php($options = $this->reportFilterOptions)
@php($schemeProgress = $this->reportSchemeProgress)
@php($attachments = $this->reportAttachments)
@php($anyFilter = $this->reportIsFiltered)
@php($groupedReportRows = $projectPresenter->groupedReportRows($data['rows']))
@php($thClass = $projectPresenter::TABLE_TH_CLASS)
@php($tdClass = $projectPresenter::TABLE_TD_CLASS)

<div class="flex flex-col gap-4" wire:key="report-{{ $activeProjectId }}" @project-report-refresh.window="$wire.refreshReport()">
    <x-ui.tools-panel wire:key="project-report-tools" class="!overflow-visible [&>div:first-child]:inset-x-4" :hint="($anyFilter ? 'فیلتر فعال · ' : '') . convertToPersian((int) floor($summary['percent'] ?? 0)) . '٪ انجام‌شده' . (($summary['overdue'] ?? 0) > 0 ? ' · ' . convertToPersian((int) $summary['overdue']) . ' سررسید گذشته' : '')">
        @include('livewire.dashboard.project.report.summary', ['summary' => $summary, 'statusCounts' => $this->reportStatusCounts, 'activeWorkflowCount' => $activeWorkflowCount])
        @include('livewire.dashboard.project.report.filters', ['options' => $options])
        @include('livewire.dashboard.project.report.attachments', ['attachments' => $attachments, 'dmsPresenter' => $dmsPresenter])
    </x-ui.tools-panel>
    @include('livewire.dashboard.project.report.scheme-progress', ['schemeProgress' => $schemeProgress])

    <x-ui.table x-data="{ expanded: null }" @keydown.escape.window="expanded = null" wire:loading.class="opacity-60 pointer-events-none"
                tableClass="min-w-full w-full border-separate border-spacing-0 text-sm whitespace-nowrap lg:whitespace-normal">
        <x-slot:head>
            <tr>
                <th scope="col" class="{{ $thClass }} first:rounded-tr-2xl"></th>
                <th scope="col" class="{{ $thClass }}">عنوان</th>
                <th scope="col" class="{{ $thClass }} hidden lg:table-cell">بخش سازمانی</th>
                <th scope="col" class="{{ $thClass }} hidden md:table-cell">مسئول</th>
                <th scope="col" class="{{ $thClass }}">وضعیت</th>
                @include('livewire.dashboard.project.report.sort-th', ['field' => 'priority', 'label' => 'اولویت'])
                @include('livewire.dashboard.project.report.sort-th', ['field' => 'deadline', 'label' => 'مهلت'])
                @include('livewire.dashboard.project.report.sort-th', ['field' => 'last_activity_at', 'label' => 'آخرین فعالیت'])
                <th scope="col" class="{{ $thClass }} hidden md:table-cell">پیشرفت</th>
                <th scope="col" class="{{ $thClass }} !text-center last:rounded-tl-2xl">شاخص‌ها</th>
            </tr>
        </x-slot:head>
                    @forelse($groupedReportRows as $deptKey => $rowsInGroup)
                    <tr wire:key="report-group-{{ $deptKey }}" class="bg-[var(--md-sys-color-surface-container-high)]">
                        <td colspan="10" class="border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-2 text-[11px] font-bold text-[var(--md-sys-color-on-surface-variant)]">
                            {{ $deptKey === '' ? 'بدون بخش سازمانی' : ($rowsInGroup->first()['department_label'] ?? $deptKey) }}
                            <span class="opacity-60 font-normal">({{ convertToPersian($rowsInGroup->count()) }})</span>
                        </td>
                    </tr>
                    @foreach($rowsInGroup as $row)
                        @php($rf = $projectPresenter->reportRowFlag($row))
                        <tr wire:key="report-row-{{ $row['id'] }}" @click="expanded = (expanded === {{ $row['id'] }} ? null : {{ $row['id'] }})" :class="{ 'bg-[var(--md-sys-color-primary)]/[0.06]': expanded === {{ $row['id'] }} }" class="hover:bg-[var(--md-sys-color-primary)]/[0.03] transition-colors cursor-pointer">
                            <td class="{{ $tdClass }}">
                                <button type="button" tabindex="0" @click.stop="expanded = (expanded === {{ $row['id'] }} ? null : {{ $row['id'] }})" @keydown.enter.prevent="expanded = (expanded === {{ $row['id'] }} ? null : {{ $row['id'] }})" @keydown.space.prevent="expanded = (expanded === {{ $row['id'] }} ? null : {{ $row['id'] }})" :aria-expanded="expanded === {{ $row['id'] }}" class="flex items-center justify-center w-6 h-6 rounded-lg hover:bg-[var(--md-sys-color-primary-container)]/40 transition-colors">
                                    <span class="material-symbols-rounded text-[18px] text-[var(--md-sys-color-on-surface-variant)] transition-transform duration-200" :class="expanded === {{ $row['id'] }} ? 'rotate-90' : ''">chevron_left</span>
                                </button>
                            </td>
                            <td class="{{ $tdClass }}">
                                <div class="flex items-center gap-1">
                                    <a href="{{ route('tasks', ['open' => $row['id']]) }}" wire:navigate dir="auto" @click.stop class="hover:text-[var(--md-sys-color-primary)] hover:underline transition-colors">{{ superClean($row['title']) }}</a>
                                    <x-ui.buttons.copy :text="route('tasks', ['open' => $row['id']])" message="لینک وظیفه کپی شد" @click.stop x-show="!$store.focus.hideTools" x-cloak class="!w-6 !h-6 !p-0"/>
                                </div>
                            </td>
                            <td class="{{ $tdClass }} hidden lg:table-cell">{{ $row['department_label'] ?? '—' }}</td>
                            <td class="{{ $tdClass }} hidden md:table-cell">{{ $row['assignee_name'] ?? '—' }}</td>
                            <td class="{{ $tdClass }}"><x-ui.decor.status-pill :state="$presenter->columnState($row['status'])" :icon="$presenter->columnState($row['status'])['tabIcon'] ?? null"/></td>
                            <td class="{{ $tdClass }}">
                                @php($chip = $presenter->priorityChip($row['priority'] ?? null))
                                @if($chip)
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $chip['class'] }}">
                                        <span class="material-symbols-rounded text-[12px] {{ $chip['isUrgent'] ? 'font-fill' : '' }}">flag</span>
                                        <span class="{{ $chip['isUrgent'] ? 'animate-alert-soft' : '' }}">{{ $chip['label'] }}</span>
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="{{ $tdClass }}">
                                @if($row['deadline'])
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $rf['deadlineClass'] }}"
                                        title="{{ $row['deadline_formatted'] ?? '' }}">
                                        <span class="material-symbols-rounded text-[11px]">{{ $rf['deadlineIcon'] }}</span>
                                        <span>{{ $rf['deadlineText'] }}</span>
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="{{ $tdClass }} hidden md:table-cell">{{ $rf['lastActivityText'] }}</td>
                            <td class="{{ $tdClass }} hidden md:table-cell">
                                <x-ui.decor.progress-ring :percent="$row['progress_percent']" :size="30" :stroke="4" :color="$rf['ringColor']"/>
                            </td>
                            <td class="{{ $tdClass }}">
                                <div class="flex items-center justify-center gap-2 text-[14px]">
                                    @if($rf['replies'] > 0)
                                        <span class="inline-flex items-center gap-0.5 text-[var(--tool-sapphire-text)]" title="{{ $rf['replies'] }} پاسخ">
                                            <span class="material-symbols-rounded text-[14px]">forum</span>
                                            <span class="text-[12px]">{{ $rf['repliesText'] }}</span>
                                        </span>
                                    @endif
                                    @if($rf['attachments'] > 0)
                                        <span class="inline-flex items-center gap-0.5 text-[var(--tool-gold-text)]" title="{{ $rf['attachments'] }} فایل">
                                            <span class="material-symbols-rounded text-[14px]">attach_file</span>
                                            <span class="text-[12px]">{{ $rf['attachmentsText'] }}</span>
                                        </span>
                                    @endif
                                    @if($rf['checkTotal'] > 0)
                                        <span class="inline-flex items-center gap-0.5 text-[var(--md-sys-color-on-surface-variant)]" title="چک‌لیست: {{ $rf['checkDone'] }} از {{ $rf['checkTotal'] }}">
                                            <span class="material-symbols-rounded text-[14px] @if($rf['checkComplete']) text-[var(--md-sys-color-tertiary)] @endif">task_alt</span>
                                            <span class="text-[12px]">{{ $rf['checkText'] }}</span>
                                        </span>
                                    @endif
                                    @if($rf['dotClass'])
                                        <span class="inline-flex h-1.5 w-1.5 rounded-full {{ $rf['dotClass'] }}" title="{{ $rf['urgencyLabel'] }}"></span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <tr wire:key="report-detail-{{ $row['id'] }}" x-show="expanded === {{ $row['id'] }}" x-cloak x-transition class="bg-[var(--md-sys-color-surface-container-highest)]">
                            <td colspan="10" class="border-b border-[var(--md-sys-color-outline-variant)] p-0">
                                <div class="px-4 md:px-6 py-5 animate-bubble-in">
                                    @include('livewire.dashboard.project.report.detail', ['row' => $row])
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @empty
                        @if($anyFilter)
                            <tr wire:key="report-empty-filtered"><td colspan="10" class="px-4 md:px-6 py-12">
                                <x-ui.empty icon="filter_alt_off" title="نتیجه‌ای یافت نشد" variant="list" description="با فیلتر فعلی نتیجه‌ای پیدا نشد. فیلترها را پاک کنید"/>
                                <div class="flex justify-center mt-3">
                                    <x-ui.buttons.form wire:click="clearReportFilters" variant="tonal" icon="filter_alt_off">پاک کردن فیلترها</x-ui.buttons.form>
                                </div>
                            </td></tr>
                        @else
                            <tr wire:key="report-empty-none"><td colspan="10" class="px-4 md:px-6 py-12">
                                <x-ui.empty icon="inbox" title="وظیفه‌ای یافت نشد" variant="list" description="هنوز هیچ وظیفه‌ای برای این پروژه ثبت نشده است"/>
                            </td></tr>
                        @endif
                    @endforelse
    </x-ui.table>

    @if($data['hasMore'])
        <x-ui.buttons.load-more page wire:key="project-report-load-more" action="loadMoreReport" />
    @endif
</div>
