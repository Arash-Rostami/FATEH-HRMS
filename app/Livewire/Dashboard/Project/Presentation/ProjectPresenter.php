<?php

namespace App\Livewire\Dashboard\Project\Presentation;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Workflow;
use App\Services\ProjectTask\TaskMetrics;
use App\Traits\Livewire\BuildsMessageGroups;
use App\Traits\Livewire\FormatsMeters;
use App\Traits\Livewire\RiskEscalationChip;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Js;
use Illuminate\Support\ViewErrorBag;
use Morilog\Jalali\Jalalian;
use Throwable;

class ProjectPresenter
{
    use BuildsMessageGroups;
    use FormatsMeters;
    use RiskEscalationChip;

    private const LIFECYCLE_LEGEND = [
        'start' => [
            'colorClass' => 'bg-[var(--md-sys-color-success)]',
            'iconColorClass' => 'text-[var(--md-sys-color-success)]',
            'chipClass' => 'bg-[var(--md-sys-color-success-container)] text-[var(--md-sys-color-on-success-container)]',
            'label' => 'ایجاد', 'icon' => 'add_circle',
        ],
        'change' => [
            'colorClass' => 'bg-[var(--md-sys-color-warning)]',
            'iconColorClass' => 'text-[var(--md-sys-color-warning)]',
            'chipClass' => 'bg-[var(--md-sys-color-warning-container)] text-[var(--md-sys-color-on-warning-container)]',
            'label' => 'تغییر وضعیت', 'icon' => 'sync_alt',
        ],
        'deadline' => [
            'colorClass' => 'bg-[var(--md-sys-color-error)]',
            'iconColorClass' => 'text-[var(--md-sys-color-error)]',
            'chipClass' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
            'label' => 'مهلت', 'icon' => 'schedule',
        ],
        'completed' => [
            'colorClass' => 'bg-[var(--md-sys-color-primary)]',
            'iconColorClass' => 'text-[var(--md-sys-color-primary)]',
            'chipClass' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'label' => 'تکمیل', 'icon' => 'task_alt',
        ],
        'projectDeadline' => [
            'colorClass' => 'bg-[var(--md-sys-color-tertiary)]',
            'iconColorClass' => 'text-[var(--md-sys-color-tertiary)]',
            'chipClass' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
            'label' => 'مهلت پروژه', 'icon' => 'sports_score',
        ],
        'cycle-start' => [
            'colorClass' => 'bg-[var(--md-sys-color-secondary)]',
            'iconColorClass' => 'text-[var(--md-sys-color-secondary)]',
            'chipClass' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
            'label' => 'چرخهٔ کاری', 'icon' => 'conversion_path',
        ],
    ];

    public const TABLE_TH_CLASS ='whitespace-nowrap border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-3.5 font-bold text-start';

    public const TABLE_TD_CLASS ='border-b border-[var(--md-sys-color-outline-variant)] px-4 md:px-6 py-4 text-start align-middle';

