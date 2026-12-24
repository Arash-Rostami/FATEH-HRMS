<?php

namespace App\Livewire\Dashboard\Reminder;

use App\Livewire\Dashboard\Reminder\Actions\CompleteReminderAction;
use App\Livewire\Dashboard\Reminder\Actions\CreateReminderAction;
use App\Livewire\Dashboard\Reminder\Actions\DeleteReminderAction;
use App\Livewire\Dashboard\Reminder\Actions\SnoozeReminderAction;
use App\Livewire\Dashboard\Reminder\Actions\StopRecurrenceAction;
use App\Livewire\Dashboard\Reminder\Actions\UpdateReminderAction;
use App\Livewire\Dashboard\Reminder\Forms\ReminderForm;
use App\Livewire\Dashboard\Reminder\Presentation\ReminderPresenter;
use App\Models\Reminder;
use App\Models\Reservation;
use App\Models\Task;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Morilog\Jalali\Jalalian;

class Main extends Component
{
    #[Locked]
    public ?string $remindableType = null;

    #[Locked]
    public ?int $remindableId = null;

    public string $filter = 'active';

    public int $perPage = 5;

    public string $activeTab = 'list';

    public ?int $editingId = null;

    public bool $show = false;

    #[Locked]
    public int $opened = 0;

    public string $variant = 'icon';

    public ReminderForm $form;

    public function mount(string $variant = 'icon'): void
    {
        $this->variant = $variant;
    }

    #[On('open-reminders')]
    public function openFromShortcut(): void
    {
        if ($this->variant === 'embedded') {
            return;
        }

        $this->open();
    }

    public function open(?string $host = null): void
    {
        [$type, $id] = $host ? explode('|', $host . '|') : [null, null];

        abort_if($host && ! hash_equals(Reminder::hostToken($type, $id), $host), 403);

        if ($type !== $this->remindableType || (int) $id !== (int) $this->remindableId) {
            $this->reset('filter', 'perPage');
        }

        $this->remindableType = $type;
        $this->remindableId = $id === null ? null : (int) $id;
        $this->opened += (int) ! $this->show;
        $this->show = true;

        if ($existing = $this->existingHostReminder()) {
            $this->edit($existing->id);

            return;
        }

        $this->openCreate();
    }

    private function existingHostReminder(): ?Reminder
    {
        if ($this->remindableType === null) {
            return null;
        }

        return Reminder::openForUser((int) auth()->id())
            ->first(fn (Reminder $reminder) => $reminder->remindable_type === $this->remindableType && $reminder->remindable_id == $this->remindableId);
    }

    public function hostUrl(): ?string
    {
        return Reminder::urlFor($this->remindableType, $this->remindableId);
    }

    public function hostIcon(): string
    {
        return ReminderPresenter::hostIconFor($this->remindableType);
    }

