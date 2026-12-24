<?php

namespace App\Services\ProjectTask;

use App\Enums\TaskStatus;
use App\Livewire\Dashboard\TaskBoard\Forms\TaskForm;
use App\Models\Project;
use App\Models\Task;
use App\Support\TaskAccessPolicy;
use App\Support\FileNamer;
use App\Traits\CleansAttachedFiles;
use App\Traits\ResolvesTaskDeadline;
use App\Traits\StoresAttachedFiles;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateTaskAction
{
    use CleansAttachedFiles, ResolvesTaskDeadline, StoresAttachedFiles;

    public function __construct(private CreateProjectAction $projects)
    {
    }

    public function execute(TaskForm $form): Task
    {
        $form->validate();
        $form->validateAttachments();
        $project = $this->guardProjectVisibility($form);
        TaskAccessPolicy::assertAssignable([$form->selectedAssignee, $form->responsibleUserId, ...$form->collaborators], $project);
        $deadline = $this->resolveTaskDeadline($form, $project, creating: true);
        $labels = ProjectCharter::normalizeLabels($form->labels);
        $project?->charter()->assertLabels($labels, [], 'form.labels');
        blank($form->departmentId) && $form->departmentId = $project?->charter()->defaultDepartment();

        return DB::transaction(fn() => $this->create(
            (int) auth()->id(),
            $form->newTitle,
            $form->newDescription,
            $deadline,
            $form->priority,
            $form->selectedAssignee ?: null,
            $form->projectId ?: $this->projects->resolvePendingProject($form),
            $labels,
            $form->detailAttributes(),
            fn() => $this->storeAttachments($form->attachments, 'task/attachments', fn($file) => FileNamer::stored('task', $file)),
        ));
    }

    public function create(int $userId, string $title, ?string $description, ?Carbon $deadline, ?string $priority, ?int $assigneeId = null, ?int $projectId = null, array $labels = [], array $detail = [], ?Closure $attachments = null): Task
    {
        $task = Task::create([
            'title'       => $title,
            'description' => $description,
            'status'      => TaskStatus::Todo->value,
            'deadline'    => $deadline,
            'user_id'     => $userId,
            'assigned_to' => $assigneeId,
            'project_id'  => $projectId,
            'rank'        => Task::rankForPriority($projectId, $assigneeId ?: $userId, 'todo', $priority),
            'labels'      => $labels,
            'priority'    => $priority,
        ]);

        $task->detail()->create([...$detail, 'attachments' => $attachments ? $attachments() : []]);

        return $task;
    }

    private function guardProjectVisibility(TaskForm $form): ?Project
    {
        if (!$form->projectId) {
            return null;
        }

        $project = Project::visibleTo(auth()->user())
            ->whereKey($form->projectId)
            ->first(['id', 'settings', 'owner_id', 'member_ids', 'departments', 'archived_at']);

        if (!$project) {
            abort(403);
        }

        if ($project->archived_at) {
            throw ValidationException::withMessages(['form' => 'این پروژه در آرشیو است؛ برای افزودن وظیفه ابتدا آن را از آرشیو خارج کنید.']);
        }

        return $project;
    }

}
