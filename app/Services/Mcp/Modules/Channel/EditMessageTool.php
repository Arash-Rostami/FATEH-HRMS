<?php

namespace App\Services\Mcp\Modules\Channel;

use App\Livewire\Dashboard\Channel\Actions\SaveEditChannelMessageAction;
use App\Services\Mcp\Contracts\AgentTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

class EditMessageTool extends AgentTool
{
    protected string $description = 'Edits one of the token owner\'s own recent group-channel messages. Call only when the user explicitly asks; returns ok=false when the message cannot be edited.';

    protected function module(): string
    {
        return ChannelModule::KEY;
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

        return ['ok' => app(SaveEditChannelMessageAction::class)->edit($data['message_id'], $viewerId, $this->text($data['body']))];
    }
}
