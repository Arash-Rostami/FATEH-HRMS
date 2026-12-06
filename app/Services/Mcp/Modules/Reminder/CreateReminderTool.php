<?php

namespace App\Services\Mcp\Modules\Reminder;

use App\Livewire\Dashboard\Reminder\Actions\CreateReminderAction;
use App\Services\Mcp\Contracts\AgentTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

class CreateReminderTool extends AgentTool
{
    private const RECURRENCE = 'none';

    private const CHANNELS = ['inapp:edge,nudge'];

    protected string $description = 'Creates ONE standalone one-time reminder owned by the token owner from a Jalali date (Y/m/d, for example 1404/09/09) and a 24-hour HH:mm time. It behaves like a standalone reminder created from the user panel: its own delivery settings are in-app only, with no email, SMS, recurrence or host record; notification rules the administrator has configured for new reminders still apply as for a panel reminder. Always pass a stable request_id and reuse it on every retry of the same creation, so a retry returns the original reminder instead of creating it twice. A receipt is kept for 24 hours; reusing a request_id for a different reminder is rejected.';

    protected function module(): string
    {
        return ReminderModule::KEY;
    }

    protected function verb(): string
    {
        return self::WRITE;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->min(2)->max(255)->required()->description('Short title, 2 to 255 characters.'),
            'notes' => $schema->string()->max(2000)->description('Optional notes, up to 2000 characters.'),
            'date' => $schema->string()->required()->description('Jalali due date in Y/m/d format, for example 1404/09/09.'),
            'time' => $schema->string()->required()->description('Due time, 24-hour HH:mm, for example 08:30.'),
            'request_id' => $schema->string()->min(8)->max(64)->required()->description('Required stable id for this creation, 8 to 64 characters of letters, digits, underscore or hyphen. Reuse it on retries.'),
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate([
            'title' => 'required|string|min:2|max:255',
            'notes' => 'nullable|string|max:2000',
            'date' => ['required', 'string'],
            'time' => 'required|date_format:H:i',
            'request_id' => $this->requestIdRule(true),
        ]);

        $title = $this->cleanTitle($data['title']);
        $notes = $this->optionalText($data['notes'] ?? null);
        $dueAt = $this->jalaliDateTime($data['date'], $data['time'], 'date');

        $create = function () use ($viewerId, $title, $notes, $dueAt): array {
            return $this->created(app(CreateReminderAction::class)->create($viewerId, $title, $notes, $dueAt, self::RECURRENCE, self::CHANNELS));
        };

        return $this->once($viewerId, $data['request_id'], sha1(json_encode(['reminder', $title, $notes, $dueAt->toDateTimeString()])), $create);
    }
}
