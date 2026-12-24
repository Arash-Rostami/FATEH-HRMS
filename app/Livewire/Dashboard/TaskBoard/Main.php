<?php

namespace App\Livewire\Dashboard\TaskBoard;

use App\Livewire\Dashboard\TaskBoard\Actions\ArchiveTaskAction;
use App\Livewire\Dashboard\TaskBoard\Actions\AssignTaskAction;
use App\Livewire\Dashboard\TaskBoard\Actions\BulkAssignTasksAction;
use App\Livewire\Dashboard\TaskBoard\Actions\BulkDeleteTasksAction;
use App\Livewire\Dashboard\TaskBoard\Actions\BulkMoveTasksAction;
use App\Livewire\Dashboard\TaskBoard\Actions\BuildTaskGanttAction;
use App\Livewire\Dashboard\TaskBoard\Actions\OrderTaskQueryAction;
use App\Livewire\Dashboard\TaskBoard\Actions\ShapeTaskRowsAction;
use App\Services\ProjectTask\CycleLinkResolver;
use App\Services\ProjectTask\CyclePriorityAction;
use App\Services\ProjectTask\LastTouchResolver;
use App\Livewire\Dashboard\TaskBoard\Actions\DeleteTaskAction;
use App\Livewire\Dashboard\TaskBoard\Actions\ExportTasksAction;
use App\Services\ProjectTask\ReorderTaskAction;
use App\Livewire\Dashboard\TaskBoard\Actions\UnarchiveTaskAction;
use App\Livewire\Dashboard\TaskBoard\Actions\UndoTaskAssignmentAction;
use App\Services\ProjectTask\UpdateTaskStatusAction;
use App\Enums\TaskStatus;
use App\Livewire\Dashboard\Dms\Presentation\DmsPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskBoardPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskDetailPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskListPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskTablePresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskTimelinePresenter;
use App\Models\Task;
use App\Models\TaskDetail;
use App\Models\User;
use App\Services\Cache\ModelCacheVersion;
use App\Services\ProjectTask\ReportingService;
use App\Services\ProjectTask\TaskMetrics;
use App\Support\TaskAccessPolicy;
use App\Traits\Livewire\BulkSelectsPeople;
use App\Traits\Livewire\FocusOnRecord;
use App\Traits\Livewire\HasDateSpan;
use App\Traits\Livewire\ManagesTaskModal;
use App\Values\CalendarRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Morilog\Jalali\Jalalian;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Lazy]
class Main extends Component
{
    use BulkSelectsPeople;
    use FocusOnRecord;
    use HasDateSpan;
    use ManagesTaskModal;
    use WithFileUploads;

    private const DONE_WINDOW_DAYS = 45;

