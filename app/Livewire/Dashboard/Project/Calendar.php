<?php

namespace App\Livewire\Dashboard\Project;

use App\Enums\TaskActivityType;
use App\Livewire\Dashboard\Project\Presentation\ProjectPresenter;
use App\Models\Project;
use App\Models\Reply;
use App\Models\Task;
use App\Models\Workflow;
use App\Services\Cache\ModelCacheVersion;
use App\Services\ProjectTask\TaskMetrics;
use App\Traits\Livewire\GuardsProjectAccess;
use App\Values\CalendarRange;
use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Defer;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Morilog\Jalali\Jalalian;

#[Defer]
class Calendar extends Component
{
    use GuardsProjectAccess;

    private const MARKER_ORDER = ['cycle-start' => 0, 'start' => 1, 'change' => 2, 'completed' => 3, 'deadline' => 4, 'cycle-end' => 5];

    #[Locked]
    public ?int $activeProjectId = null;
    #[Locked]
    public string $calendarNavDate = '';
    #[Locked]
    public string $selectedCalendarDay = '';

    private array $calendarBucketsCache = [];

    public function placeholder(): View
    {
        return view('livewire.dashboard.project.calendar.placeholder');
    }

    #[Computed]
    public function presenter(): ProjectPresenter
    {
        return new ProjectPresenter();
    }

    public function mount(?int $activeProjectId = null): void
    {
        $this->activeProjectId = $activeProjectId;

        $today = Jalalian::now()->format('Y-m-d');
        $this->calendarNavDate = $today;
        $this->selectedCalendarDay = $today;
    }

    private function calendarBucketsCacheSuffix(int $projectId, string $navDate): string
    {
        return sprintf(
            'project-calendar:%d:%s:%s:r%s:w%s:p%s',
            $projectId,
            $navDate,
            now()->toDateString(),
            ModelCacheVersion::version(Reply::class),
            ModelCacheVersion::version(Workflow::class),
            ModelCacheVersion::version(Project::class)
        );
    }

    private function calendarBuckets(string $navDate): array
    {
        $projectId = $this->activeProjectId;
        $key = ($projectId ?? 0) . ':' . $navDate;

        if (array_key_exists($key, $this->calendarBucketsCache)) {
            return $this->calendarBucketsCache[$key];
        }

        if (!$projectId) {
            return $this->calendarBucketsCache[$key] = $this->emptyCalendarBuckets();
        }

        try {
            return $this->calendarBucketsCache[$key] = ModelCacheVersion::remember(
                Task::class,
                $this->calendarBucketsCacheSuffix($projectId, $navDate),
                now()->addSeconds(ModelCacheVersion::defaultSeconds()),
                fn() => $this->buildCalendarBuckets($projectId, $navDate)
            );
        } catch (\Throwable) {
            return $this->calendarBucketsCache[$key] = $this->emptyCalendarBuckets();
        }
    }

    private function emptyGantt(): array
    {
        return [
            'rows' => [],
            'daysCount' => 0,
            'dayNumbers' => [],
            'today' => Jalalian::now()->format('Y-m-d'),
            'todayIndex' => null,
            'projectDeadline' => null,
            'projectDeadlineIndex' => null,
            'hasAnyTask' => false,
        ];
    }

    private function emptyCalendarBuckets(): array
    {
        return [
            'deadlineByDay' => [],
            'lifecycleByDay' => [],
            'cycleByDay' => [],
            'overdueCarry' => [],
            'gantt' => $this->emptyGantt(),
        ];
    }

