<?php

namespace App\Services\Form;

use App\Enums\FormSubmissionStatus;
use App\Models\Department;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use Brick\Math\BigDecimal;
use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SubmissionProjection
{
    private const CHUNK = 500;

    private const SEPARATOR = '، ';

    private const JSON = JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    private const SKIPPED = ['heading', 'note', 'prefilled', 'rows'];

    private const REPORT_COLUMNS = [
        '_id', '_revision', '_reporter_id', '_reporter', '_department_id', '_department',
        '_report_date', '_report_date_jalali', '_submitted_at', '_approved_at',
    ];

    private const ROW_COLUMNS = ['_id', '_row_id'];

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
        $revisions = $this->revisions($root);
        $fields = $this->fields($revisions);

        if ($table !== null) {
            $parents = $fields->where('type', 'rows')->where('key', $table);
            if ($parents->isEmpty()) return null;

            $fields = $parents->flatMap(fn(array $field) => $field['fields']);
        }

        $labels = [];

        foreach ($fields as $field) {
            foreach ($field['options'] ?? [] as $option) $labels[$field['key']][$option['key']] = $option['label'];
        }

        $fields = $fields->reject(fn(array $field) => in_array($field['type'], self::SKIPPED, true))->keyBy('key')->all();
        $columns = $table === null ? self::REPORT_COLUMNS : self::ROW_COLUMNS;

        foreach ($fields as $field) array_push($columns, ...array_keys($this->cells($field, null, [])));

        return ['columns' => $columns, 'rows' => $this->rows($root, $revisions, $fields, $labels, $table)];
    }

    public function csv(array $dataset): void
    {
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $dataset['columns'], escape: '');

        DB::transaction(function () use ($dataset, $output): void {
            foreach ($dataset['rows'] as $row) {
                fputcsv($output, array_map(fn($value) => match (true) {
                    is_bool($value) => $value ? 'true' : 'false',
                    is_string($value) => spreadsheetText($value),
                    default => $value,
                }, array_values($row)), escape: '');
            }
        });

        fclose($output);
    }

    public function json(array $dataset): void
    {
        echo '{"columns":', json_encode($dataset['columns'], self::JSON), ',"rows":[';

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
            ->orderBy('version')
            ->get(['id', 'version', 'definition', 'settings'])
            ->keyBy('id');
    }

    private function fields(Collection $revisions): Collection
    {
        return $revisions->toBase()->flatMap(fn(Form $revision) => $revision->definition['fields'] ?? []);
    }

    private function rows(Form $root, Collection $revisions, array $fields, array $labels, ?string $table): Generator
    {
        $running = $revisions->toBase()->map(fn(Form $revision) => $this->lookup->sources($revision->definition)[0]);
        $sources = array_unique($running->flatMap(fn(array $totals) => array_values($totals))->all());
        $names = User::getCachedAllOptions();
        $departments = Department::getCachedOptions();
        $overall = $series = [];

        foreach ($this->reports($root) as $report) {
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
                $value = (string) ($values[$source] ?? 0);
                $overall[$source] = (string) BigDecimal::of($overall[$source] ?? '0')->plus($value);

                if ($key !== null) $series[$key][$source] = (string) BigDecimal::of($series[$key][$source] ?? '0')->plus($value);
            }

            if ($table !== null) {
                foreach ($values[$table] ?? [] as $row) {
                    yield $this->line(['_id' => $report->id, '_row_id' => $row['_id']], $fields, $row, $labels);
                }

                continue;
            }

            $date = $report->report_date?->toDateString();

            yield $this->line(array_combine(self::REPORT_COLUMNS, [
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
            ]), $fields, $values, $labels);
        }
    }

    private function reports(Form $root): Generator
    {
        $ids = FormSubmission::query()
            ->where('form_id', $root->id)
            ->where('status', FormSubmissionStatus::Approved)
            ->orderBy('report_date')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids->chunk(self::CHUNK) as $chunk) {
            $found = FormSubmission::query()
                ->findMany($chunk, ['id', 'revision_id', 'user_id', 'department_id', 'series_key', 'report_date', 'answers', 'submitted_at', 'decided_at'])
                ->keyBy('id');

            foreach ($chunk as $id) yield $found[$id];
        }
    }

    private function line(array $line, array $fields, array $values, array $labels): array
    {
        foreach ($fields as $key => $field) $line += $this->cells($field, $values[$key] ?? null, $labels[$key] ?? []);

        return $line;
    }

    private function cells(array $field, mixed $value, array $labels): array
    {
        $key = $field['key'];
        $label = fn(string $option): string => $labels[$option] ?? $option;

        return match (true) {
            $field['type'] === 'person' => [$key => $value['name'] ?? null, "{$key}.id" => $value['id'] ?? null],
            $field['type'] === 'date' => [$key => $value, "{$key}.jalali" => $value === null ? null : toJalali($value, 'Y/m/d')],
            $value === null => [$key => null],
            in_array($field['type'], FieldCatalog::NUMERIC, true) => [$key => $value + 0],
            $field['type'] === 'choice' => [$key => $label($value)],
            $field['type'] === 'multi_choice' => [$key => implode(self::SEPARATOR, array_map($label, $value))],
            $field['type'] === 'file' => [$key => implode(self::SEPARATOR, array_column($value, 'name'))],
            default => [$key => $value],
        };
    }
}
