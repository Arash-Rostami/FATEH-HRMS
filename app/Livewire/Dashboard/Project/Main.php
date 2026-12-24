<?php

namespace App\Livewire\Dashboard\Project;

use App\Jobs\SyncProjectChannelMembershipJob;
use App\Livewire\Dashboard\Project\Actions\UpdateProjectAction;
use App\Livewire\Dashboard\Project\Forms\ProjectForm;
use App\Livewire\Dashboard\TaskBoard\Presentation\TaskBoardPresenter;
use App\Livewire\Dashboard\Project\Presentation\ProjectPresenter;
use App\Models\Channel;
use App\Models\Department;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workflow;
use App\Support\ProjectAccessPolicy;
use App\Services\ProjectTask\ActivityLogger;
use App\Services\ProjectTask\ChannelProvisioner;
use App\Services\ProjectTask\CreateProjectAction;
use App\Services\ProjectTask\ProjectHeartbeat;
use App\Services\ProjectTask\ProjectSettings;
use App\Services\ProjectTask\ReportingService;
use App\Services\ProjectTask\TaskMetrics;
use App\Support\TaskAccessPolicy;
use App\Traits\Livewire\BulkSelectsPeople;
use App\Traits\Livewire\FocusOnRecord;
use App\Traits\Livewire\HasProjectMembers;
use App\Traits\Livewire\HasReportSummary;
use App\Traits\Livewire\ManagesTaskModal;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Lazy]
class Main extends Component
{
    use BulkSelectsPeople, FocusOnRecord, ManagesTaskModal, HasReportSummary, HasProjectMembers;

    private const PROJECT_LIST_COLUMNS = [
        'projects.id',
        'projects.name',
        'projects.archived_at',
        'projects.settings',
        'projects.channel_id',
        'channel_members.user_id as cm_user_id',
        'channel_members.entered_at',
    ];
    private const TAB_DOMAIN = ['activity' => 'activity', 'teamChat' => 'chat', 'projectCalendar' => 'task', 'workflow' => 'task', 'kanban' => 'task', 'report' => 'task', 'analytics' => 'task'];

    #[Locked]
    public ?int $activeProjectId = null;

    #[Url(as: 'tab')]
    public string $activeTab = 'workflow';
    public string $search = '';
    public int $projectsLimit = 20;
    public string $listFilter = 'all';

    public ProjectForm $projectForm;
    public bool $isFormOpen = false;
    public bool $isEditing = false;
    public array $tabDirty = ['activity' => false, 'teamChat' => false, 'projectCalendar' => false, 'kanban' => false, 'report' => false, 'analytics' => false];

    #[Computed]
    protected function visibleProjectsWithMembership(): Collection
    {
        return Project::visibleTo(auth()->user())
            ->orderBy('name')
            ->leftJoin('channel_members', function ($j) {
                $j->on('channel_members.channel_id', '=', 'projects.channel_id')
                    ->where('channel_members.user_id', auth()->id());
            })
            ->get(self::PROJECT_LIST_COLUMNS);
    }

    #[Computed]
    public function myProjectsTotal(): int
    {
        return $this->visibleProjectsWithMembership->count();
    }

    private function onlyFinished(Collection $projects): Collection
    {
        $finished = Task::whereIn('project_id', $projects->pluck('id'))
            ->selectRaw("project_id, SUM(status <> 'done') as open, SUM(approved_at IS NULL) as unapproved")
            ->groupBy('project_id')
            ->get()
            ->keyBy('project_id');

        return $projects->filter(fn($p) => ($row = $finished->get($p->id))
            && !$row->open
            && ($p->setting('requires_approval') !== true || !$row->unapproved));
    }

    #[Computed]
    public function hasArchivedProjects(): bool
    {
        return $this->visibleProjectsWithMembership->whereNotNull('archived_at')->isNotEmpty();
    }

    public function toggleArchive(): void
    {
        $project = Project::where('owner_id', auth()->id())->find($this->activeProjectId);

        if (!$project) {
            return;
        }

        if (!$project->archived_at && $blockers = $this->archiveBlockers($project)) {
            $this->dispatch('toast', message: 'پروژه آرشیو نشد: ' . implode('، ', $blockers), type: 'error');

            return;
        }

        $project->update(['archived_at' => $project->archived_at ? null : now()]);
        unset($this->activeProject, $this->visibleProjectsWithMembership, $this->myProjects, $this->hasArchivedProjects);
        $this->refreshAfterTaskSave();
        $this->dispatch('toast', message: $project->archived_at ? 'پروژه آرشیو شد' : 'پروژه از آرشیو خارج شد', type: 'success');
    }

