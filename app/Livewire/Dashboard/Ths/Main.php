<?php

namespace App\Livewire\Dashboard\Ths;

use App\Livewire\Dashboard\Ths\Actions\SubmitRatingAction;
use App\Livewire\Dashboard\Ths\Actions\SubmitTicketAction;
use App\Livewire\Dashboard\Ths\Actions\SuggestTicketTextAction;
use App\Livewire\Dashboard\Ths\Forms\RatingForm;
use App\Livewire\Dashboard\Ths\Forms\TicketForm;
use App\Livewire\Dashboard\Ths\Presentation\TicketPresenter;
use App\Models\Department;
use App\Models\Ticket;
use App\Services\Ai\AiClient;
use App\Services\Ticket\TicketInsightsService;
use App\Support\TicketAccessPolicy;
use App\Traits\Livewire\AnnouncesInvalidForm;
use App\Traits\Livewire\FocusOnRecord;
use App\Traits\Livewire\HasDateSpan;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Lazy]
class Main extends Component
{
    use AnnouncesInvalidForm;
    use FocusOnRecord;
    use HasDateSpan;
    use WithFileUploads;

    private const SORT_COLUMNS = [
        'created' => 'created_at',
        'subject' => 'request_subject',
        'status' => 'status',
        'priority' => 'priority',
    ];

    public TicketForm $ticket;
    public RatingForm $rating;

    #[Locked]
    public ?int $ticketToRateId = null;
    public ?array $selectedTicket = null;

    #[Url(as: 'tab')]
    public string $activeTab = 'new';
    public string $modalTab = 'request';
    public array $requestAreas = [];
    public array $departmentOptions = [];

    #[Locked]
    public array $typicalMap = [];

    #[Url(as: 'queue')]
    public string $listFilter = 'mine';
    public int $perPage = 10;
    public int $inboxPerPage = 10;
    public string $statusFilter = 'all';
    public string $ticketSearch = '';
    public string $sort = 'created';
    public string $sortDir = 'desc';

    public function removeTicketFile(int $index): void
    {
        unset($this->ticket->files[$index]);
        $this->ticket->files = array_values($this->ticket->files);
    }

    public function focusRecord(int $id): bool
    {
        $ticket = Ticket::find($id);

        if ($ticket && TicketAccessPolicy::canView($ticket, auth()->user())) {
            $this->viewTicket($id);
            $this->modalTab = 'response';
            return true;
        }

        return false;
    }

    public function loadMore(): void
    {
        if ($this->listFilter !== 'actionable' && $this->dateParts() !== $this->appliedDateParts) {
            [$this->fromYear, $this->fromMonth, $this->fromDay, $this->toYear, $this->toMonth, $this->toDay] = $this->appliedDateParts;
            return;
        }

        if (! $this->activeTickets->hasMorePages()) {
            return;
        }

        if ($this->listFilter !== 'mine') {
            $this->inboxPerPage += 10;
        } else {
            $this->perPage += 10;
        }

        unset($this->tickets, $this->inboxTickets, $this->departmentTickets, $this->activeTickets, $this->totalTickets);
    }

    public function updatedPerPage(): void
    {
        $this->perPage = max(1, min($this->perPage, 100));
    }

    public function updatedInboxPerPage(): void
    {
        $this->inboxPerPage = max(1, min($this->inboxPerPage, 100));
    }

    public function updatedTicketSearch(): void
    {
        $this->perPage = $this->inboxPerPage = 10;
    }

    protected function afterDateSpanChange(): void
    {
        $this->perPage = $this->inboxPerPage = 10;
    }

    public function setListFilter(string $filter): void
    {
        if (!in_array($filter, ['mine', 'actionable', 'department'], true) || $this->listFilter === $filter || ($filter === 'department' && !$this->isHead)) {
            return;
        }

        $this->listFilter = $filter;
        $this->perPage = 10;
        $this->inboxPerPage = 10;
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

        $this->perPage = $this->inboxPerPage = 10;
    }

    private function sortExpression(): string
    {
        return match ($this->sort) {
            'priority' => "FIELD(priority, 'low', 'medium', 'high')",
            'status' => "FIELD(status, 'open', 'in-progress', 'closed')",
            default => self::SORT_COLUMNS[$this->sort] ?? 'created_at',
        };
    }

    public function resetSort(): void
    {
        $this->sort = 'created';
        $this->sortDir = 'desc';
        $this->perPage = $this->inboxPerPage = 10;
    }

    public function toggleActionableFilter(): void
    {
        $this->setListFilter($this->listFilter === 'actionable' ? 'mine' : 'actionable');
    }

    public function toggleDepartmentFilter(): void
    {
        $this->setListFilter($this->listFilter === 'department' ? 'mine' : 'department');
    }

    public function updatedStatusFilter(): void
    {
        $this->perPage = $this->inboxPerPage = 10;
    }

