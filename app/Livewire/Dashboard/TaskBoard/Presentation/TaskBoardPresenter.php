<?php

namespace App\Livewire\Dashboard\TaskBoard\Presentation;

use App\Enums\TaskPriority;
use App\Enums\TaskState;
use App\Livewire\Dashboard\Project\Presentation\ProjectPresenter;
use App\Models\Project;
use App\Models\Reply;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\ViewErrorBag;

class TaskBoardPresenter extends TaskPresenter
{
    public const CARD_PER_PAGE = 4;

    private const BORDER = 'border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_50%,transparent)]';

    private const VIEW_MODES = [
        ['value' => 'card', 'icon' => 'view_kanban', 'title' => "\u{2067}کارتی \u{2066}(Kanban)\u{2069}\u{2069}"],
        ['value' => 'list', 'icon' => 'view_list', 'title' => "\u{2067}فهرستی \u{2066}(Asana)\u{2069}\u{2069}"],
        ['value' => 'table', 'icon' => 'table_rows', 'title' => "\u{2067}جدولی \u{2066}(GitHub)\u{2069}\u{2069}"],
        ['value' => 'timeline', 'icon' => 'view_timeline', 'title' => "\u{2067}زمانی \u{2066}(Gantt)\u{2069}\u{2069}"],
    ];

    private const DEADLINE_FILTERS = [
        'overdue' => 'سررسید گذشته',
        'today' => 'امروز',
        'week' => 'این هفته',
    ];

    private const CARD_FIELDS = [
        'description' => 'توضیحات',
        'priority' => 'اولویت',
        'deadline' => 'مهلت',
        'people' => 'افراد',
        'labels' => 'برچسب‌ها',
        'checklist' => 'چک‌لیست',
        'context' => 'بخش سازمانی و منبع درخواست',
        'collaborators' => 'همکاران',
    ];

    private const URGENCY_CHIPS = [
        'idle' => ['hourglass_top', 'neu'],
        'sla' => ['gpp_bad', 'err'],
        'project-deadline-exceeded' => ['flag', 'ter'],
    ];

    private const TODAY_TONES = ['overdue' => 'over', 'due' => 'ter', 'sla' => 'err', 'project-deadline-exceeded' => 'ter'];

    private const TASK_FORM_TABS = [
        [
            'key' => 'content',
            'label' => 'جزئیات وظیفه',
            'icon' => 'edit_note',
            'errors' => ['form.newTitle', 'form.deadlineYear', 'form.deadlineMonth', 'form.deadlineDay', 'form.deadline', 'form.selectedAssignee', 'form.projectId', 'form.priority'],
        ],
        [
            'key' => 'followup',
            'label' => 'اقدام و پیگیری',
            'icon' => 'task_alt',
            'errors' => ['form.checklist', 'form.collaborators', 'form.state', 'form.attachments'],
        ],
        [
            'key' => 'reply',
            'label' => 'نظرات',
            'description' => 'گفت‌وگو با افراد دارای دسترسی به وظیفه',
            'icon' => 'forum',
            'errors' => ['taskReplyForm.body', 'taskReplyForm.files'],
        ],
        [
            'key' => 'info',
            'label' => 'اطلاعات تکمیلی',
            'icon' => 'list_alt',
            'errors' => ['form.departmentId', 'form.unit', 'form.section', 'form.project', 'form.scheme', 'form.responsibleUserId', 'form.actionSourceDomain', 'form.actionSource', 'form.labels'],
        ],
        [
            'key' => 'meta',
            'label' => 'اطلاعات دلخواه',
            'icon' => 'sell',
            'errors' => ['form.meta'],
        ],
        [
            'key' => 'history',
            'label' => 'تاریخچه',
            'description' => 'تغییرات این وظیفه و زمان ثبت آن‌ها',
            'icon' => 'history',
            'errors' => [],
        ],
    ];

