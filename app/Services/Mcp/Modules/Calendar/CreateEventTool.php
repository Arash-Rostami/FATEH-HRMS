<?php

namespace App\Services\Mcp\Modules\Calendar;

use App\Livewire\Dashboard\Tab\Actions\SaveEventAction;
use App\Models\Event;
use App\Models\Feed;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\ProjectTask\EventSyncService as TaskEventSyncService;
use App\Services\Reservation\EventSyncService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

class CreateEventTool extends AgentTool
{
    protected string $description = 'Creates one private personal calendar event owned by the token owner at a Jalali date and time. The event is visible only to the token owner: it is never shared, no guests are invited and it is created once with no edits, moves or deletions. The description must not use the reserved prefixes of reservation- or taskboard-synced events. Call only when the user explicitly asks to create the event. Always pass a stable request_id and reuse it on every retry of the same creation, so a retry returns the original event instead of creating twice. A receipt is kept for 24 hours; reusing a request_id for a different event is rejected.';

    protected function module(): string
    {
        return CalendarModule::KEY;
    }

    protected function verb(): string
    {
        return self::WRITE;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->min(2)->max(191)->required()->description('Event title, 2 to 191 characters.'),
            'date' => $schema->string()->required()->description('Event date as a Jalali date in Y/m/d format, for example 1404/09/09.'),
            'time' => $schema->string()->required()->description('Event start time in 24-hour HH:mm format.'),
            'description' => $schema->string()->max(1000)->description('Optional plain text description, 1 to 1000 characters.'),
            'duration' => $schema->integer()->description('Optional duration in minutes, one of ' . implode(', ', Event::DURATION_MINUTES_OPTIONS) . '. Defaults to ' . Event::DEFAULT_DURATION_MINUTES . '.'),
            'request_id' => $schema->string()->min(8)->max(64)->required()->description('Required stable id for this creation, 8 to 64 characters of letters, digits, underscore or hyphen. Reuse it on retries.'),
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate([
            'title' => 'required|string|min:2|max:191',
            'date' => ['required', 'string'],
            'time' => 'required|date_format:H:i',
            'description' => 'nullable|string|max:1000',
            'duration' => 'nullable|integer:strict|in:' . implode(',', Event::DURATION_MINUTES_OPTIONS),
            'request_id' => $this->requestIdRule(true),
        ]);

        $title = $this->cleanTitle($data['title'], 191);
        $description = $this->optionalText($data['description'] ?? null);
        $date = $this->jalaliDateTime($data['date'], $data['time'], 'date');
        $duration = $data['duration'] ?? Event::DEFAULT_DURATION_MINUTES;

        if (TaskEventSyncService::isTaskEvent($description) || EventSyncService::isReservationEvent($description) || Feed::isLotteryEvent($description)) {
            throw ValidationException::withMessages(['description' => 'The description uses a reserved prefix of a system-synced event.']);
        }

        $create = function () use ($title, $description, $date, $duration, $viewerId): array {
            return $this->created(app(SaveEventAction::class)->create($viewerId, $title, $description, $date, $duration, true));
        };

        return $this->once(
            $viewerId,
            $data['request_id'],
            sha1(json_encode(['calendar', $title, $description, $date->toDateTimeString(), $duration])),
            $create,
        );
    }
}
