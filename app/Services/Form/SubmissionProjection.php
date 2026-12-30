<?php

namespace App\Services\Form;

use App\Enums\FormSubmissionStatus;
use App\Models\Department;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use Brick\Math\BigDecimal;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SubmissionProjection
{
    private const CHUNK = 500;

    private const SEPARATOR = '، ';

    private const JSON = JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    private const SKIPPED = ['heading', 'note', 'prefilled', 'rows'];

    private const REPORT_TYPES = [
        '_id' => 'integer', '_revision' => 'integer', '_reporter_id' => 'integer', '_reporter' => 'text',
        '_department_id' => 'text', '_department' => 'text', '_report_date' => 'date', '_report_date_jalali' => 'text',
        '_submitted_at' => 'datetime', '_approved_at' => 'datetime',
    ];

    private const ROW_TYPES = ['_id' => 'integer', '_row_id' => 'text'];

    public function __construct(private readonly AnswerEngine $engine, private readonly SeriesLookup $lookup)
    {
    }

    public function root(int $formId): ?Form
    {
        return Form::query()->published()->find($formId, ['id', 'live_id']);
    }

    public function tables(Form $root): array
    {
        return $this->fields($this->revisions($root))->where('type', 'rows')->pluck('label', 'key')->all();
    }

    public function dataset(Form $root, ?string $table = null): ?array
    {
        ini_set('serialize_precision', '-1');

        $revisions = $this->revisions($root);
        $fields = $this->fields($revisions);

        if ($table !== null) {
            $parents = $fields->where('type', 'rows')->where('key', $table);
            if ($parents->isEmpty()) return null;

            $fields = $parents->flatMap(fn(array $field) => $field['fields']);
        }

        $fields = $fields->reject(fn(array $field) => in_array($field['type'], self::SKIPPED, true))->keyBy('key')->all();
        $types = $table === null ? self::REPORT_TYPES : self::ROW_TYPES;

        foreach ($fields as $field) $types += $this->types($field);

        return ['columns' => array_keys($types), 'types' => $types, 'rows' => $this->rows($root, $revisions, $fields, $table)];
    }

    public function csv(array $dataset): void
    {
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $dataset['columns'], escape: '');

        DB::transaction(function () use ($dataset, $output): void {
            $types = array_values($dataset['types']);

            foreach ($dataset['rows'] as $row) {
                fputcsv($output, array_map(fn($value, string $type) => match (true) {
                    is_bool($value) => $value ? 'true' : 'false',
                    is_float($value) => (string) BigDecimal::of(json_encode($value))->strippedOfTrailingZeros(),
                    is_string($value) && !in_array($type, ['integer', 'number'], true) => spreadsheetText($value),
                    default => $value,
                }, array_values($row), $types), escape: '');
            }
        });

        fclose($output);
    }

    public function json(array $dataset): void
    {
        echo '{"columns":', json_encode($dataset['columns'], self::JSON), ',"types":', json_encode($dataset['types'], self::JSON), ',"rows":[';

        DB::transaction(function () use ($dataset): void {
            $separator = '';

            foreach ($dataset['rows'] as $row) {
                echo $separator, json_encode($row, self::JSON);
                $separator = ',';
            }
        });

        echo ']}';
    }

    private function revisions(Form $root): Collection
    {
        return Form::query()
            ->where('root_id', $root->id)
            ->get(['id', 'version', 'definition', 'settings'])
            ->sortBy('version')
            ->keyBy('id');
    }

    private function fields(Collection $revisions): Collection
    {
        return $revisions->toBase()->flatMap(fn(Form $revision) => $revision->definition['fields'] ?? []);
    }

    private function labels(Collection $revisions): array
    {
        $labels = [];

        foreach ($revisions as $id => $revision) {
            foreach ($revision->definition['fields'] ?? [] as $field) {
                foreach ([$field, ...$field['fields'] ?? []] as $item) {
                    foreach ($item['options'] ?? [] as $option) $labels[$id][$item['key']][$option['key']] = $option['label'];
                }
            }
        }

        return $labels;
    }

    private function rows(Form $root, Collection $revisions, array $fields, ?string $table): Generator
    {
        $running = $revisions->toBase()->map(fn(Form $revision) => $this->lookup->sources($revision->definition)[0]);
        $sources = $table === null ? array_unique($running->flatMap(fn(array $totals) => array_values($totals))->all()) : [];
        $labels = $this->labels($revisions);
        $names = User::getCachedAllOptions();
        $departments = Department::getCachedOptions();
        $overall = $series = [];

        foreach ($this->reports($root, $revisions->keys()->all()) as $report) {
            $revision = $revisions[$report->revision_id];
            $key = $report->series_key;
            $sums = match (true) {
                $key !== null => $series[$key] ?? [],
                empty($revision->settings['series_by']) => $overall,
                default => null,
            };
            $previous = $sums === null ? [] : array_map(fn(string $source) => $sums[$source] ?? '0', $running[$revision->id]);
            $values = $this->engine->compute($revision->definition, $report->answers ?? [], $previous);

            foreach ($sources as $source) {
                $value = (string) ($report->answers[$source] ?? 0);
                $overall[$source] = (string) BigDecimal::of($overall[$source] ?? '0')->plus($value);

                if ($key !== null) $series[$key][$source] = (string) BigDecimal::of($series[$key][$source] ?? '0')->plus($value);
            }

            if ($table !== null) {
                foreach ($values[$table] ?? [] as $row) {
                    yield $this->line(['_id' => $report->id, '_row_id' => $row['_id']], $fields, $row, $labels[$revision->id] ?? []);
                }

                continue;
            }

            $date = $report->report_date?->toDateString();

            yield $this->line(array_combine(array_keys(self::REPORT_TYPES), [
                $report->id,
                $revision->version,
                $report->user_id,
                $names[$report->user_id] ?? null,
                $report->department_id,
                $departments[$report->department_id] ?? $report->department_id,
                $date,
                $date === null ? null : toJalali($date, 'Y/m/d'),
                $report->submitted_at?->toIso8601String(),
                $report->decided_at?->toIso8601String(),
            ]), $fields, $values, $labels[$revision->id] ?? []);
        }
    }

    private function reports(Form $root, array $revisionIds): Generator
    {
        $order = ['report_date', 'submitted_at', 'id'];
        $last = null;

        do {
            $keys = FormSubmission::query()
                ->where('form_id', $root->id)
                ->where('status', FormSubmissionStatus::Approved)
                ->whereIn('revision_id', $revisionIds)
                ->when($last, fn(Builder $query) => $query
                    ->where('report_date', '>=', $last->report_date)
                    ->whereRowValues($order, '>', [$last->report_date, $last->submitted_at, $last->id]))
                ->orderBy('report_date')
                ->orderBy('submitted_at')
                ->orderBy('id')
                ->limit(self::CHUNK)
                ->toBase()
                ->get($order);

            $found = FormSubmission::query()
                ->findMany($keys->pluck('id'), ['id', 'revision_id', 'user_id', 'department_id', 'series_key', 'report_date', 'answers', 'submitted_at', 'decided_at'])
                ->keyBy('id');

            foreach ($keys as $key) yield $found[$key->id];

            $last = $keys->last();
        } while ($keys->count() === self::CHUNK);
    }

    private function line(array $line, array $fields, array $values, array $labels): array
    {
        foreach ($fields as $key => $field) $line += $this->cells($field, $values[$key] ?? null, $labels[$key] ?? []);

        return $line;
    }

    private function types(array $field): array
    {
        $key = $field['key'];

        return match ($field['type']) {
            'person' => [$key => 'text', "{$key}.id" => 'integer'],
            'date' => [$key => 'date', "{$key}.jalali" => 'text'],
            'choice', 'multi_choice' => [$key => 'text', "{$key}.code" => 'text'],
            'integer', 'slider', 'scale', 'duration' => [$key => 'integer'],
            'decimal', 'calculated' => [$key => 'number'],
            'boolean' => [$key => 'boolean'],
            default => [$key => 'text'],
        };
    }

    private function number(mixed $value): int|float|string
    {
        $number = $value + 0;

        return is_int($number) || BigDecimal::of(json_encode($number))->isEqualTo((string) $value) ? $number : (string) $value;
    }

    private function cells(array $field, mixed $value, array $labels): array
    {
        $key = $field['key'];
        $label = fn(string $option): string => $labels[$option] ?? $option;

        return match (true) {
            $field['type'] === 'person' => [$key => $value['name'] ?? null, "{$key}.id" => $value['id'] ?? null],
            $field['type'] === 'date' => [$key => $value, "{$key}.jalali" => $value === null ? null : toJalali($value, 'Y/m/d')],
            $field['type'] === 'choice' => [$key => $value === null ? null : $label($value), "{$key}.code" => $value],
            $field['type'] === 'multi_choice' => [
                $key => $value === null ? null : implode(self::SEPARATOR, array_map($label, $value)),
                "{$key}.code" => $value === null ? null : implode(self::SEPARATOR, $value),
            ],
            $value === null => [$key => null],
            in_array($field['type'], FieldCatalog::NUMERIC, true) => [$key => $this->number($value)],
            $field['type'] === 'file' => [$key => implode(self::SEPARATOR, array_column($value, 'name'))],
            default => [$key => $value],
        };
    }
}