    private function archiveBlockers(Project $project): array
    {
        $open = $project->tasks()->where('status', '!=', 'done')->count();
        $unapproved = $project->setting('requires_approval') === true
            ? $project->tasks()->where('status', 'done')->whereNull('approved_at')->count()
            : 0;
        $cycles = $project->workflows()->where('status', Workflow::STATUS_ACTIVE)->count();

        return array_values(array_filter([
            $open ? convertToPersian($open) . ' کار تمام نشده است (تمام یا حذف کنید)' : null,
            $unapproved ? convertToPersian($unapproved) . ' کار منتظر تأیید است (تأیید کنید)' : null,
            $cycles ? convertToPersian($cycles) . ' چرخهٔ کاری در حال اجراست (پایان دهید یا لغو کنید)' : null,
        ]));
    }

    #[Computed]
    public function projectsSummary(): array
    {
        $rows = $this->visibleProjectsWithMembership;
        $pastDeadline = $rows
            ->filter(fn($p) => ($deadline = strtotime((string) $p->setting('deadline'))) && $deadline < strtotime('today'))
            ->pluck('id');

        return [
            'total' => $rows->count(),
            'late' => $pastDeadline->isEmpty() ? 0 : Task::whereIn('project_id', $pastDeadline)->where('status', '!=', 'done')->distinct()->count('project_id'),
        ];
    }

