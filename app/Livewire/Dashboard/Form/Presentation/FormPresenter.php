<?php

namespace App\Livewire\Dashboard\Form\Presentation;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Services\Form\SeriesLookup;
use Illuminate\Support\Arr;
use Illuminate\View\ComponentAttributeBag;

class FormPresenter
{
    public const DEPARTED = 'کاربر غیرفعال';

    public static function statusColor(FormSubmissionStatus $status): string
    {
        return match ($status) {
            FormSubmissionStatus::Draft => 'secondary',
            FormSubmissionStatus::Submitted => 'tertiary',
            FormSubmissionStatus::Returned, FormSubmissionStatus::Cancelled => 'error',
            FormSubmissionStatus::Approved => 'primary',
        };
    }

    public static function history(array $history, User $viewer): array
    {
        $names = collect([$viewer->id => $viewer->name]);
        $others = array_diff(array_unique(array_column($history, 'by')), [$viewer->id]);

        if ($others) {
            $names = $names->union(User::getCachedActiveOptions());
            $missing = array_filter($others, fn(int $id) => !$names->has($id));

            if ($missing) $names = $names->union(User::query()->whereKey($missing)->pluck('name', 'id'));
        }

        return array_reverse(array_map(fn(array $entry) => [
            'action' => $entry['action'],
            'label' => __("resources/form/strings.history.actions.{$entry['action']}"),
            'name' => $names->get($entry['by']) ?? self::DEPARTED,
            'date' => toJalali($entry['at'], 'j F Y، H:i'),
            'note' => $entry['note'] ?? null,
        ], $history));
    }

    public static function notice(FormSubmissionStatus $status, array $entries): ?array
    {
        if (!in_array($status, [FormSubmissionStatus::Returned, FormSubmissionStatus::Cancelled], true)) return null;

        return Arr::first($entries, fn(array $entry) => $entry['action'] === $status->value);
    }

    public static function decisionMessage(FormSubmissionStatus $status): array
    {
        return [
            __("resources/form/strings.decisions.{$status->value}"),
            in_array($status, [FormSubmissionStatus::Submitted, FormSubmissionStatus::Approved], true) ? 'success' : 'warning',
        ];
    }

    public static function model(string $path, bool $live): ComponentAttributeBag
    {
        return new ComponentAttributeBag([$live ? 'wire:model.live' : 'wire:model' => $path]);
    }

    public static function candidates(array $options): array
    {
        return array_map(fn(int|string $key, string $label) => ['id' => $key, 'name' => $label], array_keys($options), $options);
    }

    public static function people(array $people, mixed $current): array
    {
        if (filled($current) && !in_array($current, array_column($people, 'value'))) {
            $people[] = ['value' => (int) $current, 'label' => self::DEPARTED];
        }

        return $people;
    }

    public static function scale(): array
    {
        return array_map(convertToPersian(...), range(0, 10));
    }

    public static function lastYear(): int
    {
        return jdate()->getYear() + 5;
    }

    public static function references(array $fields, array $extra = []): array
    {
        return collect($fields)
            ->flatMap(fn(array $field) => [$field, ...($field['fields'] ?? [])])
            ->flatMap(fn(array $field) => array_filter([$field['show_if']['field'] ?? null, ...($field['calc']['args'] ?? [])]))
            ->merge(array_filter($extra))
            ->flip()
            ->all();
    }

    public static function hints(array $fields, array $carried, ?array $entered = null): array
    {
        $byKey = array_column($fields, null, 'key');
        $hints = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if (($field['calc']['op'] ?? null) === 'running_total') $hints[$key] = __('resources/form/strings.hints.totals_note');
            if (!isset($carried[$key])) continue;

            $source = $byKey[$field['carry_from']] ?? $field;

            if (in_array($source['type'], ['choice', 'multi_choice'], true) && array_diff((array) $carried[$key], array_column($source['options'] ?? [], 'key'))) continue;

            $was = self::text($source, $carried[$key]);

            if ($entered === null || !isset($entered[$key]) || self::text($field, $entered[$key]) !== $was) {
                $hints[$key] = __('resources/form/strings.hints.previous', ['value' => $was]);
            }
        }

        return $hints;
    }

    public static function report(FormSubmission $submission): array
    {
        $definition = $submission->revision->definition;
        $answers = $submission->answers ?? [];
        $engine = app(AnswerEngine::class);
        $found = app(SeriesLookup::class)->forReport($submission, $definition, $submission->revision->settings ?? []);

        return self::answers(
            $definition['fields'],
            $found['totals'] ? $engine->compute($definition, $answers, $found['totals']) : $answers,
            $engine->visibility($definition, $answers),
            self::files($answers, $submission->id),
            hints: self::hints($definition['fields'], $found['carried'], $answers),
        );
    }

    public static function calculated(array $fields, array $values, string $prefix = ''): array
    {
        $found = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if ($field['type'] === 'calculated') {
                $found[$prefix . $key] = convertToPersian($values[$key] ?? null) ?? '';
            } elseif ($field['type'] === 'rows') {
                foreach ($values[$key] ?? [] as $row) {
                    $found += self::calculated($field['fields'], $row, "{$prefix}{$key}.{$row['_id']}.");
                }
            }
        }

        return $found;
    }

    public static function files(array $answers, int $submissionId): array
    {
        $files = [];

        foreach (FillRules::files($answers) as $id => [$slot, $file]) {
            $files[$slot][] = [
                'id' => $id,
                'name' => $file['name'],
                'image' => str_starts_with($file['mime'] ?? '', 'image/'),
                'size' => convertToPersian((string) max(1, (int) round($file['size'] / 1024))) . ' کیلوبایت',
                'url' => route('form.file', [$submissionId, $id]),
            ];
        }

        return $files;
    }

    public static function answers(array $fields, array $values, array $visible, array $files, string $prefix = '', array $hints = []): array
    {
        $items = [];

        foreach ($fields as $field) {
            $spot = $prefix . $field['key'];

            if ($field['type'] === 'note' || $field['type'] === 'prefilled' || !($visible[$spot] ?? false)) continue;

            $value = $values[$field['key']] ?? null;

            $items[] = [
                'spot' => $spot,
                'label' => $field['label'],
                'type' => $field['type'],
                'wide' => ($field['width'] ?? 'full') !== 'half' || $field['type'] === 'rows' || $field['type'] === 'heading',
                'text' => $value === null || in_array($field['type'], ['rows', 'file'], true) ? null : self::text($field, $value),
                'files' => $files[$spot] ?? [],
                'hint' => $hints[$spot] ?? null,
                'rows' => $field['type'] === 'rows'
                    ? array_map(fn(array $row) => self::answers($field['fields'], $row, $visible, $files, "{$spot}.{$row['_id']}."), $value ?? [])
                    : [],
            ];
        }

        return $items;
    }

    private static function text(array $field, mixed $value): string
    {
        $labels = array_column($field['options'] ?? [], 'label', 'key');

        return match ($field['type']) {
            'choice', 'multi_choice' => implode('، ', array_map(fn($key) => $labels[$key] ?? $key, (array) $value)),
            'boolean' => __('resources/form/strings.' . ($value ? 'yes' : 'no')),
            'person' => (string) $value['name'],
            'date' => toJalali($value, 'j F Y'),
            'integer', 'decimal', 'slider', 'scale', 'duration', 'calculated', 'time' => (string) convertToPersian($value),
            default => (string) $value,
        };
    }
}
