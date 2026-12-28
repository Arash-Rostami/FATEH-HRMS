<?php

namespace App\Livewire\Dashboard\Tab\Actions;

use App\Livewire\Dashboard\Tab\Forms\EventForm;
use App\Models\Event;
use App\Models\Feed;
use Carbon\Carbon;
use Morilog\Jalali\Jalalian;
use Throwable;

class SaveEventAction
{
    public function execute(EventForm $form, int $userId): void
    {
        $validated = $form->validated();

        try {
            $date = sprintf('%04d-%02d-%02d', $validated['dateYear'], $validated['dateMonth'], $validated['dateDay']);
            $gregorianDate = Jalalian::fromFormat(
                'Y-m-d H:i',
                "{$date} {$validated['time']}"
            )->toCarbon();
        } catch (Throwable $e) {
            throw new \InvalidArgumentException('Invalid Date');
        }

        $event = Event::firstOrNew(['id' => $form->editingId, 'user_id' => $userId]);

        if (Feed::isLotteryEvent($event->description)) {
            return;
        }

        $event->fill($this->attributes(
            $validated['title'],
            $validated['description'],
            $gregorianDate,
            $validated['durationMinutes'],
            $validated['private'],
            $validated['remindHours'],
        ))->save();
    }

    public function create(int $userId, string $title, ?string $description, Carbon $date, int $durationMinutes, bool $private, ?int $remindHours = null): Event
    {
        return Event::create(['user_id' => $userId] + $this->attributes($title, $description, $date, $durationMinutes, $private, $remindHours));
    }

    private function attributes(string $title, ?string $description, Carbon $date, int $durationMinutes, bool $private, ?int $remindHours): array
    {
        return [
            'title' => $title,
            'description' => $description,
            'date' => $date,
            'duration_minutes' => $durationMinutes,
            'private' => $private,
            'remind_hours' => $remindHours,
        ];
    }
}