    #[Computed]
    public function reminders(): Paginator
    {
        $query = Reminder::forUser(auth()->id())
            ->when($this->remindableType, fn ($q) => $q
                ->where('remindable_type', $this->remindableType)
                ->where('remindable_id', $this->remindableId)
            );

        if ($this->filter === 'completed') {
            return $query->whereNotNull('completed_at')->orderByDesc('completed_at')->simplePaginate(max(1, min($this->perPage, 100)));
        }

        if ($this->filter === 'snoozed') {
            return $query->whereNull('completed_at')
                ->where('snoozed_until', '>', now())
                ->orderBy('snoozed_until')
                ->simplePaginate(max(1, min($this->perPage, 100)));
        }

        $query = match ($this->filter) {
            'today' => $query->dueToday(),
            'overdue' => $query->overdue(),
            'week' => $query->thisWeek(),
            default => $query->active(),
        };

        return $query->orderBy('due_at')->simplePaginate(max(1, min($this->perPage, 100)));
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + 5, 100);
    }

    #[Computed]
    public function suggestedTitles(): array
    {
        return Reminder::suggestedTitles(auth()->id());
    }

    #[Computed]
    public function hosts(): array
    {
        return Reminder::openForUser((int) auth()->id())
            ->groupBy(fn (Reminder $reminder) => class_basename((string) $reminder->remindable_type) . '-' . $reminder->remindable_id)
            ->map(fn (Collection $group) => $group->filter->isBadgeDue()->count())
            ->all();
    }

    #[Computed]
    public function hostsKey(): string
    {
        return md5(json_encode($this->hosts));
    }

    #[Computed]
    public function dueCount(): int
    {
        return array_sum($this->hosts);
    }

    public function updatedFilter(): void
    {
        $this->perPage = 5;
    }

    public function openCreate(): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->editingId = null;

        if ($due = $this->hostDueDate()) {
            $this->seedDueFields($due);
        }

        $this->activeTab = 'form';
    }

    public function switchTab(string $tab): void
    {
        if ($tab === 'form' && $this->editingId === null) {
            $this->openCreate();

            return;
        }

        $this->activeTab = in_array($tab, ['list', 'form'], true) ? $tab : 'list';
    }

    public function edit(int $id): void
    {
        $reminder = $this->getReminder($id);

        abort_if($reminder->user_id !== (int) auth()->id(), 403);

        $this->resetValidation();
        $this->form->title = $reminder->title;
        $this->form->notes = $reminder->notes ?? '';
        $this->seedDueFields($reminder->due_at);
        $this->form->recurs = $reminder->recurs->value;
        $this->form->fromChannels($reminder->channels);

        $this->editingId = $id;
        $this->activeTab = 'form';
    }

    public function create(CreateReminderAction $action): void
    {
        if ($this->remindableType === null) {
            $this->form->inAppBadge = false;
        }

        $action->execute($this->form, (int) auth()->id(), $this->remindableType, $this->remindableId);

        $this->closeForm();
    }

    public function update(UpdateReminderAction $action): void
    {
        $reminder = $this->getReminder($this->editingId);

        if ($reminder->remindable_type === null) {
            $this->form->inAppBadge = false;
        }

        $action->execute($reminder, $this->form, (int) auth()->id());

        $this->closeForm();
    }

    public function delete(int $id, DeleteReminderAction $action): void
    {
        $action->execute($this->getReminder($id), (int) auth()->id());

        $this->dispatch('reminder-changed');
    }

    public function complete(int $id, CompleteReminderAction $action): void
    {
        $action->execute($this->getReminder($id), (int) auth()->id());

        $this->dispatch('reminder-changed');
    }

    public function snooze(int $id, string $preset, SnoozeReminderAction $action): void
    {
        $until = match ($preset) {
            '1h' => now()->addHour(),
            'tonight' => now()->hour < 18 ? now()->setTime(18, 0) : now()->addHour(),
            'tomorrow' => now()->addDay()->setTime(9, 0),
            'nextweek' => now()->addWeek(),
            default => now()->addHour(),
        };

        $action->execute($this->getReminder($id), (int) auth()->id(), $until);

        $this->dispatch('reminder-changed');
    }

    public function snoozeHours(int $id, int $hours, SnoozeReminderAction $action): void
    {
        $hours = max(1, min(12, $hours));

        $action->execute($this->getReminder($id), (int) auth()->id(), now()->addHours($hours));

        $this->dispatch('reminder-changed');
    }

    public function stopRecurrence(int $id, StopRecurrenceAction $action): void
    {
        $action->execute($this->getReminder($id), (int) auth()->id());

        $this->dispatch('reminder-changed');
    }

    #[On('reminder-changed')]
    public function onReminderChanged(): void
    {
    }

    public function presenter(Reminder $reminder): ReminderPresenter
    {
        return new ReminderPresenter($reminder);
    }

    public function render()
    {
        return view('livewire.dashboard.reminder', [
            'filterOptions' => ReminderPresenter::filterOptions(),
            'columns' => ReminderPresenter::columns(),
            'snoozePresets' => ReminderPresenter::snoozePresets(),
            'channelToggles' => ReminderPresenter::channelToggles($this->remindableType !== null),
        ]);
    }

    private function getReminder(int $id): Reminder
    {
        return Reminder::query()->findOrFail($id);
    }

    private function hostDueDate(): ?Carbon
    {
        $column = match ($this->remindableType) {
            Task::class => 'deadline',
            Ticket::class => 'completion_deadline',
            Reservation::class => 'start_time',
            default => null,
        };

        if ($column === null || $this->remindableId === null) {
            return null;
        }

        $value = $this->remindableType::query()->whereKey($this->remindableId)->value($column);

        return $value ? Carbon::parse($value) : null;
    }

    private function seedDueFields(Carbon $due): void
    {
        $jDate = Jalalian::fromCarbon($due);

        $this->form->dueYear = (string) $jDate->getYear();
        $this->form->dueMonth = (string) $jDate->getMonth();
        $this->form->dueDay = (string) $jDate->getDay();
        $this->form->dueTime = $due->format('H:i');
    }

    private function closeForm(): void
    {
        $this->form->reset();
        $this->editingId = null;
        $this->activeTab = 'list';

        $this->dispatch('reminder-changed');
    }
}
