<?php

namespace App\Livewire\Dashboard\TaskBoard\Actions;

use App\Enums\TaskActivityType;
use App\Enums\TaskStatus;
use App\Models\Reply;
use App\Models\Task;
use App\Values\CalendarRange;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Morilog\Jalali\Jalalian;
use Throwable;

class BuildTaskGanttAction
{
    public function execute(Builder $scopedQuery, string $nav, bool $showArchived = false, int $limit = 40): array
    {
        $range = CalendarRange::fromNavigation($nav, 'month');
        $today = Jalalian::now()->format('Y-m-d');
        $todayStart = Jalalian::fromFormat('Y-m-d', $today)->toCarbon()->startOfDay();
        $daysCount = count($range->days());
        $rangeStart = $range->start->copy()->startOfDay();
        $dayIndexOf = fn(Carbon $carbon): int => (int) round($rangeStart->diffInDays($carbon->copy()->startOfDay(), false));

        $anyTask = clone $scopedQuery;

        $tasks = $scopedQuery
            ->when(!$showArchived, fn(Builder $q) => $q->whereNull('archived_at'))
            ->where('created_at', '<=', $range->end)
            ->where(fn(Builder $q) => $q
                ->where(fn(Builder $open) => $open->whereNull('archived_at')->where('status', '!=', TaskStatus::Done->value))
                ->orWhere(fn(Builder $undated) => $undated->whereNull('deadline')->whereBetween('completed_at', [$rangeStart, $range->end]))
                ->orWhere(fn(Builder $dated) => $dated->whereNotNull('deadline')
                    ->where(fn(Builder $span) => $span->where('deadline', '>=', $rangeStart)->orWhere('completed_at', '>=', $rangeStart))))
            ->with('detail:id,task_id,checklist')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit + 1)
            ->get(['id', 'title', 'created_at', 'deadline', 'status', 'archived_at', 'completed_at']);

        $slipCounts = [];
        $slipFrom = [];

        if ($tasks->isNotEmpty()) {
            $slips = Reply::query()
                ->where('repliable_type', Task::class)
                ->whereIn('repliable_id', $tasks->pluck('id'))
                ->where('type', TaskActivityType::DeadlineChange)
                ->orderBy('created_at')
                ->get(['repliable_id', 'payload']);

            foreach ($slips as $reply) {
                $slipCounts[$reply->repliable_id] = ($slipCounts[$reply->repliable_id] ?? 0) + 1;
                $slipFrom[$reply->repliable_id] ??= $this->gregorianDayToJalali($reply->payload['from'] ?? null);
            }
        }

        $rows = [];

        foreach ($tasks as $task) {
            $isOpen = $task->status !== TaskStatus::Done->value && $task->archived_at === null;
            $hasDeadline = $task->deadline !== null;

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
                $tailTo = null;

                if ($isOpen && $task->deadline->copy()->startOfDay()->lt($todayStart)) {
                    $tailTo = min($dayIndexOf($todayStart), $daysCount - 1);
                } elseif (!$isOpen && $task->completed_at !== null
                    && $task->completed_at->copy()->startOfDay()->gt($task->deadline->copy()->startOfDay())) {
                    $tailTo = min($dayIndexOf($task->completed_at), $daysCount - 1);
                }

                $tailFrom = max($deadIdx + 1, 0);

                if ($tailTo !== null && $tailTo >= $tailFrom) {
                    $tailStartPct = round($tailFrom / $daysCount * 100, 2);
                    $tailWidthPct = round(($tailTo - $tailFrom + 1) / $daysCount * 100, 2);
                }
            }

            $rows[] = [
                'task_id' => $task->id,
                'title' => superClean($task->title),
                'status' => $task->status,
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

        $truncated = $tasks->count() > $limit;
        $todayIdx = $dayIndexOf($todayStart);

        return [
            'rows' => array_slice($rows, 0, $limit),
            'daysCount' => $daysCount,
            'dayNumbers' => array_map(fn(Carbon $day) => (int) Jalalian::fromCarbon($day)->format('j'), $range->days()),
            'fridayIndexes' => array_keys(array_filter($range->days(), fn(Carbon $day) => $day->dayOfWeek === Carbon::FRIDAY)),
            'today' => $today,
            'todayIndex' => $todayIdx >= 0 && $todayIdx < $daysCount ? $todayIdx : null,
            'projectDeadline' => null,
            'projectDeadlineIndex' => null,
            'hasAnyTask' => $tasks->isNotEmpty() || $anyTask->exists(),
            'truncated' => $truncated,
        ];
    }

    private function gregorianDayToJalali(?string $gregorian): ?string
    {
        if (!$gregorian) {
            return null;
        }

        try {
            return Jalalian::fromCarbon(Carbon::parse($gregorian))->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }
}