    private function buildCalendarBuckets(int $projectId, string $navDate): array
    {
        $range = CalendarRange::fromNavigation($navDate, 'month');
        $deadlineByDay = [];
        $lifecycleByDay = [];
        $overdueCarry = [];
        $ganttRows = [];

        $today = Jalalian::now()->format('Y-m-d');
        $todayStart = Jalalian::fromFormat('Y-m-d', $today)->toCarbon()->startOfDay();
        $daysCount = count($range->days());
        $rangeStart = $range->start->copy()->startOfDay();
        $dayIndexOf = fn(Carbon $carbon): int => (int) round($rangeStart->diffInDays($carbon->copy()->startOfDay(), false));

        $cycleByDay = [];
        $workflows = Workflow::forProject($projectId)
            ->whereIn('status', [Workflow::STATUS_ACTIVE, Workflow::STATUS_COMPLETED, Workflow::STATUS_CANCELLED])
            ->get(['id', 'name', 'status', 'started_at', 'completed_at']);

        foreach ($workflows as $wf) {
            if ($wf->started_at && $wf->started_at->between($range->start, $range->end)) {
                $day = Jalalian::fromCarbon($wf->started_at)->format('Y-m-d');
                $cycleByDay[$day][] = [
                    'marker' => 'cycle-start',
                    'workflow_id' => $wf->id,
                    'name' => $wf->name,
                    'time' => Jalalian::fromCarbon($wf->started_at)->format('H:i'),
                ];
            }

            if ($wf->completed_at && $wf->completed_at->between($range->start, $range->end)) {
                $day = Jalalian::fromCarbon($wf->completed_at)->format('Y-m-d');
                $cycleByDay[$day][] = [
                    'marker' => 'cycle-end',
                    'workflow_id' => $wf->id,
                    'name' => $wf->name,
                    'status' => $wf->status,
                    'time' => Jalalian::fromCarbon($wf->completed_at)->format('H:i'),
                ];
            }
        }

        $tasks = Task::where('project_id', $projectId)
            ->with('detail:id,task_id,checklist')
            ->get(['id', 'title', 'created_at', 'deadline', 'status', 'archived_at', 'completed_at'])
            ->sort(function (Task $a, Task $b) {
                if (($a->deadline === null) xor ($b->deadline === null)) {
                    return $a->deadline === null ? 1 : -1;
                }
                return [$a->deadline?->timestamp, $a->created_at->timestamp] <=> [$b->deadline?->timestamp, $b->created_at->timestamp];
            });

        $slipCounts = [];
        $slipFrom = [];

        if ($tasks->isNotEmpty()) {
            $slips = Reply::query()
                ->where('repliable_type', Task::class)
                ->whereIn('repliable_id', Task::query()->where('project_id', $projectId)->select('id'))
                ->where('type', TaskActivityType::DeadlineChange)
                ->orderBy('created_at')
                ->get(['repliable_id', 'payload']);

            foreach ($slips as $reply) {
                $taskId = $reply->repliable_id;
                $slipCounts[$taskId] = ($slipCounts[$taskId] ?? 0) + 1;
                $slipFrom[$taskId] ??= $this->gregorianDayToJalali($reply->payload['from'] ?? null);
            }
        }

        foreach ($tasks as $task) {
            if ($task->deadline && $task->deadline->between($range->start, $range->end)) {
                $day = Jalalian::fromCarbon($task->deadline)->format('Y-m-d');
                $deadlineByDay[$day][] = [
                    'task_id' => $task->id,
                    'title' => $task->title,
                    'date' => $day,
                    'time' => Jalalian::fromCarbon($task->deadline)->format('H:i'),
                    'isResolved' => $task->status === 'done' || $task->archived_at !== null,
                    'slipCount' => $slipCounts[$task->id] ?? 0,
                    'slipFrom' => $slipFrom[$task->id] ?? null,
                ];
            }

            if ($task->created_at->between($range->start, $range->end)) {
                $day = Jalalian::fromCarbon($task->created_at)->format('Y-m-d');
                $lifecycleByDay[$day][] = [
                    'marker' => 'start',
                    'task_id' => $task->id,
                    'title' => $task->title,
                    'time' => Jalalian::fromCarbon($task->created_at)->format('H:i'),
                    'at' => $task->created_at->format('Y-m-d H:i:s'),
                ];
            }
        }

        if ($tasks->isNotEmpty()) {
            $titles = $tasks->pluck('title', 'id');

            $statusChanges = Reply::query()
                ->where('repliable_type', Task::class)
                ->whereIn('repliable_id', Task::query()->where('project_id', $projectId)->select('id'))
                ->where('type', TaskActivityType::StatusChange)
                ->whereBetween('created_at', [$range->start, $range->end])
                ->orderBy('created_at')
                ->get(['id', 'repliable_id', 'payload', 'created_at']);

            foreach ($statusChanges as $reply) {
                $day = Jalalian::fromCarbon($reply->created_at)->format('Y-m-d');
                $to = $reply->payload['to'] ?? null;
                $lifecycleByDay[$day][] = [
                    'marker' => $to === 'done' ? 'completed' : 'change',
                    'task_id' => $reply->repliable_id,
                    'title' => $titles[$reply->repliable_id] ?? '',
                    'time' => Jalalian::fromCarbon($reply->created_at)->format('H:i'),
                    'from' => $reply->payload['from'] ?? null,
                    'to' => $to,
                    'at' => $reply->created_at->format('Y-m-d H:i:s'),
                ];
            }
        }

        foreach ($tasks as $task) {
            $isOpen = !in_array($task->status, TaskMetrics::SETTLED_STATUSES, true) && $task->archived_at === null;
            $hasDeadline = $task->deadline !== null;

            $spanEnd = $hasDeadline && $task->completed_at?->gt($task->deadline) ? $task->completed_at : $task->deadline;

            $visible = match (true) {
                $isOpen => $task->created_at->lte($range->end),
                !$hasDeadline => (bool) $task->completed_at?->between($rangeStart, $range->end),
                default => $spanEnd->gte($rangeStart) && $task->created_at->lte($range->end),
            };

            if (!$visible) {
                continue;
            }

            if ($hasDeadline && $isOpen && $task->deadline->lt($rangeStart)) {
                $overdueCarry[] = [
                    'task_id' => $task->id,
                    'title' => $task->title,
                    'date' => Jalalian::fromCarbon($task->deadline)->format('Y-m-d'),
                    'time' => Jalalian::fromCarbon($task->deadline)->format('H:i'),
                    'isResolved' => false,
                    'slipCount' => $slipCounts[$task->id] ?? 0,
                    'slipFrom' => $slipFrom[$task->id] ?? null,
                ];
            }

            $deadIdx = $hasDeadline ? $dayIndexOf($task->deadline) : null;
            $rawStartIdx = $dayIndexOf($task->created_at);
            $rawEndIdx = $task->completed_at !== null
                ? $dayIndexOf($task->completed_at)
                : ($hasDeadline ? $deadIdx : $daysCount - 1);

            $startIdx = max(0, min($rawStartIdx, $daysCount - 1));
            $endIdx = max(0, min($rawEndIdx, $daysCount - 1));

            if ($deadIdx !== null && $deadIdx < $rawStartIdx) {
                $startIdx = max(0, min($deadIdx, $daysCount - 1));
                $endIdx = $startIdx;
            }
            if ($endIdx < $startIdx) {
                $endIdx = $startIdx;
            }

            $tailStartPct = null;
            $tailWidthPct = null;

            if ($hasDeadline) {
                if ($isOpen && $task->deadline->copy()->startOfDay()->lt($todayStart)) {
                    $tailFrom = max($deadIdx + 1, 0);
                    $tailTo = min($dayIndexOf($todayStart), $daysCount - 1);
                    if ($tailTo >= $tailFrom) {
                        $tailStartPct = round($tailFrom / $daysCount * 100, 2);
                        $tailWidthPct = round(($tailTo - $tailFrom + 1) / $daysCount * 100, 2);
                    }
                } elseif (!$isOpen && $task->completed_at !== null
                    && $task->completed_at->copy()->startOfDay()->gt($task->deadline->copy()->startOfDay())) {
                    $tailFrom = max($deadIdx + 1, 0);
                    $tailTo = min($dayIndexOf($task->completed_at), $daysCount - 1);
                    if ($tailTo >= $tailFrom) {
                        $tailStartPct = round($tailFrom / $daysCount * 100, 2);
                        $tailWidthPct = round(($tailTo - $tailFrom + 1) / $daysCount * 100, 2);
                    }
                }
            }

            $ganttRows[] = [
                'task_id' => $task->id,
                'title' => $task->title,
                'startPct' => round($startIdx / $daysCount * 100, 2),
                'widthPct' => round((($endIdx - $startIdx) + 1) / $daysCount * 100, 2),
                'progressPct' => $task->progress_percent,
                'slipCount' => $slipCounts[$task->id] ?? 0,
                'slipFrom' => $slipFrom[$task->id] ?? null,
                'isDone' => $task->status === 'done' || $task->archived_at !== null,
                'hasDeadline' => $hasDeadline,
                'leftClipped' => $rawStartIdx < 0,
                'rightClipped' => $rawEndIdx > $daysCount - 1 || (!$hasDeadline && $isOpen),
                'tailStartPct' => $tailStartPct,
                'tailWidthPct' => $tailWidthPct,
            ];
        }

        $todayIdx = $dayIndexOf($todayStart);
        $dayNumbers = array_map(fn(Carbon $day) => (int) Jalalian::fromCarbon($day)->format('j'), $range->days());

        $projectDeadline = null;
        $projectDeadlineIndex = null;

        try {
            $deadlineSetting = Project::query()->find($projectId)?->charter()->cap();
            if ($deadlineSetting) {
                $deadlineCarbon = Carbon::parse($deadlineSetting)->startOfDay();
                $projectDeadline = Jalalian::fromCarbon($deadlineCarbon)->format('Y-m-d');
                $deadlineIdx = $dayIndexOf($deadlineCarbon);
                if ($deadlineIdx >= 0 && $deadlineIdx < $daysCount) {
                    $projectDeadlineIndex = $deadlineIdx;
                }
            }
        } catch (\Throwable) {
            $projectDeadline = null;
            $projectDeadlineIndex = null;
        }

        return [
            'deadlineByDay' => $deadlineByDay,
            'lifecycleByDay' => $lifecycleByDay,
            'cycleByDay' => $cycleByDay,
            'overdueCarry' => $overdueCarry,
            'gantt' => [
                'rows' => $ganttRows,
                'daysCount' => $daysCount,
                'dayNumbers' => $dayNumbers,
                'today' => $today,
                'todayIndex' => $todayIdx >= 0 && $todayIdx < $daysCount ? $todayIdx : null,
                'projectDeadline' => $projectDeadline,
                'projectDeadlineIndex' => $projectDeadlineIndex,
                'hasAnyTask' => $tasks->isNotEmpty(),
            ],
        ];
    }

