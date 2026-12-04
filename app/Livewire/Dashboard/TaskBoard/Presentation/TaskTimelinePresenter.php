<?php

namespace App\Livewire\Dashboard\TaskBoard\Presentation;

class TaskTimelinePresenter extends TaskPresenter
{
    public function view(array $gantt, int $ganttLimit): array
    {
        $canLoadMore = $ganttLimit < self::GANTT_CAP;

        return [
            'truncated' => (bool) $gantt['truncated'],
            'shown' => count($gantt['rows']),
            'canLoadMore' => $canLoadMore,
            'note' => $canLoadMore ? '' : '. برای محدود کردن نتیجه‌ها، فیلترها را دقیق‌تر کنید یا ماه دیگری را انتخاب کنید.',
        ];
    }
}