    #[Computed]
    public function myProjects(): array
    {
        $needle = mb_strtolower(trim($this->search));

        $filtered = $this->visibleProjectsWithMembership
            ->filter(fn($p) => ($p->archived_at !== null) === ($this->listFilter === 'archived'))
            ->when($this->listFilter === 'done', fn($rows) => $this->onlyFinished($rows))
            ->when($needle !== '',fn($rows) => $rows->filter(
                fn($p) => str_contains(mb_strtolower($p->name), $needle)
            ))
            ->values();

        $page = $filtered->take($this->projectsLimit);
        $counts = Task::whereIn('project_id', $page->pluck('id'))
            ->selectRaw('project_id, status, count(*) as aggregate, SUM(approved_at IS NULL) as unapproved')
            ->groupBy('project_id', 'status')
            ->get()
            ->groupBy('project_id');

        $workflows = Workflow::whereIn('project_id', $page->pluck('id'))
            ->where('status', Workflow::STATUS_ACTIVE)
            ->get(['project_id', 'current_step', 'steps'])
            ->groupBy('project_id');

        return [
            'rows' => $page
                ->map(function ($p) use ($counts, $workflows) {
                    $rows = $counts->get($p->id) ?? collect();
                    $byStatus = $rows->pluck('aggregate', 'status')->map(fn($n) => (int) $n)->all();
                    if ($p->setting('requires_approval') === true) {
                        $unapproved = min((int) $rows->firstWhere('status', 'done')?->unapproved, $byStatus['done'] ?? 0);
                        $byStatus = [...$byStatus, 'done' => ($byStatus['done'] ?? 0) - $unapproved, 'unapproved' => $unapproved];
                    }
                    $totals = TaskMetrics::totals($byStatus);
                    $cycles = $workflows->get($p->id) ?? collect();

                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'pending' => (bool) ($p->channel_id && $p->cm_user_id && !$p->entered_at),
                        'percent' => (int) floor($totals['percent']),
                        'workflowCount' => $cycles->count(),
                        'workflowStep' => $cycles->count() === 1 ? $cycles->first()->current_step + 1 : null,
                        'workflowTotal' => $cycles->count() === 1 ? count($cycles->first()->steps) : null,
                    ];
                })
                ->values()
                ->all(),
            'hasMore' => $filtered->count() > $this->projectsLimit,
            'total' => $filtered->count(),
        ];
    }

    public function loadMoreProjects(): void
    {
        $this->projectsLimit += 20;
        unset($this->myProjects);
    }

    public function updatedSearch(): void
    {
        $this->projectsLimit = 20;
    }

    #[Computed]
    public function pendingInviteProjects(): array
    {
        return $this->visibleProjectsWithMembership
            ->filter(fn($p) => $p->channel_id && $p->cm_user_id && !$p->entered_at && !$p->archived_at)
            ->map(fn($p) => ['id' => $p->id, 'name' => $p->name])
            ->values()
            ->all();
    }

    #[Computed]
    public function tabs(): array
    {
        return (new ProjectPresenter())->tabs($this->activeProjectId);
    }

    #[Computed]
    public function presenter(): ProjectPresenter
    {
        return new ProjectPresenter();
    }

    #[Computed]
    public function activeProject(): ?Project
    {
        return $this->activeProjectId
            ? Project::visibleTo(auth()->user())->with('owner:id,name')->find($this->activeProjectId)
            : null;
    }

    #[Computed]
    public function activeChannel(): ?Channel
    {
        $project = $this->activeProject;
        return $project ? app(ChannelProvisioner::class)->resolve($project) : null;
    }

    #[Computed]
    public function projectMembers(): array
    {
        $project = $this->activeProject;
        if (!$project) {
            return [];
        }

        return $this->projectMemberUsers
            ->map(function (User $user) use ($project) {
                $profile = $user->profile;
                $occasionType = $profile?->todaysOccasionType();

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar_url' => $user->getProfileImageUrl() ?? $user->getInitialsAvatarUrl(),
                    'is_owner' => $user->id === $project->owner_id,
                    'presence_label' => $user->presence?->label(),
                    'presence_class' => $user->presence?->activeClass(),
                    'presence' => $user->presence,
                    'focus' => $user->focusLabel(),
                    'is_online' => $user->isOnline(),
                    'occasion' => $occasionType ? \App\Models\Profile::occasionTone($occasionType) : null,
                    'org_title' => trim(collect([$profile?->unit, $profile?->section])->filter()->implode(' › ')),
                ];
            })
            ->sortByDesc('is_owner')
            ->values()
            ->all();
    }

    public function focusRecord(int $projectId): bool
    {
        $requestedTab = $this->activeTab;

        $handled = $this->selectProject($projectId);

        if (!$handled) {
            return false;
        }

        $this->switchTab($requestedTab);

        $focusEntry = (int) ($this->focusQueryParam('focus_entry') ?? 0);
        if ($focusEntry > 0) {
            $project = $this->activeProject;

            return $project && app(ActivityLogger::class)->feedFor($project)->where('id', $focusEntry)->exists();
        }

        return true;
    }

    public function selectProject(int $projectId): bool
    {
        $project = Project::visibleTo(auth()->user())->find($projectId);
        if (!$project) {
            return false;
        }

        $this->activeProjectId = $projectId;
        $this->activeTab = 'workflow';
        $this->tabDirty = array_map(fn() => false, $this->tabDirty);

        $channel = $this->activeChannel;
        $this->markEntered($channel);

        unset(
            $this->activeProject,
            $this->activeChannel,
            $this->projectMembers,
            $this->projectMemberIds,
            $this->projectMemberUsers,
            $this->mentionCandidates,
            $this->reportSummary,
            $this->visibleProjectsWithMembership,
            $this->myProjects,
            $this->pendingInviteProjects
        );

        return true;
    }

    public function closeProject(): void
    {
        $this->activeProjectId = null;

        unset(
            $this->activeProject,
            $this->activeChannel,
            $this->projectMembers,
            $this->projectMemberIds,
            $this->projectMemberUsers,
            $this->mentionCandidates,
            $this->reportSummary
        );
    }

    public function refreshSidebar(): void
    {
    }

    private function markEntered(Channel $channel): void
    {
        $channel->memberUsers()->newPivotStatementForId((int) auth()->id())
            ->whereNull('entered_at')
            ->update(['entered_at' => now(), 'updated_at' => now()]);
    }

    public function openProjectTask(int $taskId): void
    {
        $task = Task::where('project_id', $this->activeProjectId)->find($taskId);

        if (!$task || !TaskAccessPolicy::canView($task, auth()->user())) return;

        $this->editingTaskId = $taskId;
        $this->editingTaskHasProject = true;
        $this->populateFormFromTask($task);
        $this->taskReplyForm->reset();
        $this->resetValidation();
        $this->resetUserPicker();

        $this->isReadOnly = !TaskAccessPolicy::canMove($task, auth()->user());
        $this->isEditMode = !$this->isReadOnly;
        $this->isModalOpen = true;
    }

    protected function refreshAfterTaskSave(): void
    {
        $this->dispatch('project-' . strtolower($this->activeTab === 'projectCalendar' ? 'calendar' : $this->activeTab) . '-refresh');
    }

    protected function afterOpenCreateModal(): void
    {
        $this->form->projectId = $this->activeProjectId;
    }

    public function switchTab(string $tab): void
    {
        if (!in_array($tab, ['activity', 'teamChat', 'projectCalendar', 'kanban', 'report', 'analytics', 'workflow'], true)) {
            return;
        }

        $this->activeTab = $tab;

        if (array_key_exists($tab, $this->tabDirty)) {
            $this->tabDirty[$tab] = false;
        }

        if ($tab === 'teamChat' && $this->activeProject) {
            (new SyncProjectChannelMembershipJob($this->activeProject->id))->handle(app(ChannelProvisioner::class));
            $this->dispatch('project-teamchat-activate');
        }
    }

    #[Renderless]
    public function warm(string $tab): void
    {
        if (!$this->activeProjectId || !in_array($tab, ['activity', 'teamChat', 'projectCalendar', 'kanban', 'report', 'analytics', 'workflow'], true)) {
            return;
        }

        $service = app(ReportingService::class);

        match ($tab) {
            'report' => $service->summary($this->activeProjectId, (int) auth()->id()),
            'analytics' => $service->analyticsInsights($this->activeProjectId),
            default => null,
        };
    }

    public function markTabsDirtyExcept(string $activeTab, ?array $domains = null): void
    {
        $domains ??= ProjectHeartbeat::DOMAINS;

        foreach (array_keys($this->tabDirty) as $tab) {
            if ($tab === $activeTab) {
                continue;
            }

            if (in_array(self::TAB_DOMAIN[$tab] ?? null, $domains, true)) {
                $this->tabDirty[$tab] = true;
            }
        }
    }

    #[Renderless]
    public function heartbeat(): string
    {
        if (!$this->activeProjectId) {
            return '0';
        }

        if ($this->activeTab === 'teamChat' && !$this->isStillChannelMember()) {
            return 'gone';
        }

        return ProjectHeartbeat::version($this->activeProjectId);
    }

    private function isStillChannelMember(): bool
    {
        $channel = $this->activeChannel;
        if (!$channel) {
            return false;
        }

        return $channel->memberUsers()->where('users.id', auth()->id())->exists();
    }

    #[Computed]
    public function deptOptions(): array
    {
        return Department::getCachedOptions()->toArray();
    }

    #[Computed]
    public function memberCandidates(): array
    {
        $depts = User::getCachedActiveDeptMap();

        return User::getCachedActiveOptions()
            ->except(auth()->id())
            ->map(fn($name, $id) => ['id' => (int) $id, 'name' => $name, 'dept' => $depts[(int) $id] ?? ''])
            ->values()
            ->all();
    }

    protected function bulkSelectTargets(): array
    {
        return ['projectForm.memberIds', 'form.collaborators'];
    }

    protected function canBulkSelect(string $property): bool
    {
        return $property !== 'form.collaborators' || !$this->isReadOnly;
    }

    protected function bulkPeoplePool(string $property, ?string $dept = null): array
    {
        return $property === 'form.collaborators'
            ? $this->taskModalPeoplePool($dept)
            : $this->bulkDefaultPeoplePool($dept);
    }

    #[Computed]
    public function hasDuplicateName(): bool
    {
        $name = trim($this->projectForm->name);

        return $this->isFormOpen && $name !== '' && Project::where('owner_id', auth()->id())
                ->where('name', $name)
                ->when($this->isEditing, fn($query) => $query->whereKeyNot($this->activeProjectId))
                ->exists();
    }

    #[Computed]
    public function ownerCandidates(): array
    {
        $project = $this->activeProject;

        if (!$project) {
            return [];
        }

        return User::whereIn('id', [...($project->member_ids ?? []), $project->owner_id])
            ->where(fn($q) => $q->visibleOnBoard()->orWhere('users.id', $project->owner_id))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn($user) => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    #[Computed]
    public function availableDepartments(): array
    {
        return Department::getCachedOptions()->all();
    }

    public function openCreate(): void
    {
        $this->projectForm->reset();
        $this->isEditing = false;
        $this->isFormOpen = true;
    }

    public function openCreateLike(): void
    {
        $project = $this->activeProject;
        if (!$project || !ProjectAccessPolicy::canManageAudience($project, auth()->user())) {
            return;
        }

        $this->projectForm->reset();
        $this->projectForm->fill([
            'name' => mb_substr($project->name, 0, 249) . ' (کپی)',
            'memberIds' => array_values(array_intersect($project->member_ids ?? [], array_column($this->memberCandidates, 'id'))),
            'departments' => array_values(array_intersect($project->departments ?? [], array_keys($this->availableDepartments))),
        ]);
        app(ProjectSettings::class)->fillForm($this->projectForm, $project);
        $this->projectForm->fill(['deadlineYear' => '', 'deadlineMonth' => '', 'deadlineDay' => '']);
        $this->isEditing = false;
        $this->isFormOpen = true;
    }

    public function openEdit(): void
    {
        $project = $this->activeProject;
        if (!$project || $project->owner_id !== auth()->id()) {
            return;
        }

        $this->projectForm->fill([
            'name' => $project->name,
            'memberIds' => $project->member_ids ?? [],
            'ownerId' => $project->owner_id,
            'departments' => $project->departments ?? [],
            'updatedAt' => $project->updated_at?->timestamp,
        ]);
        app(ProjectSettings::class)->fillForm($this->projectForm, $project);
        $this->isEditing = true;
        $this->isFormOpen = true;
    }

    public function addSchemaRow(): void
    {
        $this->projectForm->customSchema[] = ['key' => '', 'label' => ''];
    }

    public function removeSchemaRow(int $index): void
    {
        unset($this->projectForm->customSchema[$index]);
        $this->projectForm->customSchema = array_values($this->projectForm->customSchema);
    }

    public function addProjectLabel(string $value): bool
    {
        $label = mb_substr(trim(str_replace(['ي', 'ك'], ['ی', 'ک'], $value)), 0, 30);

        $this->resetErrorBag('projectForm.labels');

        if ($label === '') {
            return false;
        }

        if (in_array($label, $this->projectForm->labels, true)) {
            return true;
        }

        if (count($this->projectForm->labels) >= 30) {
            $this->addError('projectForm.labels', 'حداکثر تعداد برچسب پر است');

            return false;
        }

        $this->projectForm->labels[] = $label;

        return true;
    }

    public function removeProjectLabel(string $value): void
    {
        $this->resetErrorBag('projectForm.labels');

        $this->projectForm->labels = array_values(array_filter($this->projectForm->labels, fn($label) => $label !== $value));
    }

    #[Computed]
    public function projectLabelOptions(): array
    {
        $projectId = $this->activeProjectId;

        if (!$this->isFormOpen || !$this->isEditing || !$projectId) {
            return [];
        }

        return app(ReportingService::class)->labelOptions(fn($q) => $q->where('project_id', $projectId), 'p' . $projectId, $projectId);
    }

    public function addExtraSettingRow(): void
    {
        $this->projectForm->extraSettings[] = ['key' => '', 'value' => ''];
    }

    public function removeExtraSettingRow(int $index): void
    {
        unset($this->projectForm->extraSettings[$index]);
        $this->projectForm->extraSettings = array_values($this->projectForm->extraSettings);
    }

    public function closeForm(): void
    {
        $this->isFormOpen = false;
    }

    public function createProject(CreateProjectAction $action): void
    {
        $project = $action->execute($this->projectForm);

        $this->isFormOpen = false;
        unset($this->myProjects, $this->visibleProjectsWithMembership);
        $this->selectProject($project->id);
        $this->dispatch('show-toast', message: 'پروژه ایجاد شد', type: 'success');
    }

    public function updateProject(UpdateProjectAction $action): void
    {
        $project = $this->activeProject;
        if (!$project) {
            return;
        }

        try {
            $action->execute($project, $this->projectForm);
        } catch (ValidationException $e) {
            if ($message = $e->errors()['form'][0] ?? null) {
                $this->dispatch('show-toast', message: $message, type: 'error');
            }
            throw $e;
        }

        $this->isFormOpen = false;
        unset($this->myProjects, $this->visibleProjectsWithMembership, $this->activeProject, $this->activeChannel);
        $this->dispatch('show-toast', message: 'پروژه به‌روزرسانی شد', type: 'success');
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.project.placeholder')
            ->extends('layouts.app')
            ->section('content');
    }

    public function render(): View
    {
        if (!in_array($this->activeTab, ['activity', 'teamChat', 'projectCalendar', 'kanban', 'report', 'analytics', 'workflow'], true)) {
            $this->activeTab = 'workflow';
        }

        $presenter = new ProjectPresenter();

        return view('livewire.dashboard.project', [
            'presenter' => $presenter,
            'taskBoardPresenter' => new TaskBoardPresenter(),
        ])
            ->extends('layouts.app')
            ->section('content');
    }

    protected function recordFocusType(): string
    {
        return 'project';
    }
}