    private function gregorianDayToJalali(?string $gregorian): ?string
    {
        if (!$gregorian) {
            return null;
        }

        try {
            return Jalalian::fromCarbon(Carbon::parse($gregorian))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function deadlineEventsByDay(string $navDate): array
    {
        return $this->calendarBuckets($navDate)['deadlineByDay'];
    }

    private function lifecycleEventsByDay(string $navDate): array
    {
        return $this->calendarBuckets($navDate)['lifecycleByDay'];
    }

    private function cycleEventsByDay(string $navDate): array
    {
        return $this->calendarBuckets($navDate)['cycleByDay'];
    }

    #[Computed]
    public function ganttRows(): array
    {
        if (!$this->activeProjectId || $this->calendarNavDate === '') {
            return $this->emptyGantt();
        }

        try {
            return $this->calendarBuckets($this->calendarNavDate)['gantt'] ?? $this->emptyGantt();
        } catch (\Throwable) {
            return $this->emptyGantt();
        }
    }

    #[Computed]
    public function overdueCarry(): array
    {
        if (!$this->activeProjectId || $this->calendarNavDate === '') {
            return [];
        }

        try {
            return $this->calendarBuckets($this->calendarNavDate)['overdueCarry'] ?? [];
        } catch (\Throwable) {
            return [];
        }
    }

    #[Computed]
    public function calendarDays(): array
    {
        $empty = ['days' => [], 'label' => '', 'weekLabels' => CalendarRange::WEEK_DAY_LABELS];
        if (!$this->activeProjectId || $this->calendarNavDate === '') {
            return $empty;
        }

        try {
            $range = CalendarRange::fromNavigation($this->calendarNavDate, 'month');
        } catch (\Throwable) {
            return $empty;
        }

        $byDay = $this->deadlineEventsByDay($this->calendarNavDate);
        $lifecycleByDay = $this->lifecycleEventsByDay($this->calendarNavDate);
        $cycleByDay = $this->cycleEventsByDay($this->calendarNavDate);
        $projectDeadline = $this->calendarBuckets($this->calendarNavDate)['gantt']['projectDeadline'] ?? null;
        $today = Jalalian::now()->format('Y-m-d');
        $offset = $range->weekdayOffset();
        $days = [];
        for ($i = 0; $i < $offset; $i++) {
            $days[] = null;
        }
        foreach ($range->days() as $carbon) {
            $date = Jalalian::fromCarbon($carbon)->format('Y-m-d');
            $dayNum = (int) Jalalian::fromCarbon($carbon)->format('j');
            $buckets = $byDay[$date] ?? [];
            $markerTypes = array_column($lifecycleByDay[$date] ?? [], 'marker');
            $cycleMarkerTypes = array_column($cycleByDay[$date] ?? [], 'marker');
            $days[] = [
                'day' => $dayNum,
                'date' => $date,
                'isToday' => $date === $today,
                'isSelected' => $date === $this->selectedCalendarDay,
                'hasDeadline' => !empty($buckets),
                'hasOpenDeadline' => in_array(false, array_column($buckets, 'isResolved'), true),
                'deadlineCount' => count($buckets),
                'hasStart' => in_array('start', $markerTypes, true),
                'hasChange' => in_array('change', $markerTypes, true),
                'hasCompleted' => in_array('completed', $markerTypes, true),
                'hasCycleStart' => in_array('cycle-start', $cycleMarkerTypes, true),
                'hasCycleEnd' => in_array('cycle-end', $cycleMarkerTypes, true),
                'cycleCount' => count($cycleByDay[$date] ?? []),
                'hasProjectDeadline' => $projectDeadline !== null && $date === $projectDeadline,
            ];
        }

        return [
            'days' => $days,
            'label' => $range->jalaliLabel(),
            'weekLabels' => CalendarRange::WEEK_DAY_LABELS,
            'today' => $today,
        ];
    }

    #[Computed]
    public function monthAgenda(): array
    {
        if (!$this->activeProjectId || $this->calendarNavDate === '') {
            return [];
        }

        $deadlines = collect($this->deadlineEventsByDay($this->calendarNavDate))
            ->flatMap(fn(array $events, string $date) => collect($events)->map(fn(array $e) => [
                'marker' => 'deadline',
                'date' => $date,
                'day' => (int) Jalalian::fromFormat('Y-m-d', $date)->format('j'),
                'title' => $e['title'],
                'task_id' => $e['task_id'],
                'time' => $e['time'],
                'isResolved' => $e['isResolved'],
                'slipCount' => $e['slipCount'] ?? 0,
                'slipFrom' => $e['slipFrom'] ?? null,
            ]));

        $lifecycle = collect($this->lifecycleEventsByDay($this->calendarNavDate))
            ->flatMap(fn(array $events, string $date) => collect($events)->map(fn(array $e) => [
                'marker' => $e['marker'],
                'date' => $date,
                'day' => (int) Jalalian::fromFormat('Y-m-d', $date)->format('j'),
                'title' => $e['title'],
                'task_id' => $e['task_id'],
                'time' => $e['time'],
                'from' => $e['from'] ?? null,
                'to' => $e['to'] ?? null,
            ]));

        $cycles = collect($this->cycleEventsByDay($this->calendarNavDate))
            ->flatMap(fn(array $events, string $date) => collect($events)->map(fn(array $e) => [
                'marker' => $e['marker'],
                'date' => $date,
                'day' => (int) Jalalian::fromFormat('Y-m-d', $date)->format('j'),
                'name' => $e['name'],
                'workflow_id' => $e['workflow_id'],
                'time' => $e['time'],
                'status' => $e['status'] ?? null,
            ]));

        return $deadlines->concat($lifecycle)->concat($cycles)
            ->sortBy(fn(array $e) => [$e['date'], $e['time'], self::MARKER_ORDER[$e['marker']] ?? 9])
            ->values()
            ->all();
    }

    #[Computed]
    public function selectedDayDeadlines(): array
    {
        if (!$this->activeProjectId || $this->selectedCalendarDay === '') {
            return [];
        }

        return $this->deadlineEventsByDay($this->calendarNavDate)[$this->selectedCalendarDay] ?? [];
    }

    #[Computed]
    public function selectedDayLifecycle(): array
    {
        if (!$this->activeProjectId || $this->selectedCalendarDay === '') {
            return [];
        }

        $events = $this->lifecycleEventsByDay($this->calendarNavDate)[$this->selectedCalendarDay] ?? [];

        return collect($events)->map(function (array $event) {
            if (($event['from'] ?? null) !== 'pending') {
                return $event;
            }

            $prior = Reply::query()
                ->where('repliable_type', Task::class)
                ->where('repliable_id', $event['task_id'])
                ->where('type', TaskActivityType::StatusChange)
                ->where('created_at', '<', $event['at'])
                ->orderByDesc('created_at')
                ->first(['created_at']);

            if ($prior) {
                $event['pausedMinutes'] = $prior->created_at->diffInMinutes($event['at']);
            }

            return $event;
        })->sortBy('at')->values()->all();
    }

    #[Computed]
    public function selectedDayCycle(): array
    {
        if (!$this->activeProjectId || $this->selectedCalendarDay === '') {
            return [];
        }

        return $this->cycleEventsByDay($this->calendarNavDate)[$this->selectedCalendarDay] ?? [];
    }

    #[Computed]
    public function selectedDayTimeline(): array
    {
        $deadlines = collect($this->selectedDayDeadlines)->map(fn(array $e) => [...$e, 'marker' => 'deadline']);

        return $deadlines->concat($this->selectedDayLifecycle)->concat($this->selectedDayCycle)
            ->sortBy(fn(array $e) => [$e['time'], self::MARKER_ORDER[$e['marker']] ?? 9])
            ->values()
            ->all();
    }

    public function prevMonth(): void
    {
        $this->calendarNavDate = CalendarRange::advanceMonths($this->calendarNavDate, -1);
        $this->invalidateProjectCalendarComputeds();
    }

    public function nextMonth(): void
    {
        $this->calendarNavDate = CalendarRange::advanceMonths($this->calendarNavDate, 1);
        $this->invalidateProjectCalendarComputeds();
    }

    public function calendarToday(): void
    {
        $today = Jalalian::now()->format('Y-m-d');
        $this->calendarNavDate = $today;
        $this->selectedCalendarDay = $today;
        $this->invalidateProjectCalendarComputeds();
    }

    public function selectCalendarDay(string $jalaliYmd): void
    {
        try {
            Jalalian::fromFormat('Y-m-d', $jalaliYmd);
        } catch (\Throwable) {
            return;
        }

        $this->selectedCalendarDay = $jalaliYmd;
        $this->invalidateProjectCalendarComputeds();
    }

    private function invalidateProjectCalendarComputeds(): void
    {
        $this->calendarBucketsCache = [];
        unset($this->calendarDays, $this->selectedDayDeadlines, $this->selectedDayLifecycle, $this->selectedDayCycle, $this->selectedDayTimeline, $this->monthAgenda, $this->ganttRows, $this->overdueCarry);
    }

    public function refreshCalendar(): void
    {
        $this->calendarBucketsCache = [];
        unset($this->calendarDays, $this->selectedDayDeadlines, $this->selectedDayLifecycle, $this->selectedDayCycle, $this->selectedDayTimeline, $this->monthAgenda, $this->ganttRows, $this->overdueCarry);
    }

    public function render(): View
    {
        return view('livewire.dashboard.project.calendar', [
            'presenter' => new ProjectPresenter(),
        ]);
    }
}
