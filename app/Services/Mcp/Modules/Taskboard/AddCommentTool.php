<?php

namespace App\Services\Mcp\Modules\Taskboard;

use App\Models\Task;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\ProjectTask\ActivityLogger;
use App\Support\TaskAccessPolicy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

class AddCommentTool extends AgentTool
{
    private const COMMENT_MAX = 4000;

    protected string $description = 'Posts ONE plain-text comment, as the token owner, on a task the owner may open (their own, assigned to them, shared with them, or in a project they can see). The people involved in the task (assignee, creator, collaborators and earlier commenters) get a bell notification, and the comment appears under the owner\'s name in the task and the project activity. No files, and it cannot be edited or deleted afterwards through this tool. A task the owner may not open answers "Not available.". Call only when the user explicitly asks to post the comment and has seen its text. Always pass a stable request_id and reuse it on every retry of the same comment, so a retry returns the original comment instead of posting twice. A receipt is kept for 24 hours; reusing a request_id for a different comment is rejected.';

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
            'task_id' => $schema->integer()->min(1)->required()->description('The task id from the task list.'),
            'body' => $schema->string()->min(1)->max(self::COMMENT_MAX)->required()->description('Comment text, 1 to 4000 characters.'),
            'request_id' => $schema->string()->min(8)->max(64)->required()->description('Required stable id for this comment, 8 to 64 characters of letters, digits, underscore or hyphen. Reuse it on retries.'),
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate([
            'task_id' => 'required|integer:strict|min:1',
            'body' => 'required|string',
            'request_id' => $this->requestIdRule(true),
        ]);

        $body = $this->text($data['body'], self::COMMENT_MAX);

        $create = function () use ($request, $data, $body): array {
            $task = Task::with(['detail:id,task_id,collaborators,responsible_user_id', 'project:id,owner_id,member_ids,departments'])->findOrFail($data['task_id']);

            abort_unless(TaskAccessPolicy::canReply($task, $request->user()), 404);

            return $this->created(app(ActivityLogger::class)->comment($task, $request->user(), $body));
        };

        return $this->once($viewerId, $data['request_id'], sha1(json_encode(['task-comment', $data['task_id'], $body])), $create);
    }
}
