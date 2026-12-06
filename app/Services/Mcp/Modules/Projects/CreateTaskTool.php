<?php

namespace App\Services\Mcp\Modules\Projects;

use App\Models\Project;
use App\Services\Mcp\Modules\Taskboard\CreateTaskTool as CreatePersonalTaskTool;
use App\Services\ProjectTask\CreateTaskAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

class CreateTaskTool extends CreatePersonalTaskTool
{
    protected string $description = 'Creates ONE task in a project the token owner may open, in the "todo" column, owned by the token owner with no assignee, labels, checklist or attachments, exactly like a task added by hand in that project. Optional Jalali deadline date (Y/m/d, today or later, and within the project deadline cap when it has one; a project default deadline applies when none is given) and optional priority. Archived projects and projects the owner may not open answer "Not available.". It cannot be edited, moved or deleted afterwards through this tool, and the project team sees the new task. Notification rules the administrator configured for new tasks still apply. Call only when the user explicitly asks to create the task. Always pass a stable request_id and reuse it on every retry of the same creation, so a retry returns the original task instead of creating twice. A receipt is kept for 24 hours; reusing a request_id for a different task is rejected.';

    protected function module(): string
    {
        return ProjectsModule::KEY;
    }

    protected function allowed(Request $request): bool
    {
        return parent::allowed($request) && !tenantOff('taskboard:mcp');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['project_id' => $schema->integer()->min(1)->required()->description('The project id from the project list.')] + parent::schema($schema);
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate(['project_id' => 'required|integer:strict|min:1'] + $this->rules());

        [$title, $description, $deadline, $priority] = $this->fields($data);

        $create = function () use ($request, $viewerId, $data, $title, $description, $deadline, $priority): array {
            $project = Project::visibleTo($request->user())->findOrFail($data['project_id']);

            abort_if($project->archived_at !== null, 404);

            if ($deadline) {
                CreateTaskAction::assertDeadlineNotPast($deadline, 'deadline_date');
                $project->charter()->assertDeadline($deadline, null, 'deadline_date');
            }

            $detail = [...self::EMPTY_DETAIL, 'department_id' => $project->charter()->defaultDepartment()];

            return $this->created(app(CreateTaskAction::class)->create($viewerId, $title, $description, $deadline, $priority, null, $project->id, [], $detail));
        };

        return $this->once($viewerId, $data['request_id'], sha1(json_encode(['project-task', $data['project_id'], $title, $description, $deadline?->toDateTimeString(), $priority])), $create);
    }
}