    public array $staffMembers = [];
    public string $sort = '';
    public string $sortDir = 'asc';
    public array $tasks = ['todo' => [], 'in-progress' => [], 'pending' => [], 'done' => []];
    public array $totalCount = ['todo' => 0, 'in-progress' => 0, 'pending' => 0, 'done' => 0];
    public array $doneTotalCount = ['done' => 0];
    public array $page = ['todo' => 1, 'in-progress' => 1, 'pending' => 1, 'done' => 1];
    #[\Livewire\Attributes\Session]
    #[Url(as: 'tab')]
    public string $activeTab = 'my-tasks';
    #[Locked]
    public int $perPage = TaskBoardPresenter::CARD_PER_PAGE;
    #[Url(as: 'view', except: 'card')]
    public string $viewMode = 'card';
    #[Locked]
    public array $listLimit = ['todo' => TaskPresenter::LIST_STEP, 'in-progress' => TaskPresenter::LIST_STEP, 'pending' => TaskPresenter::LIST_STEP, 'done' => TaskPresenter::LIST_STEP];
    #[Locked]
    public string $tableTab = '';
    #[Locked]
    public int $tableLimit = TaskPresenter::TABLE_STEP;
    #[Locked]
    public int $ganttLimit = TaskPresenter::GANTT_STEP;
    #[Locked]
    public array $tableTasks = [];
    #[Locked]
    public int $tableTotal = 0;
    #[Locked]
    public array $openDetails = [];
    #[Locked]
    public ?array $todayTasks = null;
    #[Locked]
    public array $approvalTasks = [];
    #[Locked]
    public string $ganttNav = '';
    public bool $showAllDone = false;
    public bool $showArchived = false;
    public int $archivedCount = 0;
    #[Locked]
    public array $columns = ['todo', 'in-progress', 'pending', 'done'];
    #[Locked]
    public array $columnsToSelect = ['id', 'title', 'description', 'status', 'deadline', 'created_at', 'updated_at', 'archived_at', 'approved_at', 'user_id', 'assigned_to', 'ticket_id', 'project_id', 'labels', 'priority', 'rank'];
    #[Locked]
    public array $relationsToLoad = ['assignee:id,name', 'creator:id,name', 'project:id,name,owner_id,settings', 'detail:id,task_id,checklist,attachments,state,collaborators,responsible_user_id,department_id,project,unit,section,meta,action_source,action_source_domain', 'detail.responsibleUser:id,name'];
    #[Url(as: 'q', except: '')]
    public string $search = '';
    #[Url(as: 'deadline', except: '')]
    public string $deadlineFilter = '';
    #[Url(as: 'project')]
    public ?int $projectFilter = null;
    #[Url(as: 'priority', except: '')]
    public string $priorityFilter = '';
    #[Url(as: 'label', except: [])]
    public array $labelFilter = [];
    #[Url(as: 'responsible')]
    public ?int $responsibleFilter = null;
    #[Url(as: 'department')]
    public ?string $departmentFilter = null;
    #[Url(as: 'scheme', except: '')]
    public string $schemeFilter = '';
    #[Url(as: 'unit')]
    public ?string $unitFilter = null;
    #[Url(as: 'section')]
    public ?string $sectionFilter = null;
    #[Url(as: 'assignee')]
    public ?int $assigneeFilter = null;
    #[Url(as: 'actionSourceDomain', except: '')]
    public string $actionSourceDomainFilter = '';
    #[Url(as: 'actionSource', except: '')]
    public string $actionSourceFilter = '';
    public bool $selectionMode = false;

    public array $selectedTasks = [];

    public function addLabelFilter(string $label): void
    {
        if (in_array($label, $this->labelFilter, true)) return;

        $this->labelFilter[] = $label;
        $this->updatedLabelFilter();
    }

    public function toggleLabelFilter(string $label): void
    {
        $this->labelFilter = in_array($label, $this->labelFilter, true)
            ? array_values(array_diff($this->labelFilter, [$label]))
            : [...$this->labelFilter, $label];

        $this->updatedLabelFilter();
    }

    public function archiveTask(ArchiveTaskAction $action, int $taskId): void
    {
        if (!$action->execute($taskId)) return;

        $this->loadTasks();
        $this->dispatch('toast', message: 'وظیفه آرشیو شد.', type: 'success');
    }

    public function assignTask(AssignTaskAction $action, int $taskId, ?int $userId): void
    {
        $task = $action->execute($taskId, $userId);

        if (!$task) return;

        if ($userId && $userId !== auth()->id()) {
            $this->switchTab('assigned-tasks');
        } else {
            $this->loadTasks();
        }

        $this->dispatch('toast', message: 'مسئول انجام وظیفه تغییر کرد.', type: 'success');
    }

    public function bulkAssign(BulkAssignTasksAction $action, ?int $userId): void
    {
        $total = count($this->selectedTasks);
        $this->bulkToast($action->execute($this->selectedTasks, $userId), $total, 'ارجاع داده شد');
    }

    public function bulkDelete(BulkDeleteTasksAction $action): void
    {
        $total = count($this->selectedTasks);
        $this->bulkToast($action->execute($this->selectedTasks), $total, 'حذف شد');
    }

    public function bulkMoveStatus(BulkMoveTasksAction $action, string $status): void
    {
        $total = count($this->selectedTasks);
        $result = $action->execute($this->selectedTasks, $status);
        $this->bulkToast($result['moved'], $total, 'منتقل شد', $result['skipped']);
    }

