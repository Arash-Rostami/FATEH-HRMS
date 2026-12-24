<?php

namespace App\Livewire\Dashboard\Project;

use App\Enums\TaskStatus;
use App\Livewire\Dashboard\Dms\Presentation\DmsPresenter;
use App\Livewire\Dashboard\Project\Presentation\ProjectPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskBoardPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskDetailPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskListPresenter;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskPresenter;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectTask\BoardCollaboratorResolver;
use App\Services\ProjectTask\CycleLinkResolver;
use App\Services\ProjectTask\ApproveTaskAction;
use App\Services\ProjectTask\CyclePriorityAction;
use App\Services\ProjectTask\LastTouchResolver;
use App\Services\ProjectTask\ReopenTaskAction;
use App\Services\ProjectTask\ReorderTaskAction;
use App\Services\ProjectTask\ReportingService;
use App\Services\ProjectTask\TaskMetrics;
use App\Services\ProjectTask\UpdateTaskStatusAction;
use App\Livewire\Dashboard\TaskBoard\Actions\UnarchiveTaskAction;
use App\Support\TaskAccessPolicy;
use App\Traits\Livewire\GuardsProjectAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Defer;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Defer]
class Kanban extends Component
{
    use GuardsProjectAccess;

    private const KANBAN_COLUMNS =['todo', 'in-progress', 'pending', 'done'];
    private const VIEWS = ['card', 'list'];
    private const KANBAN_COLUMNS_TO_SELECT = ['id', 'title', 'description', 'status', 'deadline', 'created_at', 'updated_at', 'archived_at', 'approved_at', 'user_id', 'assigned_to', 'ticket_id', 'project_id', 'labels', 'priority', 'rank'];
    private const KANBAN_RELATIONS = ['assignee:id,name', 'creator:id,name', 'project:id,name,owner_id,settings', 'detail:id,task_id,checklist,attachments,state,collaborators,responsible_user_id,department_id,meta,action_source,action_source_domain,project,unit,section', 'detail.responsibleUser:id,name'];

    #[Locked]
    public ?int $activeProjectId = null;

    public string $kanbanSearch = '';
    public string $kanbanDeadlineFilter = '';
    public string $kanbanPriorityFilter = '';
    public array $kanbanLabelFilter = [];
    public string $kanbanSchemeFilter = '';
    public ?string $kanbanUnitFilter = null;
    public ?string $kanbanSectionFilter = null;
    public ?string $kanbanDepartmentFilter = null;
    public ?int $kanbanResponsibleFilter = null;
    public ?int $kanbanAssigneeFilter = null;
    public int $archivedCount = 0;
    public bool $showArchive = false;

    #[Url(as: 'view', except: '')]
    public string $viewMode = '';

    #[Locked]
    public array $listLimit = [];

    public array $page = ['todo' => 1, 'in-progress' => 1, 'pending' => 1, 'done' => 1];

    public function mount(?int $activeProjectId = null): void
    {
        $this->activeProjectId = $activeProjectId;
        $this->resolveView();
    }

