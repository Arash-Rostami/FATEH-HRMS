<?php

namespace App\Services\Mcp\Modules\Contact;

use App\Livewire\Dashboard\Contact\Actions\SaveEditAction;
use App\Services\Mcp\Contracts\AgentTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

class EditMessageTool extends AgentTool
{
    private const EDIT_WINDOW_SECONDS = 600;

    protected string $description = 'Edits one of the token owner\'s own recent direct messages. Call only when the user explicitly asks; returns ok=false when the message cannot be edited.';

    protected function module(): string
    {
        return ContactModule::KEY;
    }

    protected function verb(): string
    {
        return self::WRITE;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'message_id' => $schema->integer()->min(1)->required(),
            'body' => $schema->string()->min(1)->max(2000)->required()->description('The new plain text, 1 to 2000 characters.'),
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate([
            'message_id' => 'required|integer:strict|min:1',
            'body' => 'required|string|max:2000',
        ]);

        return ['ok' => app(SaveEditAction::class)->edit($data['message_id'], $viewerId, $this->text($data['body']), self::EDIT_WINDOW_SECONDS)];
    }
}