    private const CHROME = [
        'pop' => 'top-full right-0 mt-2 origin-top-right',
        'popBody' => 'px-3 py-2 text-xs leading-relaxed text-[var(--md-sys-color-on-surface)]',
        'bd' => self::BORDER,
        'cb' => 'inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[10px] font-bold whitespace-nowrap',
        'tone' => [
            'neu' => 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]',
            'pri' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'sec' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
            'ter' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
            'err' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
            'over' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
        ],
        'btn' => 'w-6 h-6 p-0 rounded-lg flex items-center justify-center transition-all duration-200 active:scale-95',
        'hov' => 'opacity-0 pointer-events-none group-hover:opacity-100 group-hover:pointer-events-auto',
        'btnTone' => [
            'pri' => 'text-[var(--md-sys-color-primary)] hover:bg-[var(--md-sys-color-primary-container)] hover:text-[var(--md-sys-color-on-primary-container)]',
            'neu' => 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)] hover:text-[var(--md-sys-color-on-surface)]',
            'ter' => 'text-[var(--md-sys-color-tertiary)] hover:bg-[var(--md-sys-color-tertiary-container)] hover:text-[var(--md-sys-color-on-tertiary-container)]',
            'ut' => 'text-[var(--md-sys-color-on-tertiary-container)] hover:bg-[var(--md-sys-color-tertiary-container)]',
            'err' => 'text-[var(--md-sys-color-error)] hover:bg-[var(--md-sys-color-error-container)] hover:text-[var(--md-sys-color-on-error-container)]',
        ],
    ];

    private ?ProjectPresenter $project = null;

    public function priorityChip(?string $priority): ?array
    {
        $enum = TaskPriority::tryFrom($priority ?? '');

        if (! $enum) {
            return null;
        }

        return [
            'label' => $enum->getLabel(),
            'isUrgent' => $enum === TaskPriority::Urgent,
            'class' => match ($enum) {
                TaskPriority::Urgent => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                TaskPriority::High => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
                TaskPriority::Medium => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
                TaskPriority::Low => 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]',
            },
        ];
    }

    public function stateChip(?string $state): ?array
    {
        $enum = TaskState::tryFrom($state ?? '');

        if (! $enum) {
            return null;
        }

        return [
            'label' => $enum->getLabel(),
            'icon' => match ($enum) {
                TaskState::Extension => 'calendar_month',
                TaskState::Suspension => 'pause_circle',
                TaskState::Completion => 'task_alt',
            },
            'class' => match ($enum) {
                TaskState::Extension => 'bg-[var(--md-sys-color-warning-container)] text-[var(--md-sys-color-on-warning-container)]',
                TaskState::Suspension => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
                TaskState::Completion => 'bg-[var(--md-sys-color-success-container)] text-[var(--md-sys-color-on-success-container)]',
            },
        ];
    }

    public function viewModes(?array $only = null): array
    {
        return $only === null
            ? self::VIEW_MODES
            : array_values(array_filter(self::VIEW_MODES, fn (array $mode) => in_array($mode['value'], $only, true)));
    }

    public function todayRows(EloquentCollection $tasks): array
    {
        return $tasks->map(function (Task $task) {
            $kind = $task->urgency_state['kind'] ?? null;
            $tone = self::TODAY_TONES[$kind] ?? null;

            return [
                'id' => $task->id,
                'title' => superClean($task->title),
                'project' => $task->project?->name,
                'priority' => $this->priorityChip($task->priority?->value),
                'why' => convertToPersian($tone ? $task->urgency_state['label'] : ($task->deadline_formatted ?? 'بدون مهلت')),
                'chip' => self::CHROME['cb'].' '.self::CHROME['tone'][$tone ?? 'neu'],
            ];
        })->all();
    }

    public function todaySections(array $today, array $approval): array
    {
        return [
            ['key' => 'today', 'title' => null, 'tone' => '', 'rows' => $today],
            ['key' => 'approval', 'title' => 'منتظر تأیید شما', 'tone' => 'bg-[var(--md-sys-color-primary-container)]/30', 'rows' => $approval],
        ];
    }

    public function ganttRowData(array $row): array
    {
        $state = $this->columnState($row['status']);

        return ['barClass' => $state['ganttBar'], 'fillClass' => $state['ganttFill']]
            + ($this->project ??= new ProjectPresenter)->ganttRowData($row);
    }

    public function emptyStateFlags(string $column, bool $showAllDone, bool $showArchived, string $search, array $doneTotalCount): array
    {
        $isDoneBase = $column === 'done' && $search === '';
        $windowActive = $isDoneBase && ! $showAllDone && ! $showArchived;

        return [
            'windowActive' => $windowActive,
            'olderExist' => $windowActive && ! empty($doneTotalCount['done']),
            'archiveEmpty' => $isDoneBase && $showArchived,
        ];
    }

    public function emptyAction(bool $filtered, string $tableTab = '', bool $monthEmpty = false): ?array
    {
        return match (true) {
            $monthEmpty => ['click' => '$wire.ganttToday()', 'label' => 'رفتن به امروز', 'icon' => 'schedule'],
            $filtered => ['click' => "\$wire.clearFilters(); \$wire.set('search', '')", 'label' => 'پاک‌کردن فیلترها', 'icon' => 'filter_alt'],
            $tableTab !== '' => ['click' => "\$wire.setTableTab('')", 'label' => 'نمایش همهٔ وضعیت‌ها', 'icon' => 'dashboard'],
            default => null,
        };
    }

    public function showOlderAction(): array
    {
        return ['click' => '$wire.toggleShowAllDone()', 'label' => 'نمایش موارد قدیمی‌تر', 'icon' => 'history'];
    }

    public function defaultTaskFormTab(array $tabs, ViewErrorBag $errors): string
    {
        foreach ($tabs as $tab) {
            if ($errors->hasAny($tab['errors'])) {
                return $tab['key'];
            }
        }

        return $tabs[0]['key'] ?? 'content';
    }

    public function taskFormTabs(): array
    {
        return self::TASK_FORM_TABS;
    }

    public function taskFormTabItems(bool $editing, bool $hasProject, EloquentCollection $comments, ViewErrorBag $errors): array
    {
        $count = $comments->count();
        $counters = ['followup' => 'followupBadge', 'info' => 'infoBadge', 'reply' => (string) $count];

        return array_map(fn (array $tab) => [
            'id' => $tab['key'],
            'label' => $tab['label'],
            'icon' => $tab['icon'],
            'description' => $tab['description'] ?? null,
            'alpine' => "if (formTab !== '{$tab['key']}') { formTab = '{$tab['key']}'; if (\$wire.userSearch !== '' || \$wire.userDept !== '') \$wire.resetUserPicker() }",
            'activeExpr' => "formTab === '{$tab['key']}'",
            'countExpr' => $counters[$tab['key']] ?? null,
            'errorDot' => $errors->hasAny($tab['errors']),
            'condition' => match ($tab['key']) {
                'reply' => $editing,
                'history' => $editing && ! $hasProject,
                default => true,
            },
        ], self::TASK_FORM_TABS);
    }

    public function deadlineSlaHours(?Project $project, bool $readOnly, mixed $deadlineYear): ?int
    {
        return ! $readOnly && blank($deadlineYear) ? $project?->charter()->slaHours() : null;
    }

    public function columnPagerMeta(int $taskCount, int $perPage, int $currentPage = 1): array
    {
        $lastPage = max($perPage > 0 ? (int) ceil($taskCount / $perPage) : 1, 1);

        return [
            'lastPage' => $lastPage,
            'isFirstPage' => $currentPage <= 1,
            'isLastPage' => $currentPage >= $lastPage,
        ];
    }

    public function replyAttachmentMeta(array $file): array
    {
        return [
            'url' => Reply::resolvePublicAssetUrl($file['path'] ?? null),
            'isImage' => $this->isImage($file['mime'] ?? null),
        ];
    }

    public function deadlineFilterOptions(array $dfCounts): array
    {
        $options = [];

        foreach (self::DEADLINE_FILTERS as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label, 'count' => $dfCounts[$value] ?? 0];
        }

        return $options;
    }

    public function cardFieldOptions(): array
    {
        return self::CARD_FIELDS;
    }

    public function columnButtonBase(): string
    {
        return 'ripple-effect w-7 h-7 rounded-lg transition-all duration-200 active:scale-95 flex items-center justify-center';
    }

    public function columnButtonIcon(): string
    {
        return 'text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-highest)]';
    }

    public function cardMeta(array $task, bool $isPersonalBoard, array $departmentOptions): array
    {
        $taskId = $task['id'];
        $detail = $task['detail'] ?? [];
        $urgency = $task['urgency_state'] ?? ['score' => 0.0, 'kind' => null, 'label' => null];
        $checklist = $detail['checklist'] ?? [];
        $attachments = $detail['attachments'] ?? [];
        $lastTouched = $task['last_touched'] ?? null;
        $linkedProject = $task['project'] ?? null;
        $isPendingApproval = $task['status'] === 'done'
            && ($task['approved_at'] ?? null) === null
            && ($task['project']['settings']['requires_approval'] ?? null) === true;

        $freeTextProject = trim((string) ($detail['project'] ?? ''));
        $projectLabel = $freeTextProject !== ''
            ? $freeTextProject
            : ($linkedProject['name'] ?? (! empty($task['project_id']) ? '#'.$task['project_id'] : null));

        return [
            'urgency' => $urgency,
            'colState' => $this->columnState($task['status']),
            'checklist' => $checklist,
            'checklistTotal' => count($checklist),
            'checklistDone' => count(array_filter($checklist, fn (array $item) => $item['done'] ?? false)),
            'attachments' => $attachments,
            'attachmentsCount' => count($attachments),
            'stateChip' => $this->stateChip($detail['state'] ?? null),
            'responsibleUser' => $detail['responsible_user'] ?? null,
            'departmentLabel' => $departmentOptions[$detail['department_id'] ?? ''] ?? null,
            'unit' => $detail['unit'] ?? null,
            'section' => $detail['section'] ?? null,
            'projectLabel' => $projectLabel,
            'projectHasLink' => ! empty($task['project_id']) && $linkedProject !== null,
            'collaboratorUsers' => $detail['collaborator_users'] ?? [],
            'canCyclePriority' => ! empty($task['can_change_status']) && empty($task['ticket_id']) && empty($task['is_archived']) && empty($task['is_frozen']),
            'labelFilterMethod' => $isPersonalBoard ? 'addLabelFilter' : 'addKanbanLabelFilter',
            'hasDeadline' => ! empty($task['deadline']),
            'deadlineTitle' => $this->deadlineTitle($task, $urgency),
            'isPending' => $task['status'] === 'pending',
            'isPendingApproval' => $isPendingApproval,
            'canApprove' => $isPendingApproval && ($task['project']['owner_id'] ?? null) === auth()->id(),
            'isUrgent' => ($urgency['score'] ?? 0) > 0,
            'metaChips' => $this->metaChips($task, $detail),
            'actionSourceChip' => $this->actionSourceChip($task, $detail),
            'lastTouchedBy' => $lastTouched ? [
                'user_name' => $lastTouched['user_name'],
                'ago' => toJalaliRelative($lastTouched['created_at']),
            ] : null,
            'isFavoriteExpression' => $isPersonalBoard ? "isFavorite({$taskId})" : 'false',
            'showTaskExpression' => $isPersonalBoard ? "!showFavoritesOnly || isFavorite({$taskId})" : 'true',
        ];
    }

    public function cardChrome(array $task, array $card, bool $isPersonalBoard, ?string $activeTab, string $column): array
    {
        $taskId = $task['id'];
        $userId = auth()->id();
        $ticketId = $task['ticket_id'] ?? null;
        $isArchived = (bool) ($task['is_archived'] ?? false);
        $frozen = (bool) ($task['is_frozen'] ?? false);
        $mayEdit = (bool) ($task['can_change_status'] ?? false) && ! $frozen;
        $canEdit = $mayEdit && ! $isArchived;
        $kind = $card['urgency']['kind'] ?? null;
        $urgencyChip = self::URGENCY_CHIPS[$kind] ?? null;
        $hasAssignee = (bool) $task['assignee_name'];
        $delegatedToOther = $activeTab === 'my-tasks' && $hasAssignee && $task['user_id'] !== $userId;

        $showChips = $task['deadline'] || $ticketId
            || $delegatedToOther
            || ($activeTab === 'assigned-tasks' && $hasAssignee)
            || (! $isPersonalBoard && $hasAssignee)
            || $urgencyChip !== null
            || $task['priority'] || ! empty($task['labels']) || $card['checklistTotal'] > 0 || $card['stateChip']
            || $card['responsibleUser'] || $card['departmentLabel'] || $card['isPendingApproval']
            || $card['metaChips'] !== [] || $card['actionSourceChip'];

        $mainBtn = $this->mainButton($task, $isPersonalBoard, $mayEdit, $canEdit, $isArchived, $frozen);

        $canArchive = $isPersonalBoard && ($task['can_delete'] || ($ticketId
            && in_array($userId, [$task['user_id'], $task['assigned_to']], true)));
        $canDelete = $isPersonalBoard && $task['can_delete'] && ! $frozen;

        $rail = array_values(array_filter([
            $card['canApprove'] ? ['approve', 'wire:click', "approveTask($taskId)", 'تأیید وظیفه', 'task_alt', 'ter', true] : null,
            ! empty($task['can_reopen']) ? ['reopen', 'wire:click', "reopenTask($taskId)", 'بازگشایی وظیفه', 'lock_open', 'neu', true] : null,
            $mainBtn,
            ['k' => 'assign', 'show' => $isPersonalBoard && $canEdit && ! $ticketId],
            ['k' => 'palette', 'show' => ! ($card['isUrgent'] || $card['isPending'] || $isArchived)],
            ['k' => 'fav', 'show' => $isPersonalBoard],
            $canEdit && ! $ticketId
                ? ['duplicate', $isPersonalBoard ? 'wire:click' : 'x-on:click', $isPersonalBoard ? "duplicateTask($taskId)" : "Livewire.dispatch('project-duplicate-task', { taskId: $taskId })", 'ساخت کپی', 'copy_all', 'neu']
                : null,
            ['k' => 'copy', 'show' => true],
            $canArchive && $task['status'] === 'done' && ! $isArchived && ! $card['isPendingApproval']
                ? ['archive', 'wire:click', "archiveTask($taskId)", 'آرشیو', 'archive', 'neu']
                : null,
            $canArchive && $isArchived
                ? ['unarchive', 'wire:click', "unarchiveTask($taskId)", 'خروج از آرشیو', 'unarchive', 'ut']
                : null,
            $isPersonalBoard && $task['is_delegator'] && $column !== 'done' && ! $ticketId
                ? ['undo', 'wire:click', "undoAssignment($taskId)", 'لغو واگذاری', 'undo', 'neu']
                : null,
            $canDelete && ! $ticketId && ! $isArchived
                ? ['delete', 'x-on:click', confirmDialog('deleteTask', 'حذف وظیفه', 'این وظیفه حذف خواهد شد. مطمئن هستید؟', $taskId, 'dispatch', 'danger'), 'حذف', 'delete', 'err']
                : null,
            ['k' => 'reminder', 'show' => $isPersonalBoard],
        ]));

        return ['url' => static fn (string $path) => rtrim(asset('storage'), '/').'/'.$path]
            + self::CHROME
            + [
                'kind' => $kind,
                'urgencyChip' => $urgencyChip,
                'assignee' => $this->assignee($task, $activeTab, $userId),
                'showChips' => $showChips,
                'mainBtn' => $mainBtn,
                'canDelete' => $canDelete,
                'rail' => $rail,
            ];
    }

    private function assignee(array $task, ?string $activeTab, mixed $userId): ?array
    {
        return match (true) {
            $activeTab === 'my-tasks' => ($task['assignee_name'] && $task['user_id'] !== $userId)
                ? ['from', 'arrow_downward', 'sec', 'از: '.$task['delegator_name']]
                : null,
            $activeTab === 'assigned-tasks' => $task['assignee_name']
                ? ['to', 'arrow_upward', 'ter', 'به: '.$task['assignee_name']]
                : null,
            default => $task['assignee_name']
                ? ['plain', 'person', 'sec', $task['assignee_name']]
                : null,
        };
    }

    private function mainButton(array $task, bool $isPersonalBoard, bool $mayEdit, bool $canEdit, bool $isArchived, bool $frozen): ?array
    {
        $taskId = $task['id'];
        $ticketId = $task['ticket_id'] ?? null;

        if (! $isPersonalBoard) {
            return [
                'open',
                'x-on:click',
                "Livewire.dispatch('project-open-task', { taskId: $taskId })",
                $mayEdit ? 'ویرایش' : 'مشاهده',
                $mayEdit ? 'edit' : 'visibility',
                $mayEdit ? 'pri' : 'neu',
            ];
        }

        if ($canEdit) {
            return [
                'edit',
                'wire:click',
                "editTask($taskId)",
                $ticketId ? 'مشاهده' : 'ویرایش',
                $ticketId ? 'visibility' : 'edit',
                'pri',
            ];
        }

        return ($task['is_delegator'] || $frozen) && ! $isArchived
            ? ['view', 'wire:click', "viewTask($taskId)", 'مشاهده', 'visibility', 'neu']
            : null;
    }

    private function deadlineTitle(array $task, array $urgency): ?string
    {
        if (empty($task['deadline'])) {
            return null;
        }

        $parts = ['مهلت: '.($task['deadline_formatted'] ?? '')];

        if (($urgency['kind'] ?? null) === 'overdue') {
            $parts[] = 'مهلت این وظیفه گذشته است';
        } elseif (! empty($urgency['label'])) {
            $parts[] = $urgency['label'];
        }

        return implode("\n", $parts);
    }

    private function metaChips(array $task, array $detail): array
    {
        $schema = $task['project']['settings']['custom_schema'] ?? [];
        $chips = [];

        foreach ($detail['meta'] ?? [] as $key => $value) {
            if (! is_scalar($value) || $value === '') {
                continue;
            }

            $chips[] = [
                'key' => (string) $key,
                'label' => (string) ($schema[$key]['label'] ?? $key),
                'value' => (string) $value,
            ];
        }

        return $chips;
    }

    private function actionSourceChip(array $task, array $detail): ?array
    {
        $source = trim((string) ($detail['action_source'] ?? ''));
        $domain = trim((string) ($detail['action_source_domain'] ?? ''));

        if ($source === '' && $domain === '') {
            return null;
        }

        return [
            'label' => $source !== '' ? $source : $domain,
            'source' => $source,
            'domain' => $domain,
        ] + (empty($task['cycle']) ? [] : [
            'url' => route('projects', ['open' => $task['project_id'], 'tab' => 'workflow']),
            'locked' => (bool) $task['cycle']['is_current'],
        ]);
    }
}