    private function resolveView(): void
    {
        if (!in_array($this->viewMode, self::VIEWS, true)) {
            $this->viewMode = 'list';
        }

        $this->listLimit = $this->listLimit ?: array_fill_keys(self::KANBAN_COLUMNS, TaskPresenter::LIST_STEP);
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, self::VIEWS, true) ? $mode : 'card';
        $this->listLimit = array_fill_keys(self::KANBAN_COLUMNS, TaskPresenter::LIST_STEP);
        $this->page = array_fill_keys(self::KANBAN_COLUMNS, 1);
        $this->loadKanbanBoard();
    }

    public function loadMoreGroup(string $column): void
    {
        if (!in_array($column, self::KANBAN_COLUMNS, true)) {
            return;
        }

        $step = TaskPresenter::LIST_STEP;
        $this->listLimit[$column] = min(($this->listLimit[$column] ?? $step) + $step, max($step, $this->statusCounts[$column] ?? 0));
        unset($this->kanbanBoard);
    }

    private function lastPage(string $column): int
    {
        return max(1, (int) ceil(($this->statusCounts[$column] ?? 0) / TaskBoardPresenter::CARD_PER_PAGE));
    }

    public function nextPage(string $column): void
    {
        $this->jumpToPage($column, ($this->page[$column] ?? 1) + 1);
    }

    public function prevPage(string $column): void
    {
        $this->jumpToPage($column, ($this->page[$column] ?? 1) - 1);
    }

    public function jumpToPage(string $column, int $target): void
    {
        if (!in_array($column, self::KANBAN_COLUMNS, true)) {
            return;
        }

        $this->page[$column] = max(1, min($target, $this->lastPage($column)));
        unset($this->kanbanBoard);
    }

    #[Computed]
    public function statusCounts(): array
    {
        if (!$this->activeProjectId) {
            return array_fill_keys(self::KANBAN_COLUMNS, 0);
        }

        $counts = $this->kanbanScopedQuery()
            ->whereIn('status', self::KANBAN_COLUMNS)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(self::KANBAN_COLUMNS)->mapWithKeys(fn(string $column) => [$column => (int) ($counts[$column] ?? 0)])->all();
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.project.kanban.placeholder', ['view' => request()->query('view')]);
    }

    #[Computed]
    public function taskBoardPresenter(): TaskBoardPresenter
    {
        return new TaskBoardPresenter();
    }

    #[Computed]
    public function dmsPresenter(): DmsPresenter
    {
        return new DmsPresenter();
    }

    #[Computed]
    public function project(): ?Project
    {
        return $this->activeProjectId ? Project::find($this->activeProjectId, ['id', 'owner_id', 'member_ids', 'departments']) : null;
    }

    #[Computed]
    public function staffMembers(): array
    {
        return collect($this->project?->charter()->rosterOptions() ?? [])
            ->map(fn($name, $id) => ['id' => $id, 'full_name' => $name])
            ->values()
            ->toArray();
    }

    #[Computed]
    public function departmentOptions(): array
    {
        return Department::getCachedOptions()->toArray();
    }

    public function loadKanbanBoard(): void
    {
        unset($this->kanbanBoard, $this->statusCounts);
    }

    #[Computed]
    public function kanbanBoard(): array
    {
        $empty = ['todo' => [], 'in-progress' => [], 'pending' => [], 'done' => []];

        if (!$this->activeProjectId) {
            return ['tasks' => $empty, 'totalCount' => ['todo' => 0, 'in-progress' => 0, 'pending' => 0, 'done' => 0]];
        }

        $this->archivedCount = Task::where('project_id', $this->activeProjectId)
            ->where('status', TaskStatus::Done->value)
            ->whereNotNull('archived_at')
            ->count();

        $isList = $this->viewMode === 'list';
        $ordered = fn() => $this->kanbanScopedQuery()
            ->orderByRaw('`rank` IS NULL, `rank`')
            ->orderBy('created_at', 'desc')
            ->withCount(['replies' => fn($q) => $q->whereIn('type', ['comment', 'attachment'])]);

        $tasks = new EloquentCollection();

        foreach (self::KANBAN_COLUMNS as $column) {
            $this->page[$column] = max(1, min((int) ($this->page[$column] ?? 1), $this->lastPage($column)));

            if (!($this->statusCounts[$column] ?? 0)) {
                continue;
            }

            $tasks = $tasks->concat($ordered()
                ->where('status', $column)
                ->skip($isList ? 0 : ($this->page[$column] - 1) * TaskBoardPresenter::CARD_PER_PAGE)
                ->take($isList ? ($this->listLimit[$column] ?? TaskPresenter::LIST_STEP) : TaskBoardPresenter::CARD_PER_PAGE)
                ->get(self::KANBAN_COLUMNS_TO_SELECT));
        }

        $tasks->load(self::KANBAN_RELATIONS);

        $collaboratorLookup = app(BoardCollaboratorResolver::class)->resolve($tasks);
        $lastTouchLookup = app(LastTouchResolver::class)->resolve($tasks->pluck('id')->all());
        $cycleLookup = app(CycleLinkResolver::class)->prime($tasks);

        $kanbanTasks = $empty;

        foreach ($tasks as $task) {
            if (!array_key_exists($task->status, $kanbanTasks)) {
                continue;
            }

            $data = $task->toArray();

            if ($data['detail'] !== null) {
                $data['detail']['collaborator_users'] = collect($task->detail->collaborators ?? [])
                    ->map(fn($id) => $collaboratorLookup[$id] ?? null)
                    ->filter()
                    ->values()
                    ->all();
            }

            $data['last_touched'] = $lastTouchLookup[$task->id] ?? null;
            $data['cycle'] = $cycleLookup[$task->id] ?? null;

            $kanbanTasks[$task->status][] = $data;
        }

        return [
            'tasks' => $kanbanTasks,
            'totalCount' => $this->statusCounts,
        ];
    }

    private function kanbanScopedQuery(): Builder
    {
        return Task::query()
            ->where('project_id', $this->activeProjectId)
            ->whereNull('archived_at')
            ->when($this->kanbanSearch !== '', fn(Builder $q) => $q->where(fn(Builder $sub) => $sub
                ->where('title', 'like', "%{$this->kanbanSearch}%")
                ->orWhere('description', 'like', "%{$this->kanbanSearch}%")
            ))
            ->when($this->kanbanDeadlineFilter !== '', fn(Builder $q) => $q
                ->whereNotNull('deadline')
                ->where('status', '!=', TaskStatus::Done->value)
                ->tap(TaskMetrics::deadlineFilterScope($this->kanbanDeadlineFilter)))
            ->when($this->kanbanPriorityFilter !== '', fn(Builder $q) => $q->where('priority', $this->kanbanPriorityFilter))
            ->when(!empty($this->kanbanLabelFilter), fn(Builder $q) => $q->labelFilter($this->kanbanLabelFilter))
            ->when(
                $this->kanbanResponsibleFilter || $this->kanbanDepartmentFilter || $this->kanbanSchemeFilter !== '' || $this->kanbanUnitFilter || $this->kanbanSectionFilter,
                fn(Builder $q) => $q->whereHas('detail', fn(Builder $dq) => $dq
                    ->when($this->kanbanResponsibleFilter, fn(Builder $q2) => $q2->where('responsible_user_id', $this->kanbanResponsibleFilter))
                    ->when($this->kanbanDepartmentFilter, fn(Builder $q2) => $q2->where('department_id', $this->kanbanDepartmentFilter))
                    ->when($this->kanbanSchemeFilter !== '', fn(Builder $q2) => $q2->where('scheme', $this->kanbanSchemeFilter))
                    ->when($this->kanbanUnitFilter, fn(Builder $q2) => $q2->where('unit', $this->kanbanUnitFilter))
                    ->when($this->kanbanSectionFilter, fn(Builder $q2) => $q2->where('section', $this->kanbanSectionFilter))
                )
            )
            ->when($this->kanbanAssigneeFilter, fn(Builder $q) => $q->ownedBy($this->kanbanAssigneeFilter));
    }

    private function visibleTasks(): Builder
    {
        return Task::visibleTo(auth()->user())->where('project_id', $this->activeProjectId);
    }

    #[Computed]
    public function kanbanDeadlineFilterCounts(): array
    {
        if (!$this->activeProjectId) {
            return ['overdue' => 0, 'today' => 0, 'week' => 0];
        }

        return app(ReportingService::class)->boardDeadlineCounts(
            Task::query()->where('project_id', $this->activeProjectId)
        );
    }

    #[Computed]
    public function kanbanActiveFilterCount(): int
    {
        return collect([
            $this->kanbanDeadlineFilter !== '',
            $this->kanbanPriorityFilter !== '',
            $this->kanbanLabelFilter !== [],
            $this->kanbanSchemeFilter !== '',
            $this->kanbanUnitFilter !== null,
            $this->kanbanSectionFilter !== null,
            $this->kanbanResponsibleFilter !== null,
            $this->kanbanDepartmentFilter !== null,
            $this->kanbanAssigneeFilter !== null,
        ])->filter()->count();
    }

    private function reloadKanbanFromFirstPage(): void
    {
        $this->page = array_fill_keys(self::KANBAN_COLUMNS, 1);
        $this->loadKanbanBoard();
    }

    public function toggleKanbanMine(): void
    {
        $this->kanbanAssigneeFilter = (int) $this->kanbanAssigneeFilter === (int) auth()->id() ? null : (int) auth()->id();
        $this->reloadKanbanFromFirstPage();
    }

    public function clearKanbanFilters(): void
    {
        $this->kanbanDeadlineFilter = '';
        $this->kanbanPriorityFilter = '';
        $this->kanbanLabelFilter = [];
        $this->kanbanSchemeFilter = '';
        $this->kanbanUnitFilter = null;
        $this->kanbanSectionFilter = null;
        $this->kanbanResponsibleFilter = null;
        $this->kanbanDepartmentFilter = null;
        $this->kanbanAssigneeFilter = null;

        $this->reloadKanbanFromFirstPage();
    }

    #[Computed]
    public function kanbanLabelOptions(): array
    {
        if (!$this->activeProjectId) {
            return [];
        }

        return app(ReportingService::class)->labelOptions($this->projectTaskScope(), 'p' . $this->activeProjectId, $this->activeProjectId);
    }

    #[Computed]
    public function archivedTasks(): array
    {
        if (!$this->activeProjectId) {
            return [];
        }

        return Task::where('project_id', $this->activeProjectId)
            ->where('status', TaskStatus::Done->value)
            ->whereNotNull('archived_at')
            ->orderByDesc('archived_at')
            ->with('project:id,owner_id')
            ->get(['id', 'title', 'archived_at', 'user_id', 'assigned_to', 'project_id'])
            ->map(fn(Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'archived_at' => toJalaliRelative($task->archived_at),
                'can_restore' => TaskAccessPolicy::canUnarchive($task, auth()->user()),
            ])->all();
    }

    public function unarchiveTask(UnarchiveTaskAction $action, int $taskId): void
    {
        $task = $this->visibleTasks()->find($taskId);

        if (!$task || !$action->execute($taskId)) {
            return;
        }

        unset($this->archivedTasks);
        $this->loadKanbanBoard();
        $this->dispatch('toast', message: 'وظیفه از آرشیو خارج شد', type: 'success');
    }

    private function projectTaskScope(): \Closure
    {
        $projectId = $this->activeProjectId;

        return fn(Builder $q) => $q->where('project_id', $projectId);
    }

    #[Computed]
    public function kanbanSchemeOptions(): array
    {
        if (!$this->activeProjectId) {
            return [];
        }

        return app(ReportingService::class)->boardSchemeOptions($this->projectTaskScope(), 'p' . $this->activeProjectId);
    }

    #[Computed]
    public function kanbanUnitOptions(): array
    {
        if (!$this->activeProjectId) {
            return [];
        }

        return app(ReportingService::class)->boardUnitOptions($this->projectTaskScope(), 'p' . $this->activeProjectId);
    }

    #[Computed]
    public function kanbanSectionOptions(): array
    {
        if (!$this->activeProjectId) {
            return [];
        }

        return app(ReportingService::class)->boardSectionOptions($this->projectTaskScope(), 'p' . $this->activeProjectId);
    }

    #[Computed]
    public function kanbanAssigneeOptions(): array
    {
        if (!$this->activeProjectId) {
            return [];
        }

        return app(ReportingService::class)->boardAssigneeOptions($this->projectTaskScope(), 'p' . $this->activeProjectId);
    }

    public function addKanbanLabelFilter(string $label): void
    {
        if (in_array($label, $this->kanbanLabelFilter, true)) {
            return;
        }

        $this->kanbanLabelFilter[] = $label;
        $this->reloadKanbanFromFirstPage();
    }

    public function toggleKanbanLabelFilter(string $label): void
    {
        $this->kanbanLabelFilter = in_array($label, $this->kanbanLabelFilter, true)
            ? array_values(array_diff($this->kanbanLabelFilter, [$label]))
            : [...$this->kanbanLabelFilter, $label];

        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanSearch(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanDeadlineFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanPriorityFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanLabelFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanSchemeFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanUnitFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanSectionFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanDepartmentFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanResponsibleFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function updatedKanbanAssigneeFilter(): void
    {
        $this->reloadKanbanFromFirstPage();
    }

    public function cyclePriority(CyclePriorityAction $action, int $taskId): void
    {
        $task = $this->visibleTasks()->find($taskId);

        if (!$task) {
            return;
        }

        if ($action->execute($taskId)) {
            $this->loadKanbanBoard();
        }
    }

    public function approveTask(ApproveTaskAction $action, int $taskId): void
    {
        $task = $this->visibleTasks()->find($taskId);

        if (!$task) {
            return;
        }

        if ($action->execute($task, auth()->user())) {
            $this->loadKanbanBoard();
            $this->dispatch('toast', message: 'وظیفه تأیید شد', type: 'success');
        }
    }

    public function reopenTask(ReopenTaskAction $action, int $taskId): void
    {
        $task = $this->visibleTasks()->with('project:id,owner_id,settings')->find($taskId);

        if (!$task) {
            return;
        }

        $reopened = $action->execute($task, auth()->user());

        if ($reopened) {
            $this->loadKanbanBoard();
        }

        $this->dispatch('toast', message: $reopened ? 'وظیفه بازگشایی شد' : 'بازگشایی این وظیفه ممکن نیست', type: $reopened ? 'success' : 'error');
    }

    public function reorderTask(ReorderTaskAction $action, int $taskId, ?int $beforeTaskId, ?string $targetStatus = null, ?string $version = null): void
    {
        $task = $this->visibleTasks()->with('project:id,owner_id,settings', 'detail:id,task_id,state,collaborators,responsible_user_id')->find($taskId);

        if (!$task) return;

        if ($version !== null && $task->version !== $version) {
            $this->loadKanbanBoard();
            $this->dispatch('toast', message: 'این وظیفه تغییر کرده است؛ صفحه به‌روزرسانی شد', type: 'error');
            return;
        }

        if (!$action->execute($task, $beforeTaskId, $targetStatus)) {
            $this->dispatch('toast', message: 'وظیفه را باز کنید و ابتدا «نتیجهٔ کار» را مشخص کنید', type: 'error');
            return;
        }

        $this->loadKanbanBoard();
    }

    public function updateTaskStatus(UpdateTaskStatusAction $action, int $taskId, string $newColumn, ?string $version = null): void
    {
        $task = $this->visibleTasks()->with('project:id,owner_id,settings', 'detail:id,task_id,state,collaborators,responsible_user_id')->find($taskId);

        if (!$task) return;

        if ($newColumn === TaskStatus::Done->value && empty($task->detail?->state)) {
            $this->dispatch('toast', message: 'پیش از انتقال به «انجام‌شده»، وظیفه را باز کنید و «نتیجهٔ کار» را مشخص کنید', type: 'error');
            return;
        }

        $moved = $action->execute($taskId, $newColumn, $version);

        if ($moved === null) {
            $this->dispatch('toast', message: 'این وظیفه تغییر کرده است؛ صفحه به‌روزرسانی شد', type: 'error');
        }

        if ($moved !== false) {
            $this->loadKanbanBoard();
        }
    }

    public function render(): View
    {
        $this->resolveView();
        $presenter = new TaskBoardPresenter();

        return view('livewire.dashboard.project.kanban', [
            'taskBoardPresenter' => $presenter,
            'dmsPresenter' => new DmsPresenter(),
            'filterDropdowns' => (new ProjectPresenter())->kanbanFilterDropdowns($this->all(), [
                'deadlineCounts' => $this->kanbanDeadlineFilterCounts,
                'labels' => $this->kanbanLabelOptions,
                'schemes' => $this->kanbanSchemeOptions,
                'units' => $this->kanbanUnitOptions,
                'sections' => $this->kanbanSectionOptions,
                'staff' => $this->staffMembers,
                'departments' => $this->departmentOptions,
                'assignees' => $this->kanbanAssigneeOptions,
            ]),
            'list' => $this->viewMode === 'list' ? [
                'columns' => self::KANBAN_COLUMNS,
                'tasks' => $this->kanbanBoard['tasks'],
                'totalCount' => $this->kanbanBoard['totalCount'],
                'presenter' => $presenter,
                'config' => $presenter->columnConfig(),
                'listPresenter' => new TaskListPresenter(),
                'detailPresenter' => new TaskDetailPresenter($presenter, false),
                'minimal' => true,
                'selectionMode' => false,
                'selectedTasks' => [],
                'departmentOptions' => $this->departmentOptions,
                'openDetails' => [],
                'showArchived' => false,
                'showAllDone' => true,
                'search' => '',
                'doneTotalCount' => ['done' => 0],
                'activeFilterCount' => 0,
                'doneTools' => 'livewire.dashboard.project.kanban.archive',
                'createClick' => "Livewire.dispatch('project-open-task-create')",
            ] : null,
        ]);
    }
}
