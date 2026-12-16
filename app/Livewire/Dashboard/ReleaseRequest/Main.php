<?php

namespace App\Livewire\Dashboard\ReleaseRequest;

use App\Enums\ReleaseRequestStatus;
use App\Enums\ReleaseRequestType;
use App\Livewire\Dashboard\ReleaseRequest\Actions\SubmitReleaseRequestAction;
use App\Livewire\Dashboard\ReleaseRequest\Forms\ReleaseRequestForm;
use App\Livewire\Dashboard\ReleaseRequest\Presentation\ReleaseRequestPresenter;
use App\Models\ReleaseRequest;
use App\Traits\Livewire\HasDateSpan;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Main extends Component
{
    use WithPagination, WithFileUploads, HasDateSpan;

    private const SORT_COLUMNS = [
        'created' => 'created_at',
        'title' => 'title',
        'type' => 'type',
        'status' => 'status',
    ];

    public ReleaseRequestForm $form;
    public bool $show = false;
    public string $activeTab = 'submit';
    public int $perPage = 5;
    public string $search = '';
    public string $typeFilter = '';
    public string $statusFilter = '';
    public string $sort = 'created';
    public string $sortDir = 'desc';

    public function mount(): void
    {
        abort_unless(auth()->check(), 401);
    }

    public function open(?string $type = null): void
    {
        $this->form->reset();
        $this->resetValidation();
        $this->activeTab = 'submit';
        $this->perPage = 5;
        $this->reset(['search', 'typeFilter', 'statusFilter', 'sort', 'sortDir', 'appliedDateParts']);
        $this->dateBasis = $this->appliedBasis = 'updated';
        $this->clearDateSpan();

        $resolved = ReleaseRequestType::tryFrom($type ?? '');
        $this->form->type = ($resolved ?? ReleaseRequestType::Recommendation)->value;

        $this->show = true;
    }

    public function close(): void
    {
        $this->show = false;
        $this->form->reset();
        $this->resetValidation();
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['submit', 'history'], true) ? $tab : 'submit';
    }

    public function loadMore(): void
    {
        $this->perPage = min($this->perPage + 5, 100);
    }

    public function updatedSearch(): void
    {
        $this->perPage = 5;
    }

    public function updatedTypeFilter(): void
    {
        $this->perPage = 5;
    }

    public function updatedStatusFilter(): void
    {
        $this->perPage = 5;
    }

    public function sortBy(string $column): void
    {
        if (!array_key_exists($column, self::SORT_COLUMNS)) {
            return;
        }

        if ($this->sort === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->sortDir = 'asc';
        }
    }

    public function filtersActive(): bool
    {
        return $this->search !== '' || $this->typeFilter !== '' || $this->statusFilter !== '' || $this->dateSpanActive();
    }

    public function resetSort(): void
    {
        $this->reset(['sort', 'sortDir']);
    }

    protected function afterDateSpanChange(): void
    {
        $this->perPage = 5;
    }

    public function removeAttachment(int $index): void
    {
        unset($this->form->attachments[$index]);
        $this->form->attachments = array_values($this->form->attachments);
    }

    #[Computed]
    public function myRequests()
    {
        return ReleaseRequest::where('user_id', auth()->id())
            ->select(['id', 'type', 'title', 'body', 'status', 'attachments', 'response', 'created_at', 'updated_at'])
            ->when($this->search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->whereRaw('INSTR(title, ?) > 0', [$this->search])
                ->orWhereRaw('INSTR(body, ?) > 0', [$this->search])))
            ->when(ReleaseRequestType::tryFrom($this->typeFilter), fn ($query, $type) => $query->forType($type))
            ->when(ReleaseRequestStatus::tryFrom($this->statusFilter), fn ($query, $status) => $query->forStatus($status))
            ->when($this->dateSpan(), fn ($query, $span) => $query->whereBetween($span[0], [$span[1], $span[2]]))
            ->orderBy(self::SORT_COLUMNS[$this->sort] ?? 'created_at', $this->sortDir === 'asc' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate(max(1, min($this->perPage, 100)));
    }

    public function submit(SubmitReleaseRequestAction $action): void
    {
        $action->execute($this->form);

        $this->dispatch('toast', message: 'درخواست شما با موفقیت ثبت شد.', type: 'success');
        $this->close();
    }

    #[Computed]
    public function types(): array
    {
        return ReleaseRequestType::cases();
    }

    public function render()
    {
        return view('livewire.dashboard.release-request');
    }

    #[Computed]
    public function presenter(): ReleaseRequestPresenter
    {
        return new ReleaseRequestPresenter();
    }
}