<?php

namespace App\Services\Form;

use App\Enums\FormSubmissionStatus;
use App\Models\FormSubmission;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class SeriesLookup
{
    private const COUNTED = [FormSubmissionStatus::Submitted, FormSubmissionStatus::Approved];

    private const NOTHING = ['totals' => [], 'carried' => []];

    public function hash(array $keys, array $answers, int $userId, string $date): string
    {
        $values = [];

        foreach ($keys as $key) {
            $value = match ($key) {
                '@person' => $userId,
                '@date' => $date,
                default => $answers[$key] ?? null,
            };

            if (is_array($value)) {
                $value = $value['id'] ?? $value;
                if (is_array($value)) sort($value);
            }

            $values[$key] = is_string($value) ? mb_strtolower($value) : $value;
        }

        ksort($values);

        return hash('sha256', json_encode($values));
    }

    public function sources(array $definition): array
    {
        $totals = $carried = [];

        foreach ($definition['fields'] ?? [] as $field) {
            if (($field['calc']['op'] ?? null) === 'running_total') $totals[$field['key']] = $field['calc']['args'][0];
            if (!empty($field['carry_from'])) $carried[$field['key']] = $field['carry_from'];
        }

        return [$totals, $carried];
    }

    public function previous(array $definition, int $formId, ?string $seriesKey, string $date, ?CarbonInterface $sentAt = null, ?int $id = null): array
    {
        [$totals, $carried] = $this->sources($definition);
        $found = self::NOTHING;
        $before = fn() => FormSubmission::query()
            ->where('form_id', $formId)
            ->when($seriesKey, fn(Builder $query) => $query->where('series_key', $seriesKey))
            ->whereIn('status', self::COUNTED)
            ->when($id, fn(Builder $query) => $query->whereKeyNot($id))
            ->where(fn(Builder $query) => $query
                ->where('report_date', '<', $date)
                ->orWhere(fn(Builder $query) => $query
                    ->where('report_date', $date)
                    ->when($sentAt, fn(Builder $query) => $query->where(fn(Builder $query) => $query
                        ->where('submitted_at', '<', $sentAt)
                        ->orWhere(fn(Builder $query) => $query->where('submitted_at', $sentAt)->where('id', '<', $id))))));

        if ($totals) {
            $columns = array_map(fn(int $i) => "SUM(CAST(JSON_UNQUOTE(JSON_EXTRACT(answers, ?)) AS DECIMAL(30,6))) AS t{$i}", range(0, count($totals) - 1));
            $sums = $before()->toBase()
                ->selectRaw(implode(', ', $columns), array_map(fn(string $source) => "$.\"{$source}\"", array_values($totals)))
                ->first();
            $found['totals'] = array_combine(array_keys($totals), array_map(fn($sum) => (string) ($sum ?? '0'), array_values((array) $sums)));
        }

        if ($carried) {
            $latest = $before()->orderByDesc('report_date')->orderByDesc('submitted_at')->orderByDesc('id')->value('id');
            $answers = $latest ? FormSubmission::query()->find($latest, ['id', 'answers'])?->answers ?? [] : [];

            foreach ($carried as $key => $source) {
                if (isset($answers[$source])) $found['carried'][$key] = $answers[$source];
            }
        }

        return $found;
    }

    public function forReport(FormSubmission $report, array $definition, array $settings): array
    {
        if (!empty($settings['series_by']) && !$report->series_key) return self::NOTHING;

        return $this->previous(
            $definition,
            (int) $report->form_id,
            $report->series_key,
            ($report->report_date ?? today())->toDateString(),
            $report->submitted_at,
            $report->getKey(),
        );
    }
}
