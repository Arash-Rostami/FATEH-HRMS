<?php

namespace App\Livewire\Dashboard\TaskBoard\Presentation;

use App\Livewire\Dashboard\Dms\Presentation\DmsPresenter;
use Carbon\Carbon;
use Illuminate\Support\Js;

class TaskDetailPresenter extends TaskPresenter
{
    private const TONES = ['primary' => 'pri', 'secondary' => 'sec', 'tertiary' => 'ter', 'error' => 'over'];

    private const EDGES = ['overdue' => 'bg-[var(--md-sys-color-error)]', 'due' => 'bg-[var(--md-sys-color-warning)]'];

    private const STALE_DAYS = 14;

    private const DATE_FORMAT = 'j F Y';

    private const DESCRIPTION_LIMIT = 240;

    private const CHECKLIST_PREVIEW = 6;

    public function __construct(protected TaskBoardPresenter $board) {}

    public function row(array $task, bool $selectionMode, array $selectedTasks, array $departmentOptions, ?string $activeTab): array
    {
        $m = $this->board->cardMeta($task, true, $departmentOptions);
        $c = $this->board->cardChrome($task, $m, true, $activeTab, $task['status']);
        $taskId = $task['id'];
        $isArchived = (bool) ($task['is_archived'] ?? false);
        $canEdit = (bool) ($task['can_change_status'] ?? false) && ! $isArchived && empty($task['is_frozen']);
        $statusCfg = $m['colState'];
        $mainBtn = $c['mainBtn'];
        $kind = $c['kind'];
        $open = $task['status'] !== 'done' && ! $isArchived;
        $idle = $open && ! empty($task['updated_at']) ? (int) Carbon::parse($task['updated_at'])->diffInDays(now()) : 0;

        return [
            'm' => $m,
            'c' => $c,
            'taskId' => $taskId,
            'isArchived' => $isArchived,
            'ticketId' => $task['ticket_id'] ?? null,
            'canEdit' => $canEdit,
            'statusCfg' => $statusCfg,
            'statusChip' => $c['cb'].' '.$c['bd'].' '.$c['tone'][self::TONES[$statusCfg['color']] ?? 'neu'],
            'hov' => $c['hov'].' group-focus-within:opacity-100',
            'isDone' => $task['status'] === 'done',
            'mainBtn' => $mainBtn,
            'selected' => $selectionMode && in_array($taskId, $selectedTasks),
            'overdue' => $kind === 'overdue',
            'title' => superClean($task['title']),
            'dim' => match (true) {
                $isArchived => 'opacity-70 grayscale',
                $m['isPendingApproval'] => 'opacity-50',
                ! $canEdit => 'opacity-80',
                default => '',
            },
            'cursor' => $mainBtn ? 'cursor-pointer' : 'cursor-default',
            'isComplete' => ($task['progress_percent'] ?? null) === 100,
            'deadlineText' => in_array($kind, ['overdue', 'due'], true)
                ? ($m['urgency']['label'] ?? null)
                : ($task['deadline_formatted'] ?? null),
            'priorityChip' => $this->board->priorityChip($task['priority'] ?? null),
            'collabNames' => implode('، ', array_column($m['collaboratorUsers'], 'name')),
            'edge' => $open ? (self::EDGES[$kind] ?? '') : '',
            'stale' => $idle >= self::STALE_DAYS ? convertToPersian($idle).' روز بدون تغییر' : null,
            'micro' => $m['checklistTotal'] > 0 ? [
                'count' => convertToPersian($m['checklistDone']).'/'.convertToPersian($m['checklistTotal']),
                'pct' => $this->percent($m['checklistDone'], $m['checklistTotal']),
                'fill' => $statusCfg['bar']['fill'],
            ] : null,
        ];
    }

