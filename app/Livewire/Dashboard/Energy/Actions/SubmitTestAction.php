<?php

namespace App\Livewire\Dashboard\Energy\Actions;

use App\Models\EnergyTest as EnergyModel;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SubmitTestAction
{
    public function execute(array $answers, array $questions, int $monthIndex): void
    {
        abort_if(tenantOff('energy'), 404);

        if (count($answers) !== count($questions) || array_diff_key($questions, $answers)) {
            throw new InvalidArgumentException('پاسخ‌ها با پرسشنامه هم‌خوانی ندارند');
        }

        $scores = [];
        foreach ($questions as $category => $options) {
            $choices = $answers[$category];
            if (!is_array($choices) || count($choices) !== count($options) || array_diff_key($options, $choices)
                || array_filter($choices, fn ($choice) => !is_bool($choice))) {
                throw new InvalidArgumentException('پاسخ‌ها با گزینه‌های پرسشنامه هم‌خوانی ندارند');
            }

            $selected = count(array_filter($choices));
            if ($selected === 0) {
                throw new InvalidArgumentException('در هر بخش دست‌کم یک گزینه را انتخاب کنید');
            }

            $noneSelected = $choices[array_key_last($options)];
            if ($noneSelected && $selected > 1) {
                throw new InvalidArgumentException('گزینهٔ «هیچ‌کدام» را جدا از گزینه‌های دیگر انتخاب کنید');
            }

            $scores[$category] = $noneSelected ? 0 : $selected;
        }

        $scores['overall'] = array_sum($scores);

        DB::transaction(function () use ($answers, $scores, $monthIndex): void {
            if (!EnergyModel::canSubmit(auth()->id(), lock: true)) {
                throw new InvalidArgumentException('پاسخ‌نامه در ۲۵ روز گذشته ثبت شده است');
            }

            EnergyModel::create([
                'user_id' => auth()->id(),
                'answers' => $answers,
                'month_index' => $monthIndex,
                'mind_score' => $scores['mind'],
                'emotion_score' => $scores['emotion'],
                'physique_score' => $scores['physique'],
                'soul_score' => $scores['soul'],
                'overall_score' => $scores['overall'],
                'completed_at' => now(),
            ]);
        });
    }
}