    private function bulkToast(int $count, int $total, string $verb, int $noState = 0): void
    {
        $this->selectedTasks = [];
        $this->loadTasks();

        $message = $count > 0
            ? convertToPersian($count) . ' از ' . convertToPersian($total) . ' وظیفه ' . $verb . '.'
            : 'هیچ وظیفه‌ای تغییر نکرد.';

        if ($noState > 0) {
            $message .= ' ' . convertToPersian($noState) . ' مورد جابه‌جا نشد؛ نتیجهٔ کار انتخاب نشده یا وظیفه پس از تأیید قفل شده است.';
        }

        $this->dispatch('toast', message: $message, type: $count > 0 && $noState === 0 ? 'success' : 'error');
    }

    public function cyclePriority(CyclePriorityAction $action, int $taskId): void
    {
        if ($action->execute($taskId)) $this->loadTasks();
    }

    #[Computed]
    public function deadlineFilterCounts(): array
    {
        return app(ReportingService::class)->boardDeadlineCounts($this->scopedQuery(withDeadlineFilter: false));
    }

    #[Computed]
    public function isMyTasks(): bool
    {
        return $this->activeTab === 'my-tasks';
    }

    #[\Livewire\Attributes\Locked]
    public int $activeFilterCount = 0;

    private function computeActiveFilterCount(): int
    {
        return collect([
            $this->deadlineFilter !== '',
            $this->projectFilter !== null,
            $this->priorityFilter !== '',
            $this->labelFilter !== [],
            $this->responsibleFilter !== null,
            $this->departmentFilter !== null,
            $this->schemeFilter !== '',
            $this->unitFilter !== null,
            $this->sectionFilter !== null,
            $this->assigneeFilter !== null,
            $this->actionSourceDomainFilter !== '',
            $this->actionSourceFilter !== '',
        ])->filter()->count();
    }

    public function sortBy(string $column): void
    {
        if (!array_key_exists($column, OrderTaskQueryAction::COLUMNS)) {
            return;
        }

        if ($this->sort === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->sortDir = 'asc';
        }

        $this->resetPaging();
        $this->loadTasks();
    }

    public function resetSort(): void
    {
        $this->sort = '';
        $this->sortDir = 'asc';
        $this->resetPaging();
        $this->loadTasks();
    }

    private function orderColumn(Builder $query, bool $isDone): void
    {
        app(OrderTaskQueryAction::class)->execute($query, $this->sort, $this->sortDir, $isDone, $this->showArchived);
    }