    public function detailData(array $task, array $r, DmsPresenter $dms): array
    {
        $m = $r['m'];
        $c = $r['c'];
        $hasDescription = ! empty($task['description']);
        $descText = $hasDescription ? superClean($task['description']) : '';
        $creatorName = $this->creatorName($task, $c);
        $isFrozen = ! empty($task['is_frozen']);
        $repliesCount = $task['replies_count'] ?? 0;

        return [
            'lh' => 'mb-1.5 flex items-center gap-1 text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)]/70',
            'hasDescription' => $hasDescription,
            'descText' => $descText,
            'descLong' => mb_strlen($descText) > self::DESCRIPTION_LIMIT,
            'creatorName' => $creatorName,
            'dates' => $this->dates($task),
            'hasPeople' => $c['assignee'] || $creatorName || $m['responsibleUser'] || ! empty($m['collaboratorUsers']),
            'hasLinks' => $m['projectLabel'] || $r['ticketId'] || $m['actionSourceChip'] || $m['departmentLabel'] || $m['unit'] || $m['section'],
            'hasTags' => ! empty($task['labels']) || $m['metaChips'] !== [],
            'hasFiles' => $repliesCount > 0 || $m['attachmentsCount'] > 0,
            'hasSpecial' => $m['stateChip'] || $m['isPendingApproval'] || $r['isArchived'] || $isFrozen,
            'isFrozen' => $isFrozen,
            'checklistItems' => array_map(
                fn (array $item) => ['done' => $item['done'] ?? false, 'text' => $item['text'] ?? ''],
                array_slice($m['checklist'], 0, self::CHECKLIST_PREVIEW),
            ),
            'checklistMore' => max($m['checklistTotal'] - self::CHECKLIST_PREVIEW, 0),
            'showDeadlineRow' => $m['hasDeadline'] || $c['urgencyChip'],
            'urgencyNote' => $c['urgencyChip'] ? null : ($m['urgency']['label'] ?? null),
            'labels' => $this->labels($task),
            'metaChips' => array_map(
                fn (array $chip) => $chip + ['hash' => crc32($chip['label'].$chip['value'])],
                $m['metaChips'],
            ),
            'actionSource' => $this->actionSource($m['actionSourceChip']),
            'attachments' => $this->attachments($m['attachments'], $c['url'], $dms),
            'repliesCount' => $repliesCount,
        ];
    }

    private function creatorName(array $task, array $chrome): ?string
    {
        $delegator = $task['delegator_name'] ?? null;

        return ($chrome['assignee'][0] ?? null) !== 'from' && $delegator !== ($task['assignee_name'] ?? null)
            ? $delegator
            : null;
    }

    private function dates(array $task): array
    {
        $created = $task['created_formatted'] ?? null;
        $updated = toJalali($task['updated_at'] ?? null, self::DATE_FORMAT);

        return array_filter([
            'ایجاد' => $created,
            'ویرایش' => $updated !== $created ? $updated : null,
            'تأیید' => toJalali($task['approved_at'] ?? null, self::DATE_FORMAT),
            'آرشیو' => toJalali($task['archived_at'] ?? null, self::DATE_FORMAT),
        ]);
    }

    private function labels(array $task): array
    {
        $labels = [];

        foreach ($task['labels'] ?? [] as $label) {
            $hash = self::labelHash($label);

            $labels[] = [
                'text' => $label,
                'hash' => $hash,
                'tone' => self::toneForHash($hash),
                'js' => Js::from($label),
            ];
        }

        return $labels;
    }

    private function actionSource(?array $chip): ?array
    {
        if (! $chip) {
            return null;
        }

        $url = $chip['url'] ?? null;
        $locked = $chip['locked'] ?? false;

        return [
            'tag' => $url ? 'a' : 'span',
            'url' => $url,
            'title' => implode(' — ', array_filter([
                $locked ? 'وظیفهٔ مرحلهٔ فعلی چرخه. حذف وظیفه یا انتقال آن به پروژهٔ دیگر امکان‌پذیر نیست.' : null,
                $chip['source'] !== '' ? 'منشأ اقدام: '.$chip['source'] : null,
                $chip['domain'] !== '' ? 'حوزهٔ منشأ: '.$chip['domain'] : null,
            ])),
            'icon' => $locked ? 'lock' : 'travel_explore',
            'label' => $chip['label'],
        ];
    }

    private function attachments(array $attachments, callable $url, DmsPresenter $dms): array
    {
        $rows = [];

        foreach ($attachments as $attachment) {
            $path = $attachment['path'] ?? '';

            $rows[] = [
                'hash' => crc32($path),
                'url' => $url($path),
                'isImage' => $this->isImage($attachment['mime'] ?? null),
                'caption' => $attachment['name'] ?? '',
                'name' => $attachment['name'] ?? basename($path),
                'icon' => $dms->extensionIcon(pathinfo($path, PATHINFO_EXTENSION)),
            ];
        }

        return $rows;
    }
}