    #[Computed]
    public function isHead(): bool
    {
        $deptCode = auth()->user()->profile?->department_id;

        return $deptCode && auth()->user()->isHeadOfDepartment($deptCode);
    }

    #[Computed]
    public function activeTickets()
    {
        return match ($this->listFilter) {
            'actionable' => $this->inboxTickets,
            'department' => $this->departmentTickets,
            default => $this->tickets,
        };
    }

    public function mount(): void
    {
        $this->ticket->requestTypeOptions = Ticket::$requestTypeOptions;
        $this->departmentOptions = Department::getOfferedTicketOptions()->toArray();
        $this->loadRequestAreas();

        $this->ticketToRateId = $this->unratedTicketId();

        $this->appliedDateParts = $this->dateParts();

        if ($this->listFilter === 'department' && !$this->isHead) {
            $this->listFilter = 'mine';
        }

        if ($this->ticketToRateId) {
            $this->activeTab = 'rate';
        }

        if (!in_array($this->activeTab, $this->ticketToRateId ? ['rate', 'log'] : ['new', 'log'], true)) {
            $this->activeTab = $this->ticketToRateId ? 'rate' : 'new';
        }
    }

    #[Computed]
    public function ticketToRate(): ?Ticket
    {
        return $this->ticketToRateId ? Ticket::awaitingRatingBy((int) auth()->id())->find($this->ticketToRateId) : null;
    }

