<?php

namespace App\Livewire\Dashboard\Profile;

use App\Models\Appreciation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class Appreciations extends Component
{
    use WithPagination, WithoutUrlPagination;

    #[Locked]
    public int $ownerId;

    #[Locked]
    public string $direction = 'received';

    public function mount(?int $ownerId = null): void
    {
        abort_unless(auth()->check(), 403);
        $this->ownerId = $ownerId ?? (int) auth()->id();
    }

    public function chooseDirection(string $direction): void
    {
        if (!in_array($direction, ['received', 'sent'], true)) {
            return;
        }

        $this->direction = $direction;
        $this->resetPage('appreciationsPage');
    }

    #[On('appreciation-sent')]
    public function refreshAppreciations(): void
    {
        $this->resetPage('appreciationsPage');
    }

    public function render(): View
    {
        abort_if(tenantOff('status:appreciations'), 404);
        abort_unless(auth()->check(), 403);
        abort_unless(User::query()->visibleOnBoard()->whereKey($this->ownerId)->exists(), 404);

        $received = $this->direction === 'received';
        $query = $this->history($received);

        return view('livewire.dashboard.profile.appreciations', [
            'received' => $received,
            'notes' => $query->with($received ? 'sender:id,name' : 'recipient:id,name')
                ->latest()->orderByDesc('id')->simplePaginate(18, pageName: 'appreciationsPage'),
        ]);
    }

    private function history(bool $received): Builder
    {
        return Appreciation::query()->where($received ? 'recipient_id' : 'sender_id', $this->ownerId);
    }
}