    private const RESOLVED_CHIP_CLASS = 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]';

    private const BADGE_PALETTE = [
        ['bg' => 'bg-[var(--md-sys-color-primary-container)]', 'text' => 'text-[var(--md-sys-color-on-primary-container)]'],
        ['bg' => 'bg-[var(--md-sys-color-tertiary-container)]', 'text' => 'text-[var(--md-sys-color-on-tertiary-container)]'],
        ['bg' => 'bg-[var(--md-sys-color-secondary-container)]', 'text' => 'text-[var(--md-sys-color-on-secondary-container)]'],
        ['bg' => 'bg-[var(--md-sys-color-success-container)]', 'text' => 'text-[var(--md-sys-color-on-success-container)]'],
        ['bg' => 'bg-[var(--md-sys-color-warning-container)]', 'text' => 'text-[var(--md-sys-color-on-warning-container)]'],
        ['bg' => 'bg-[var(--md-sys-color-error-container)]', 'text' => 'text-[var(--md-sys-color-on-error-container)]'],
    ];

    public function badgeColors(int $id): array
    {
        return self::BADGE_PALETTE[$id % count(self::BADGE_PALETTE)];
    }

    public function lifecycleLegend(): array
    {
        return self::LIFECYCLE_LEGEND;
    }

    public function lifecycleEventData(array $event): array
    {
        $legendKey = $event['marker'] === 'cycle-end' ? 'cycle-start' : $event['marker'];
        $meta = self::LIFECYCLE_LEGEND[$legendKey];
        $isResolvedDeadline = $event['marker'] === 'deadline' && ($event['isResolved'] ?? false);
        $isCancelledCycle = $event['marker'] === 'cycle-end' && ($event['status'] ?? null) === Workflow::STATUS_CANCELLED;
        $muted = $isResolvedDeadline || $isCancelledCycle;

        return [
            'colorClass' => $muted ? 'bg-[var(--md-sys-color-outline)]' : $meta['colorClass'],
            'iconColorClass' => $muted ? 'text-[var(--md-sys-color-outline)]' : $meta['iconColorClass'],
            'chipClass' => $muted ? self::RESOLVED_CHIP_CLASS : $meta['chipClass'],
            'icon' => $isResolvedDeadline ? 'task_alt' : $meta['icon'],
            'markerLabel' => match (true) {
                $isResolvedDeadline => 'مهلت (برطرف‌شده)',
                $isCancelledCycle => 'لغو چرخه',
                $event['marker'] === 'cycle-start' => 'شروع چرخه',
                $event['marker'] === 'cycle-end' => 'پایان چرخه',
                default => $meta['label'],
            },
            'badge' => '#' . convertToPersian($event['task_id'] ?? $event['workflow_id']),
            'title' => $event['title'] ?? $event['name'],
            'time' => $event['time'],
            'line' => match ($event['marker']) {
                'start' => 'وظیفه ایجاد شد',
                'deadline' => ($isResolvedDeadline ? 'مهلت — برطرف‌شده' : 'سررسید مهلت') . $this->deadlineSlipSuffix($event),
                'cycle-start' => sprintf('چرخه «%s» آغاز شد', $event['name']),
                'cycle-end' => sprintf('چرخه «%s» %s شد', $event['name'], $isCancelledCycle ? 'لغو' : 'تکمیل'),
                default => sprintf(
                    'وضعیت از «%s» به «%s» تغییر کرد',
                    $this->taskStatusLabel($event['from'] ?? null),
                    $this->taskStatusLabel($event['to'] ?? null),
                ),
            },
            'pausedText' => isset($event['pausedMinutes']) ? $this->humanDuration($event['pausedMinutes']) : null,
        ];
    }

    private function deadlineSlipSuffix(array $event): string
    {
        $slip = $this->slipText($event);

        return $slip !== null ? ' • ' . $slip : '';
    }

    public function slipText(array $event): ?string
    {
        $count = (int)($event['slipCount'] ?? 0);
        if ($count <= 0) {
            return null;
        }

        $from = '';
        if (!empty($event['slipFrom'])) {
            try {
                $jalali = Jalalian::fromFormat('Y-m-d', (string)$event['slipFrom'])->format('j F Y');
                $from = ' (از ' . convertToPersian($jalali) . ')';
            } catch (Throwable) {
                $from = '';
            }
        }

        return 'جابجایی ×' . convertToPersian($count) . $from;
    }

    public function carryDateText(array $carry): string
    {
        try {
            return convertToPersian(Jalalian::fromFormat('Y-m-d', (string)$carry['date'])->format('j F Y'));
        } catch (Throwable) {
            return (string)$carry['date'];
        }
    }

    public function ganttRowData(array $row): array
    {
        $isDone = $row['isDone'];

        return [
            'barClass' => $isDone
                ? 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]'
                : 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'fillClass' => 'bg-[var(--md-sys-color-primary)]',
            'slipText' => $this->slipText($row),
            'titleAttr' => sprintf(
                '#%s %s — پیشرفت %s٪',
                convertToPersian($row['task_id']),
                $row['title'],
                convertToPersian($row['progressPct']),
            ),
        ];
    }

    private function taskStatusLabel(?string $value): string
    {
        return TaskStatus::tryFrom((string)$value)?->getLabel() ?? 'نامشخص';
    }

    private function humanDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return convertToPersian($minutes) . ' دقیقه';
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return convertToPersian($hours) . ' ساعت';
        }

        return convertToPersian(intdiv($hours, 24)) . ' روز';
    }

    public function headerState(Project $project, array $summary): array
    {
        $riskChips = $this->headerRiskChips($project, $summary);
        $settingsSummary = $project->settingsSummary();
        $otherSettings = $project->otherSettingChips();
        $hasSpecs = $settingsSummary !== '—' || ! empty($otherSettings);

        return [
            'riskChips' => $riskChips,
            'settingsSummary' => $settingsSummary,
            'otherSettings' => $otherSettings,
            'badge' => $this->badgeColors($project->id),
            'isOwner' => $project->owner_id !== null && (int) $project->owner_id === (int) auth()->id(),
            'hasSpecs' => $hasSpecs,
            'hasMobilePopoverData' => $hasSpecs || ! empty($riskChips),
        ];
    }

    public function headerRiskChips(Project $project, array $summary): array
    {
        $chips = [];

        if (($summary['overdue'] ?? 0) > 0) {
            $chips[] = [
                'icon' => 'schedule',
                'text' => convertToPersian($summary['overdue']) . ' دیرکرد',
                'classes' => $this->riskToneClasses('error'),
            ];
        }

        if (($summary['at_risk'] ?? 0) > 0) {
            $chips[] = [
                'icon' => 'warning',
                'text' => convertToPersian($summary['at_risk']) . ' ' . TaskMetrics::LABEL_BREACH,
                'classes' => $this->riskToneClasses('warning'),
            ];
        }

        if (($summary['due_soon'] ?? 0) > 0) {
            $chips[] = [
                'icon' => 'event_upcoming',
                'text' => convertToPersian($summary['due_soon']) . ' ' . TaskMetrics::LABEL_DUE_SOON,
                'classes' => $this->riskToneClasses('warning'),
            ];
        }

        $finished = $project->archived_at !== null
            || (($summary['total'] ?? 0) > 0 && ($summary['done'] ?? 0) >= $summary['total']);

        if (! $finished && $deadlineChip = $this->deadlineCountdownChip($project)) {
            $chips[] = $deadlineChip;
        }

        return $chips;
    }

    private function deadlineCountdownChip(Project $project): ?array
    {
        $deadlineSetting = $project->charter()->cap();
        if (!$deadlineSetting) {
            return null;
        }

        $days = (int)now()->startOfDay()->diffInDays(Carbon::parse($deadlineSetting)->startOfDay(), false);

        return match (true) {
            $days < 0 => [
                'icon' => 'event_busy',
                'text' => convertToPersian(abs($days)) . ' روز از مهلت پروژه گذشت',
                'classes' => $this->riskToneClasses('error'),
            ],
            $days === 0 => [
                'icon' => 'event_busy',
                'text' => 'امروز مهلت پروژه',
                'classes' => $this->riskToneClasses('error'),
            ],
            $days <= 7 => [
                'icon' => 'event_busy',
                'text' => convertToPersian($days) . ' روز تا مهلت پروژه',
                'classes' => $this->riskToneClasses('warning'),
            ],
            default => [
                'icon' => 'event_busy',
                'text' => convertToPersian($days) . ' روز تا مهلت پروژه',
                'classes' => $this->riskToneClasses('success'),
            ],
        };
    }

    public function defaultProjectFormTab(array $tabs, ViewErrorBag $errors): string
    {
        foreach ($tabs as $tab) {
            if ($errors->hasAny($tab['errors'])) {
                return $tab['key'];
            }
        }

        return $tabs[0]['key'] ?? 'details';
    }

    public function tabs(?int $activeProjectId): array
    {
        return [
            'workflow' => ['component' => 'dashboard.project.workflow', 'key' => 'tab-workflow-' . $activeProjectId, 'lazy' => true],
            'report' => ['component' => 'dashboard.project.report', 'key' => 'tab-report-' . $activeProjectId, 'lazy' => true],
            'analytics' => ['component' => 'dashboard.project.analytics', 'key' => 'tab-analytics-' . $activeProjectId, 'lazy' => true],
            'activity' => ['component' => 'dashboard.project.activity', 'key' => 'tab-activity-' . $activeProjectId, 'lazy' => true],
            'projectCalendar' => ['component' => 'dashboard.project.calendar', 'key' => 'tab-projectCalendar-' . $activeProjectId, 'lazy' => true],
            'kanban' => ['component' => 'dashboard.project.kanban', 'key' => 'tab-kanban-' . $activeProjectId, 'lazy' => true],
        ];
    }

    public const FORM_ERROR_CLASS = 'flex items-center gap-1.5 mt-2 text-[11px] text-[var(--md-sys-color-error)]';

    public function projectFormTabBadges(array $memberIds, array $customSchema): array
    {
        return ['details' => count($memberIds), 'settings' => count($customSchema)];
    }

    public function tabItems(array $tabDirty): array
    {
        $unread = fn(string $tab) => ($tabDirty[$tab] ?? false) ? 1 : 0;

        return [
            ['id' => 'workflow', 'icon' => 'conversion_path', 'label' => 'چرخهٔ کاری'],
            ['id' => 'activity', 'icon' => 'timeline', 'label' => 'فعالیت‌ها و نظرات', 'description' => 'رویدادهای وظایف و نظرها؛ همهٔ اعضا می‌بینند و واکنش می‌دهند، نظر تازه را مالک پروژه ثبت می‌کند', 'unread' => $unread('activity')],
            ['id' => 'teamChat', 'icon' => 'forum', 'label' => 'چت زندهٔ تیم', 'description' => 'برای هماهنگی، به همهٔ اعضای پروژه پیام بفرستید', 'unread' => $unread('teamChat')],
            ['id' => 'projectCalendar', 'icon' => 'calendar_month', 'label' => 'تقویم', 'unread' => $unread('projectCalendar')],
            ['id' => 'kanban', 'icon' => 'view_kanban', 'label' => 'برد وظایف', 'unread' => $unread('kanban')],
            ['id' => 'report', 'icon' => 'summarize', 'label' => 'گزارش', 'unread' => $unread('report')],
            ['id' => 'analytics', 'icon' => 'monitoring', 'label' => 'تحلیل‌ها', 'unread' => $unread('analytics')],
        ];
    }

    public function reservesActionSlot(?string $activeTab): bool
    {
        return in_array($activeTab, ['teamChat', 'kanban'], true);
    }

    public function projectFormTabs(): array
    {
        return [
            [
                'key' => 'details',
                'label' => 'جزئیات و اعضا',
                'icon' => 'workspaces',
                'errors' => ['projectForm.name', 'projectForm.memberIds', 'projectForm.departments'],
            ],
            [
                'key' => 'settings',
                'label' => 'تنظیمات',
                'icon' => 'tune',
                'errors' => [
                    'projectForm.requiresApproval',
                    'projectForm.slaHours',
                    'projectForm.labels',
                    'projectForm.autoArchiveDays',
                    'projectForm.deadlineYear',
                    'projectForm.deadlineMonth',
                    'projectForm.deadlineDay',
                    'projectForm.customSchema',
                ],
            ],
        ];
    }

    private const URGENCY_CHIP_CLASSES = [
        'overdue' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
        'due' => 'bg-[var(--md-sys-color-error-container)]/60 text-[var(--md-sys-color-on-error-container)]',
        'idle' => 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]',
    ];

    public function kanbanFilterDropdowns(array $state, array $options): array
    {
        $deadline = collect(['overdue' => 'گذشته', 'today' => 'امروز', 'week' => 'هفته'])
            ->map(fn($label, $value) => $label . (($options['deadlineCounts'][$value] ?? 0) > 0 ? ' (' . convertToPersian($options['deadlineCounts'][$value]) . ')' : ''))
            ->all();
        $priority = collect(TaskPriority::cases())->mapWithKeys(fn($p) => [$p->value => $p->getLabel()])->all();
        $same = fn(array $values) => collect($values)->mapWithKeys(fn($v) => [$v => $v])->all();

        $definitions = [
            ['kanbanDeadlineFilter', 'schedule', 'مهلت', '', $deadline],
            ['kanbanPriorityFilter', 'flag', 'اولویت', '', $priority],
            ['kanbanLabelFilter', 'sell', 'برچسب', [], $same($options['labels'] ?? [])],
            ['kanbanSchemeFilter', 'schema', 'طرح', '', $same($options['schemes'] ?? [])],
            ['kanbanUnitFilter', 'account_tree', 'واحد', null, $same($options['units'] ?? [])],
            ['kanbanSectionFilter', 'segment', 'بخش', null, $same($options['sections'] ?? [])],
            ['kanbanResponsibleFilter', 'support_agent', 'پیگیری', null, collect($options['staff'] ?? [])->mapWithKeys(fn($s) => [$s['id'] => $s['full_name']])->all()],
            ['kanbanDepartmentFilter', 'corporate_fare', 'دپارتمان', null, $options['departments'] ?? []],
            ['kanbanAssigneeFilter', 'assignment_ind', 'انجام‌دهنده', null, $options['assignees'] ?? []],
        ];

        return collect($definitions)
            ->filter(fn($d) => !empty($d[4]))
            ->map(function ($d) use ($state) {
                [$prop, $icon, $label, $none, $values] = $d;
                $current = $state[$prop] ?? $none;
                $multi = is_array($none);

                return [
                    'prop' => $prop,
                    'icon' => $icon,
                    'label' => $label,
                    'none' => $none,
                    'multi' => $multi,
                    'active' => $multi ? $current !== [] : filled($current),
                    'clear' => $multi ? null : '$wire.set(' . Js::from($prop) . ', ' . Js::from($none) . ')',
                    'options' => collect($values)->map(function ($text, $value) use ($prop, $multi, $current) {
                        $typed = in_array($prop, ['kanbanResponsibleFilter', 'kanbanAssigneeFilter'], true) ? (int) $value : (string) $value;

                        return [
                            'value' => $typed,
                            'label' => $text,
                            'selected' => $multi ? in_array((string) $value, array_map('strval', $current), true) : (string) $current === (string) $value,
                            'close' => !$multi,
                            'click' => $multi
                                ? '$wire.toggleKanbanLabelFilter(' . Js::from($typed) . ')'
                                : '$wire.set(' . Js::from($prop) . ', ' . Js::from($typed) . ')',
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    public const REPORT_OVERDUE_CHIP_CLASS = 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]';

    public const REPORT_WORKFLOW_CHIP_CLASS = 'bg-[var(--tool-sapphire-bg)] text-[var(--tool-sapphire-text)]';

    public function reportStatusChips(array $statusCounts, string $activeFilter): array
    {
        return collect([
            ['key' => 'todo', 'label' => 'انجام‌نشده', 'icon' => 'radio_button_unchecked', 'class' => 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]'],
            ['key' => 'in-progress', 'label' => 'در حال انجام', 'icon' => 'progress_activity', 'class' => self::REPORT_WORKFLOW_CHIP_CLASS],
            ['key' => 'pending', 'label' => 'در انتظار', 'icon' => 'hourglass_top', 'class' => 'bg-[var(--tool-gold-bg)] text-[var(--tool-gold-text)]'],
            ['key' => 'done', 'label' => 'انجام‌شده', 'icon' => 'check_circle', 'class' => 'bg-[var(--tool-sage-bg)] text-[var(--tool-sage-text)]'],
        ])
            ->map(fn($chip) => $chip + [
                'count' => (int) ($statusCounts[$chip['key']] ?? 0),
                'active' => $activeFilter === $chip['key'],
            ])
            ->filter(fn($chip) => $chip['count'] > 0 || $chip['active'])
            ->values()
            ->all();
    }

    public function reportFilterDropdowns(array $options, array $state): array
    {
        $priority = [
            ['value' => 'urgent', 'label' => 'فوری'],
            ['value' => 'high', 'label' => 'بالا'],
            ['value' => 'medium', 'label' => 'متوسط'],
            ['value' => 'low', 'label' => 'پایین'],
        ];

        $definitions = [
            ['scheme', 'schema', 'طرح', 'همه طرح‌ها', collect($options['schemes'] ?? [])->map(fn($s) => ['value' => $s, 'label' => $s])->values()->all()],
            ['department', 'corporate_fare', 'بخش سازمانی', 'همه بخش سازمانی‌ها', collect($options['departments'] ?? [])->map(fn($name, $code) => ['value' => $code, 'label' => $name])->values()->all()],
            ['assignee', 'person', 'مسئول', 'همه مسئول‌ها', collect($options['assignees'] ?? [])->map(fn($name, $id) => ['value' => $id, 'label' => $name])->values()->all()],
            ['priority', 'flag', 'اولویت', 'همه اولویت‌ها', $priority],
        ];

        return collect($definitions)
            ->map(function ($d) use ($state) {
                [$field, $icon, $label, $allLabel, $values] = $d;
                $current = $state[$field] ?? null;

                return [
                    'field' => $field,
                    'icon' => $icon,
                    'label' => $label,
                    'allLabel' => $allLabel,
                    'active' => $current !== null,
                    'clear' => '$wire.setReportFilter(' . Js::from($field) . ', \'\')',
                    'options' => collect($values)->map(fn($opt) => [
                        'label' => $opt['label'],
                        'selected' => (string) $current === (string) $opt['value'],
                        'click' => '$wire.setReportFilter(' . Js::from($field) . ', ' . Js::from($opt['value']) . ')',
                    ])->all(),
                ];
            })
            ->all();
    }

    public function groupedReportRows(array $rows): Collection
    {
        return collect($rows)
            ->groupBy(fn($row) => $row['department'] ?: '')
            ->sortBy(fn($rows, $key) => $key === '' ? 1 : 0);
    }

    public function reportRowFlag(array $row): array
    {
        $kind = $row['urgency']['kind'] ?? null;
        $overdue = $kind === 'overdue' && $row['status'] !== 'done';
        $due = $kind === 'due';
        $idle = $kind === 'idle';
        $urgent = in_array($kind, ['overdue', 'due'], true);
        $urgencyLabel = $row['urgency']['label'] ?? '';
        $replies = (int) ($row['replies_count'] ?? 0);
        $attachments = (int) ($row['attachments_count'] ?? 0);
        $checkTotal = (int) ($row['checklist']['total'] ?? 0);
        $checkDone = (int) ($row['checklist']['done'] ?? 0);

        return [
            'kind' => $kind,
            'overdue' => $overdue,
            'due' => $due,
            'idle' => $idle,
            'deadlineClass' => match (true) {
                $overdue => self::URGENCY_CHIP_CLASSES['overdue'],
                $due => self::URGENCY_CHIP_CLASSES['due'],
                default => self::URGENCY_CHIP_CLASSES['idle'],
            },
            'deadlineIcon' => $idle ? 'hourglass_top' : 'schedule',
            'deadlineText' => ($row['deadline'] ?? null) ? ($urgent ? $urgencyLabel : toJalali($row['deadline'], 'j F Y')) : null,
            'lastActivityText' => ($row['last_activity_at'] ?? null) ? toJalali($row['last_activity_at'], 'j F Y') : '—',
            'ringColor' => ($row['progress_percent'] ?? 0) >= 100 ? 'var(--md-sys-color-tertiary)' : 'var(--md-sys-color-primary)',
            'urgencyLabel' => $urgencyLabel,
            'dotClass' => match (true) {
                $kind === 'overdue' => 'bg-[var(--md-sys-color-error)] animate-pulse-ring',
                $urgent => 'bg-[var(--tool-gold-text)]',
                $idle => 'bg-[var(--md-sys-color-on-surface-variant)]/40',
                default => null,
            },
            'replies' => $replies,
            'repliesText' => convertToPersian($replies),
            'attachments' => $attachments,
            'attachmentsText' => convertToPersian($attachments),
            'checkTotal' => $checkTotal,
            'checkDone' => $checkDone,
            'checkComplete' => $checkDone === $checkTotal,
            'checkText' => convertToPersian($checkDone) . '/' . convertToPersian($checkTotal),
        ];
    }

    public function activityPairs(array $entries): array
    {
        return collect($entries)
            ->map(fn($e) => [$e['id'], strip_tags($e['body_html'] ?? $e['body'] ?? ''), $e['user_name'], $e['created_at'], $e['type']])
            ->values()
            ->all();
    }

    public function reactionGroups(?array $reactions): Collection
    {
        return collect($reactions ?? [])->groupBy('emoji');
    }

    public function reportRowDetail(array $row): array
    {
        $kind = $row['urgency']['kind'] ?? null;

        $labels = [];
        foreach ($row['labels'] ?? [] as $label) {
            $labels[] = ['label' => $label, 'tone' => self::labelTone($label)];
        }

        return [
            'kind' => $kind,
            'replies' => (int)($row['replies_count'] ?? 0),
            'attachments' => (int)($row['attachments_count'] ?? 0),
            'checkTotal' => (int)($row['checklist']['total'] ?? 0),
            'checkDone' => (int)($row['checklist']['done'] ?? 0),
            'ticketId' => $row['ticket_id'] ?? null,
            'urgClass' => self::URGENCY_CHIP_CLASSES[$kind] ?? self::RESOLVED_CHIP_CLASS,
            'labels' => $labels,
        ];
    }
}