    public function rate($score): void
    {
        $this->rating->score = (int)$score;
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.ths.placeholder', [
            'tab' => request()->query('tab', 'new'),
        ])
            ->extends('layouts.app')
            ->section('content');
    }

    public function render()
    {
        return view('livewire.dashboard.ths', [
            'presenter' => new TicketPresenter(),
        ])->extends('layouts.app')->section('content');
    }

    public function submitRating(SubmitRatingAction $action): void
    {
        if ($this->ticketToRateId === null) {
            return;
        }

        try {
            $action->execute($this->rating, $this->ticketToRateId, auth()->user());
            $this->dispatch('toast', message: 'از بازخورد شما سپاسگزاریم.', type: 'success');
        } catch (HttpException) {
            $this->dispatch('toast', message: 'این تیکت دیگر قابل ارزیابی نیست.', type: 'error');
        }

        $this->rating->reset();
        $this->ticketToRateId = $this->unratedTicketId();
        unset($this->ticketToRate);

        if ($this->ticketToRateId === null) {
            $this->activeTab = 'new';
        }
    }

    public function submitTicket(SubmitTicketAction $action): void
    {
        try {
            $action->execute($this->ticket);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            report($e);
            $this->dispatch('toast', message: 'ثبت درخواست ناموفق بود. لطفاً دوباره تلاش کنید.', type: 'error');
            return;
        }

        $this->ticket->reset();
        $this->ticket->requestType = 'support';
        $this->ticket->priority = 'low';
        $this->loadRequestAreas();

        $this->activeTab = 'log';
        $this->dispatch('toast', message: 'درخواست شما با موفقیت ثبت شد.', type: 'success');
    }

    public function suggestTicketText(SuggestTicketTextAction $action): array
    {
        $result = $action->execute($this->ticket);

        if ($result['error']) {
            $this->dispatch('toast', message: match ($result['error']) {
                'busy' => 'لطفاً چند لحظه صبر کنید.',
                'blocked' => 'متن شما توسط سرویس هوش مصنوعی پذیرفته نشد؛ یک الگوی آماده درج شد و این بار از سهمیه کسر شد.',
                'too_large' => 'پاسخ هوش مصنوعی کامل نشد؛ یک الگوی آماده درج شد و این بار از سهمیه کسر شد.',
                'empty' => 'پاسخ هوش مصنوعی قابل استفاده نبود؛ یک الگوی آماده درج شد و این بار از سهمیه کسر شد.',
                'long' => 'برای دریافت پیشنهاد، متن را کوتاه‌تر کنید.',
                'quota' => AiClient::disabled('ticket') ? AiClient::DEMO_OFF . ' یک الگوی آماده درج شد.' : 'سهمیهٔ امروز تمام شد؛ یک الگوی آماده درج شد.',
                default => 'دستیار هوشمند در دسترس نیست؛ یک الگوی آماده درج شد.',
            }, type: in_array($result['error'], ['busy', 'quota', 'long'], true) ? 'warning' : 'error');
        }

        return Arr::only($result, ['source', 'question', 'blanks', 'left']);
    }

    #[Computed]
    public function aiLeft(): int
    {
        return max(0, Ticket::quotaCap() - Ticket::quotaUsed((int) auth()->id()));
    }

    #[Computed]
    public function aiMeter(): array
    {
        return Ticket::quotaMeter((int) auth()->id());
    }

    public function switchTab(string $tab): void
    {
        if (in_array($tab, ['request', 'response'])) {
            $this->modalTab = $tab;
            return;
        }

        if ($this->ticketToRateId && !$this->ticketToRate) {
            $this->ticketToRateId = $this->unratedTicketId();
            unset($this->ticketToRate);
            if (!$this->ticketToRateId && $this->activeTab === 'rate') {
                $this->activeTab = 'new';
            }
        }

        if ($tab === 'rate') {
            $this->ticketToRateId ??= $this->unratedTicketId();
        }

        if ($this->activeTab === $tab) return;

        if (!in_array($tab, $this->ticketToRateId ? ['rate', 'log'] : ['new', 'log'], true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->perPage = $this->inboxPerPage = 10;
    }

    #[Computed]
    public function inboxTickets()
    {
        return $this->applyStatusFilter(Ticket::query()
            ->with('assignee', 'requester')
            ->withCount('replies')
            ->actionableBy(auth()->user()))
            ->searchTerm($this->ticketSearch)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->inboxPerPage, ['*'], 'inboxPage');
    }

    #[Computed]
    public function departmentTickets()
    {
        abort_unless($this->isHead, 403);

        return $this->applyListControls(Ticket::query()
            ->with('assignee', 'requester')
            ->withCount('replies')
            ->targetedAt(auth()->user()->profile->department_id))
            ->paginate($this->inboxPerPage, ['*'], 'inboxPage');
    }

    #[Computed]
    public function tickets()
    {
        return $this->applyListControls(Ticket::query()
            ->with('assignee')
            ->withCount('replies')
            ->where('requester_id', auth()->id()))
            ->paginate($this->perPage);
    }

    private function applyStatusFilter(Builder $query): Builder
    {
        return $query->when(in_array($this->statusFilter, ['open', 'in-progress', 'closed'], true), fn($q) => $q->where('status', $this->statusFilter));
    }

    private function applyListControls(Builder $query): Builder
    {
        return $this->applyStatusFilter($query)
            ->searchTerm($this->ticketSearch)
            ->when($this->dateSpan(), fn($q, $span) => $q->whereBetween($span[0], [$span[1], $span[2]]))
            ->orderByRaw($this->sortExpression() . ($this->sortDir === 'asc' ? ' asc' : ' desc'))
            ->orderByDesc('id');
    }

    #[Computed]
    public function totalTickets(): int
    {
        return $this->activeTickets->total();
    }

    public function updated($prop): void
    {
        if (Str::startsWith($prop, 'ticket.files')) {
            $this->resetErrorBag($prop);
        }
    }

    public function updatedTicketRequestType($value): void
    {
        $this->loadRequestAreas();
        $this->ticket->requestArea = '';
    }

    public function updatedTicketTargetDepartment($value): void
    {
        $deptCode = $value !== 'N/A' ? $value : null;
        $this->ticket->requestTypeOptions = Ticket::getCustomRequestTypeOptions($deptCode);

        if (!array_key_exists($this->ticket->requestType, $this->ticket->requestTypeOptions)) {
            $this->ticket->requestType = array_key_first($this->ticket->requestTypeOptions) ?? 'support';
        }

        $this->typicalMap = app(TicketInsightsService::class)->typicalCloseMap($deptCode);
        $this->loadRequestAreas();
        $this->ticket->requestArea = '';
    }

    public function viewTicket(int $ticketId): void
    {
        $ticket = Ticket::with('assignee:id,name', 'requester:id,name')->withCount('replies')->find($ticketId);

        if (!$ticket || !TicketAccessPolicy::canView($ticket, auth()->user())) {
            $this->dispatch('toast', message: 'تیکت موردنظر در دسترس نیست.', type: 'error');
            $this->selectedTicket = null;
            return;
        }

        $this->selectedTicket = (new TicketPresenter())->snapshot($ticket);
        $this->modalTab = 'request';
    }

    #[On('ths-ticket-updated')]
    public function refreshSelectedTicket(): void
    {
        unset($this->tickets, $this->inboxTickets, $this->departmentTickets, $this->activeTickets, $this->totalTickets);

        if ($this->selectedTicket === null) {
            return;
        }

        $tab = $this->modalTab;
        $this->viewTicket($this->selectedTicket['id']);
        $this->modalTab = $tab;
    }

    private function unratedTicketId(): ?int
    {
        return Ticket::awaitingRatingBy(auth()->id())->value('id');
    }

    protected function announceInvalidOn(): array
    {
        return ['submitTicket'];
    }

    protected function recordFocusType(): string
    {
        return 'ticket';
    }

    private function loadRequestAreas(): void
    {
        $deptCode = $this->ticket->targetDepartment !== 'N/A' ? $this->ticket->targetDepartment : null;
        $options = Ticket::getCustomRequestAreaOptions($deptCode, $this->ticket->requestType);
        $this->requestAreas = empty($options) ? (Ticket::$requestAreaOptions[$this->ticket->requestType] ?? []) : $options;
    }
}
