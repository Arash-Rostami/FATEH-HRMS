<?php

namespace App\Services\Mcp\Modules\Taskboard;

use App\Enums\TaskPriority;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\ProjectTask\CreateTaskAction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

class CreateTaskTool extends AgentTool
{
    protected const EMPTY_DETAIL = ['collaborators' => [], 'checklist' => [], 'meta' => []];

    protected string $description = 'Creates ONE personal task for the token owner in the "todo" column of their task board, with an optional Jalali deadline date (Y/m/d, for example 1405/09/20, today or later) and an optional priority. It is created exactly like a task added by hand without a project: no assignee, project, labels, checklist or attachments, and it cannot be edited, moved or deleted afterwards through this tool. Notification rules the administrator configured for new tasks still apply. Call only when the user explicitly asks to create the task. Always pass a stable request_id and reuse it on every retry of the same creation, so a retry returns the original task instead of creating twice. A receipt is kept for 24 hours; reusing a request_id for a different task is rejected.';

    protected function module(): string
    {
        return TaskboardModule::KEY;
    }

    protected function verb(): string
    {
        return self::WRITE;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->min(2)->max(191)->required()->description('Task title, 2 to 191 characters.'),
            'description' => $schema->string()->max(5000)->description('Optional plain text description, up to 5000 characters.'),
            'deadline_date' => $schema->string()->description('Optional Jalali deadline date in Y/m/d format, today or later, for example 1405/09/20.'),
            'priority' => $schema->string()->enum(array_column(TaskPriority::cases(), 'value'))->description('Optional priority.'),
            'request_id' => $schema->string()->min(8)->max(64)->required()->description('Required stable id for this creation, 8 to 64 characters of letters, digits, underscore or hyphen. Reuse it on retries.'),
        ];
    }

    protected function rules(): array
    {
        return [
            'title' => 'required|string|min:2|max:191',
            'description' => 'nullable|string|max:5000',
            'deadline_date' => 'nullable|string',
            'priority' => 'nullable|string|in:' . implode(',', array_column(TaskPriority::cases(), 'value')),
            'request_id' => $this->requestIdRule(true),
        ];
    }

    protected function fields(array $data): array
    {
        return [
            $this->cleanTitle($data['title'], 191),
            $this->optionalText($data['description'] ?? null),
            filled($data['deadline_date'] ?? null) ? $this->jalaliDateTime($data['deadline_date'], '12:00', 'deadline_date') : null,
            $data['priority'] ?? null,
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate($this->rules());

        [$title, $description, $deadline, $priority] = $this->fields($data);

        $create = function () use ($viewerId, $title, $description, $deadline, $priority): array {
            if ($deadline) {
                CreateTaskAction::assertDeadlineNotPast($deadline, 'deadline_date');
            }

            return $this->created(app(CreateTaskAction::class)->create($viewerId, $title, $description, $deadline, $priority, detail: self::EMPTY_DETAIL));
        };

        return $this->once($viewerId, $data['request_id'], sha1(json_encode(['task', $title, $description, $deadline?->toDateTimeString(), $priority])), $create);
    }
}