    protected function afterDateSpanChange(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function clearFilters(): void
    {
        $this->deadlineFilter = '';
        $this->projectFilter = null;
        $this->priorityFilter = '';
        $this->labelFilter = [];
        $this->responsibleFilter = null;
        $this->departmentFilter = null;
        $this->schemeFilter = '';
        $this->unitFilter = null;
        $this->sectionFilter = null;
        $this->assigneeFilter = null;
        $this->actionSourceDomainFilter = '';
        $this->actionSourceFilter = '';

        $this->resetPaging();
        $this->loadTasks();
    }

    public function deleteTask(DeleteTaskAction $action, int $taskId): void
    {
        if (!$action->execute($taskId)) {
            $this->refuseIfCycleLocked(Task::find($taskId));
            return;
        }

        $this->loadTasks();
        $this->dispatch('toast', message: 'وظیفه حذف شد.', type: 'success');
    }

    public function exportTasks(ExportTasksAction $action): StreamedResponse
    {
        return $action->execute((int)auth()->id());
    }

    protected function restoreAfterFocus(): void
    {
        $this->loadTasks();
    }

    public function jumpToPage(string $column, int $target): void
    {
        if (!isset($this->page[$column])) return;

        $lastPage = max(1, (int)ceil($this->totalCount[$column] / $this->perPage));
        $this->page[$column] = max(1, min($target, $lastPage));
        $this->loadTasks();
    }

    private function personalTaskScope(): \Closure
    {
        $userId = auth()->id();

        return fn(Builder $q) => $q->where(fn(Builder $w) => $w->ownedBy($userId)->orWhere('user_id', $userId));
    }

    #[Computed]
    public function schemeOptions(): array
    {
        return app(ReportingService::class)->boardSchemeOptions($this->personalTaskScope(), 'u' . auth()->id());
    }

    #[Computed]
    public function unitOptions(): array
    {
        return app(ReportingService::class)->boardUnitOptions($this->personalTaskScope(), 'u' . auth()->id());
    }

    #[Computed]
    public function sectionOptions(): array
    {
        return app(ReportingService::class)->boardSectionOptions($this->personalTaskScope(), 'u' . auth()->id());
    }

    #[Computed]
    public function assigneeOptions(): array
    {
        return app(ReportingService::class)->boardAssigneeOptions($this->personalTaskScope(), 'u' . auth()->id());
    }

    #[Computed]
    public function actionSourceDomainOptions(): array
    {
        return app(ReportingService::class)->boardActionSourceDomainOptions($this->personalTaskScope(), 'u' . auth()->id());
    }

    #[Computed]
    public function actionSourceOptions(): array
    {
        return app(ReportingService::class)->boardActionSourceOptions(
            $this->personalTaskScope(),
            'u' . auth()->id(),
            $this->actionSourceDomainFilter !== '' ? $this->actionSourceDomainFilter : null
        );
    }

    protected function bulkSelectTargets(): array
    {
        return ['form.collaborators'];
    }

    protected function canBulkSelect(string $property): bool
    {
        return !$this->isReadOnly;
    }

    protected function bulkPeoplePool(string $property, ?string $dept = null): array
    {
        return $this->taskModalPeoplePool($dept);
    }

    public function loadTasks(): void
    {
        $baseQuery = $this->scopedQuery();

        $doneWindow = $this->doneWindowScope();
        $archivedScope = $this->archivedScope();

        $counts = (clone $baseQuery)
            ->where(fn(Builder $q) => $q
                ->where('status', '!=', TaskStatus::Done->value)
                ->orWhere(fn(Builder $done) => $done->where('status', TaskStatus::Done->value)->tap($archivedScope)))
            ->groupBy('status')
            ->when($doneWindow !== null,
                fn(Builder $q) => $q->selectRaw('status, COUNT(*) as aggregate, SUM(updated_at >= ?) as windowed', [now()->subDays(self::DONE_WINDOW_DAYS)]),
                fn(Builder $q) => $q->selectRaw('status, COUNT(*) as aggregate'),
            )
            ->get();

        $doneRow = $counts->firstWhere('status', TaskStatus::Done->value);
        $doneTotal = (int)($doneRow?->aggregate ?? 0);

        $this->archivedCount = ModelCacheVersion::remember(
            Task::class,
            'archived:' . auth()->id() . ':' . $this->activeTab,
            now()->addSeconds(60),
            fn() => $this->tabQuery()->where('status', TaskStatus::Done->value)->whereNotNull('archived_at')->count(),
        );

        $this->doneTotalCount['done'] = $doneTotal;
        $this->totalCount['done'] = $doneWindow === null ? $doneTotal : (int)($doneRow?->windowed ?? 0);

        $counts = $counts->pluck('aggregate', 'status');

        $columnResults = [];
        $boardMode = in_array($this->viewMode, ['card', 'list'], true);
        $isList = $this->viewMode === 'list';

        foreach ($this->columns as $column) {
            $isDone = $column === TaskStatus::Done->value;

            if (!$isDone) {
                $this->totalCount[$column] = $counts->get($column, 0);
            }

            $lastPage = max(1, (int) ceil($this->totalCount[$column] / $this->perPage));
            if ($this->page[$column] > $lastPage) {
                $this->page[$column] = $lastPage;
            }

            if (!$boardMode || !$this->totalCount[$column]) {
                continue;
            }

            $columnResults[$column] = (clone $baseQuery)
                ->where('status', $column)
                ->when($isDone, $archivedScope)
                ->when($isDone && $doneWindow, $doneWindow)
                ->tap(fn($q) => $this->orderColumn($q, $isDone))
                ->skip($isList ? 0 : ($this->page[$column] - 1) * $this->perPage)
                ->take($isList ? $this->listLimit[$column] : $this->perPage)
                ->withCount(['replies' => fn($q) => $q->whereIn('type', ['comment', 'attachment'])])
                ->get($this->columnsToSelect);
        }

        $tableRows = $this->viewMode === 'table'
            ? $this->tableRows($baseQuery, $archivedScope, $doneWindow)
            : new EloquentCollection();

        $this->tableTotal = $this->tableTab === '' ? array_sum($this->totalCount) : (int) ($this->totalCount[$this->tableTab] ?? 0);

        $allTasks = new EloquentCollection(array_merge($tableRows->all(), ...array_values(array_map(fn($c) => $c->all(), $columnResults))));
        $allTasks->load($this->relationsToLoad);

        $collaboratorLookup = $this->collaboratorLookup($allTasks);
        $lastTouchLookup = app(LastTouchResolver::class)->resolve($allTasks->pluck('id')->all());
        $cycleLookup = app(CycleLinkResolver::class)->prime($allTasks);

        $shape = app(ShapeTaskRowsAction::class);

        foreach ($this->columns as $column) {
            $this->tasks[$column] = $shape->execute($columnResults[$column] ?? new EloquentCollection(), $collaboratorLookup, $lastTouchLookup, $cycleLookup);
        }

        $this->tableTasks = $shape->execute($tableRows, $collaboratorLookup, $lastTouchLookup, $cycleLookup);
    }

    private function tableRows(Builder $baseQuery, callable $archivedScope, ?callable $doneWindow): EloquentCollection
    {
        return (clone $baseQuery)
            ->where(fn(Builder $q) => $q
                ->where('status', '!=', TaskStatus::Done->value)
                ->orWhere(fn(Builder $done) => $done->where('status', TaskStatus::Done->value)
                    ->tap($archivedScope)
                    ->when($doneWindow !== null, $doneWindow)))
            ->when($this->tableTab !== '', fn(Builder $q) => $q->where('status', $this->tableTab))
            ->tap(fn($q) => $this->orderColumn($q, $this->tableTab === TaskStatus::Done->value))
            ->take($this->tableLimit)
            ->withCount(['replies' => fn($q) => $q->whereIn('type', ['comment', 'attachment'])])
            ->get($this->columnsToSelect);
    }

    private function resetPaging(): void
    {
        $this->page = array_fill_keys($this->columns, 1);
        $this->listLimit = array_fill_keys($this->columns, TaskPresenter::LIST_STEP);
        $this->tableLimit = TaskPresenter::TABLE_STEP;
        $this->ganttLimit = TaskPresenter::GANTT_STEP;
        $this->openDetails = [];
    }

    public function toggleDetail(int $taskId): void
    {
        if (isset($this->openDetails[$taskId])) {
            unset($this->openDetails[$taskId]);

            return;
        }

        $visible = array_column(array_merge($this->tableTasks, ...array_values($this->tasks)), 'id');

        if (!in_array($taskId, $visible, true)) return;

        $this->openDetails = array_slice($this->openDetails + [$taskId => true], -20, null, true);
    }

    private function resetDonePaging(): void
    {
        $this->page['done'] = 1;
        $this->listLimit['done'] = TaskPresenter::LIST_STEP;
        $this->tableLimit = TaskPresenter::TABLE_STEP;
        $this->ganttLimit = TaskPresenter::GANTT_STEP;
        $this->openDetails = [];
    }

    public function setViewMode(string $mode): void
    {
        if ($mode === $this->viewMode) return;

        $this->viewMode = $mode;
        $this->switchViewMode();
    }

    public function updatedViewMode(): void
    {
        $this->switchViewMode();
    }

    private function switchViewMode(): void
    {
        $this->viewMode = $this->clampViewMode($this->viewMode);

        if ($this->viewMode === 'timeline') {
            $this->selectionMode = false;
        }

        $this->selectedTasks = [];
        $this->resetPaging();
        $this->loadTasks();
    }

    private function clampViewMode(string $mode): string
    {
        $allowed = array_values(array_filter(array_column((new TaskBoardPresenter())->viewModes(), 'value'), fn(string $view) => !tenantOff('taskboard:' . $view)));

        return in_array($mode, $allowed, true) ? $mode : ($allowed[0] ?? 'card');
    }

    public function loadMoreGroup(string $column): void
    {
        if (!in_array($column, $this->columns, true)) return;

        $this->listLimit[$column] = min($this->listLimit[$column] + TaskPresenter::LIST_STEP, max(TaskPresenter::LIST_STEP, (int) $this->totalCount[$column]));
        $this->loadTasks();
    }

    public function loadToday(): void
    {
        $presenter = new TaskBoardPresenter();
        $userId = auth()->id();
        $queue = fn(Builder $query) => $query->with($this->relationsToLoad)->get($this->columnsToSelect);

        $this->todayTasks = $presenter->todayRows($queue(Task::query()->onTab($userId, 'my-tasks')->todayQueue()));
        $this->approvalTasks = $presenter->todayRows($queue(Task::query()->pendingApprovalOf($userId)->oldest('updated_at')->limit(Task::TODAY_LIMIT)));
    }

    public function openTask(int $taskId): void
    {
        $task = Task::find($taskId);

        if (!$task) return;

        $task->can_change_status && !$task->is_frozen && !$task->is_archived ? $this->editTask($taskId) : $this->viewTask($taskId);
    }

    public function setTableTab(string $tab): void
    {
        if ($tab !== '' && !in_array($tab, $this->columns, true)) return;

        $this->tableTab = $tab;
        $this->tableLimit = TaskPresenter::TABLE_STEP;
        $this->selectedTasks = [];
        $this->openDetails = [];
        $this->loadTasks();
    }

    public function loadMoreTable(): void
    {
        $this->tableLimit = min($this->tableLimit + TaskPresenter::TABLE_STEP, max(TaskPresenter::TABLE_STEP, $this->tableTotal));
        $this->loadTasks();
    }

    public function loadMoreGantt(): void
    {
        $this->ganttLimit = min($this->ganttLimit + TaskPresenter::GANTT_STEP, TaskPresenter::GANTT_CAP);
    }

    public function ganttPrev(): void
    {
        $this->ganttNav = CalendarRange::advanceMonths($this->ganttNav, -1);
        $this->ganttLimit = TaskPresenter::GANTT_STEP;
    }

    public function ganttNext(): void
    {
        $this->ganttNav = CalendarRange::advanceMonths($this->ganttNav, 1);
        $this->ganttLimit = TaskPresenter::GANTT_STEP;
    }

    public function ganttToday(): void
    {
        $this->ganttNav = Jalalian::now()->format('Y-m-d');
        $this->ganttLimit = TaskPresenter::GANTT_STEP;
    }

    #[Computed]
    public function ganttLabel(): string
    {
        return CalendarRange::fromNavigation($this->ganttNav, 'month')->jalaliLabel();
    }

    #[Computed]
    public function ganttRows(): array
    {
        if ($this->viewMode !== 'timeline') {
            return ['rows' => [], 'daysCount' => 0, 'dayNumbers' => [], 'today' => '', 'todayIndex' => null, 'projectDeadline' => null, 'projectDeadlineIndex' => null, 'hasAnyTask' => false, 'truncated' => false];
        }

        return app(BuildTaskGanttAction::class)->execute($this->scopedQuery(), $this->ganttNav, $this->showArchived, $this->ganttLimit);
    }

    public function mount(): void
    {
        if (!in_array($this->activeTab, ['my-tasks', 'assigned-tasks'], true)) {
            $this->activeTab = 'my-tasks';
        }

        $this->viewMode = $this->clampViewMode($this->viewMode);

        if ($this->viewMode === 'card' && request()->header('Sec-CH-UA-Mobile') === '?1' && !str_contains((string) request()->header('Referer'), 'view=')) {
            $this->viewMode = 'list';
        }

        $this->staffMembers = User::getCachedActiveOptions()
            ->map(fn($name, $id) => ['id' => $id, 'full_name' => $name])
            ->values()
            ->toArray();
        $this->ganttNav = Jalalian::now()->format('Y-m-d');
        $this->loadTasks();
    }

    public function nextPage(string $column): void
    {
        if (!in_array($column, $this->columns, true)) return;

        if ($this->page[$column] < ceil($this->totalCount[$column] / $this->perPage)) {
            $this->page[$column]++;
            $this->loadTasks();
        }
    }

    public function prevPage(string $column): void
    {
        if (!in_array($column, $this->columns, true)) return;

        if ($this->page[$column] > 1) {
            $this->page[$column]--;
            $this->loadTasks();
        }
    }

    public function render()
    {
        $this->activeFilterCount = $this->computeActiveFilterCount();
        $this->viewMode = $this->clampViewMode($this->viewMode);

        $presenter = new TaskBoardPresenter();
        $listPresenter = $this->viewMode === 'list' ? new TaskListPresenter() : null;
        $tablePresenter = $this->viewMode === 'table' ? new TaskTablePresenter($presenter) : null;
        $detailPresenter = $listPresenter || $tablePresenter ? new TaskDetailPresenter($presenter) : null;

        return view('livewire.dashboard.taskboard', [
            'presenter' => $presenter,
            'dmsPresenter' => new DmsPresenter(),
            'config' => $presenter->columnConfig(),
            'listPresenter' => $listPresenter,
            'tablePresenter' => $tablePresenter,
            'detailPresenter' => $detailPresenter,
            'timelinePresenter' => $this->viewMode === 'timeline' ? new TaskTimelinePresenter() : null,
        ])
            ->extends('layouts.app')
            ->section('content');
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.taskboard.placeholder', ['view' => request()->query('view', 'card')])
            ->extends('layouts.app')
            ->section('content');
    }

    public function reorderTask(ReorderTaskAction $action, int $taskId, ?int $beforeTaskId, ?string $targetStatus = null, ?string $version = null): void
    {
        $task = Task::query()->visibleTo(auth()->user())->with('project:id,owner_id,settings', 'detail:id,task_id,state,collaborators,responsible_user_id')->find($taskId);

        if (!$task) return;

        if ($version !== null && $task->version !== $version) {
            $this->loadTasks();
            $this->dispatch('toast', message: 'این وظیفه تغییر کرده است؛ صفحه به‌روزرسانی شد.', type: 'error');
            return;
        }

        if (!$action->execute($task, $beforeTaskId, $targetStatus)) {
            $this->dispatch('toast', message: 'پیش از انتقال به «انجام‌شده»، در «اقدام و پیگیری» نتیجهٔ کار را انتخاب و ذخیره کنید.', type: 'error');
            return;
        }

        $this->loadTasks();
    }

    public function setDeadlineFilter(string $filter): void
    {
        if (!in_array($filter, ['', 'overdue', 'today', 'week'], true)) {
            return;
        }

        $this->deadlineFilter = $this->deadlineFilter === $filter ? '' : $filter;
        $this->resetPaging();
        $this->loadTasks();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab === 'assigned-tasks' ? $tab : 'my-tasks';
        $this->resetPaging();
        $this->showAllDone = false;
        $this->showArchived = false;
        $this->selectedTasks = [];
        $this->loadTasks();
    }

    public function toggleSelectionMode(): void
    {
        $this->selectionMode = !$this->selectionMode;
        $this->selectedTasks = [];
    }

    public function toggleShowAllDone(): void
    {
        $this->showAllDone = !$this->showAllDone;
        $this->showArchived = false;
        $this->resetDonePaging();
        $this->loadTasks();
    }

    public function toggleShowArchived(): void
    {
        $this->showArchived = !$this->showArchived;
        $this->showAllDone = false;
        $this->resetDonePaging();
        $this->loadTasks();
    }

    public function toggleSelectAll(): void
    {
        $visible = array_column($this->tableTasks, 'id');

        $this->selectedTasks = $visible !== [] && array_diff($visible, $this->selectedTasks) === [] ? [] : $visible;
    }

    public function toggleTaskSelection(int $taskId): void
    {
        if (in_array($taskId, $this->selectedTasks, true)) {
            $this->selectedTasks = array_values(array_diff($this->selectedTasks, [$taskId]));
        } else {
            $this->selectedTasks[] = $taskId;
        }
    }

    public function unarchiveTask(UnarchiveTaskAction $action, int $taskId): void
    {
        if (!$action->execute($taskId)) return;

        $this->loadTasks();
        $this->dispatch('toast', message: 'وظیفه از آرشیو خارج شد.', type: 'success');
    }

    public function undoAssignment(UndoTaskAssignmentAction $action, int $taskId): void
    {
        if ($action->execute($taskId)) {
            $this->switchTab('my-tasks');
        }
    }

    public function updateTaskStatus(UpdateTaskStatusAction $action, int $taskId, string $newColumn, ?string $version = null): void
    {
        if ($newColumn === TaskStatus::Done->value
            && empty(TaskDetail::where('task_id', $taskId)->value('state'))
            && ($task = Task::find($taskId))
            && TaskAccessPolicy::canMove($task, auth()->user())) {
            $this->dispatch('toast', message: 'پیش از انتقال به «انجام‌شده»، در «اقدام و پیگیری» نتیجهٔ کار را انتخاب و ذخیره کنید.', type: 'error');
            return;
        }

        $moved = $action->execute($taskId, $newColumn, $version);

        if ($moved === null) {
            $this->dispatch('toast', message: 'این وظیفه تغییر کرده است؛ صفحه به‌روزرسانی شد.', type: 'error');
        }

        if ($moved !== false) $this->loadTasks();
    }

    public function updatedLabelFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedDeadlineFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedProjectFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedResponsibleFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedSchemeFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedUnitFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedSectionFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedAssigneeFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedActionSourceDomainFilter(): void
    {
        $this->actionSourceFilter = '';
        unset($this->actionSourceOptions);
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedActionSourceFilter(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    public function updatedSearch(): void
    {
        $this->resetPaging();
        $this->loadTasks();
    }

    protected function recordFocusType(): string
    {
        return 'task';
    }

    protected function refreshAfterTaskSave(): void
    {
        $this->loadTasks();
    }

    private function archivedScope(): callable
    {
        return function (Builder $query) {
            if ($this->search !== '') {
                return;
            }

            $query->when(
                $this->showArchived,
                fn(Builder $q) => $q->whereNotNull('archived_at'),
                fn(Builder $q) => $q->whereNull('archived_at'),
            );
        };
    }

    private function doneWindowScope(): ?callable
    {
        if ($this->showAllDone || $this->showArchived || $this->search !== '' || $this->open) {
            return null;
        }

        $threshold = now()->subDays(self::DONE_WINDOW_DAYS);

        return fn(Builder $query) => $query->where('updated_at', '>=', $threshold);
    }

    private function tabQuery(): Builder
    {
        return Task::query()->onTab(auth()->id(), $this->activeTab);
    }

    private function scopedQuery(bool $withDeadlineFilter = true): Builder
    {
        if ($this->open) {
            $focusedTask = Task::with('detail')->find($this->open);
            $visible = $focusedTask && TaskAccessPolicy::canView($focusedTask, auth()->user());

            return Task::query()->where('id', $visible ? $this->open : 0);
        }

        return $this->tabQuery()
            ->when($this->search !== '', fn($q) => $q->where(fn($sub) => $sub
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('description', 'like', "%{$this->search}%")
            ))
            ->when($this->dateSpan(), fn($q, $span) => $q->whereBetween($span[0], [$span[1], $span[2]]))
            ->when($withDeadlineFilter && $this->deadlineFilter !== '', fn($q) => $q
                ->whereNotNull('deadline')
                ->whereNull('archived_at')
                ->where('status', '!=', TaskStatus::Done->value)
                ->tap(TaskMetrics::deadlineFilterScope($this->deadlineFilter)))
            ->when($this->projectFilter, fn($q) => $q->where('project_id', $this->projectFilter))
            ->when($this->priorityFilter !== '', fn($q) => $q->where('priority', $this->priorityFilter))
            ->when(!empty($this->labelFilter), fn(Builder $q) => $q->labelFilter($this->labelFilter))
            ->when(
                $this->responsibleFilter || $this->departmentFilter || $this->schemeFilter !== '' || $this->unitFilter || $this->sectionFilter || $this->actionSourceDomainFilter !== '' || $this->actionSourceFilter !== '',
                fn(Builder $q) => $q->whereHas('detail', fn(Builder $dq) => $dq
                    ->when($this->responsibleFilter, fn(Builder $q2) => $q2->where('responsible_user_id', $this->responsibleFilter))
                    ->when($this->departmentFilter, fn(Builder $q2) => $q2->where('department_id', $this->departmentFilter))
                    ->when($this->schemeFilter !== '', fn(Builder $q2) => $q2->where('scheme', $this->schemeFilter))
                    ->when($this->unitFilter, fn(Builder $q2) => $q2->where('unit', $this->unitFilter))
                    ->when($this->sectionFilter, fn(Builder $q2) => $q2->where('section', $this->sectionFilter))
                    ->when($this->actionSourceDomainFilter !== '', fn(Builder $q2) => $q2->where('action_source_domain', $this->actionSourceDomainFilter))
                    ->when($this->actionSourceFilter !== '', fn(Builder $q2) => $q2->where('action_source', $this->actionSourceFilter))
                )
            )
            ->when($this->assigneeFilter, fn($q) => $q->where('assigned_to', $this->assigneeFilter));
    }
}
