<?php

namespace App\Livewire\Dashboard\Form\Forms;

use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Services\Form\AnswerEngine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Form;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

class ResponseForm extends Form
{
    private const INPUTLESS = ['heading', 'note', 'calculated', 'prefilled', 'file'];

    public array $answers = [];

    public array $uploads = [];

    public function seed(array $fields, array $values): void
    {
        $this->answers = $this->state($fields, $values);
    }

    public function keep(array $fields, array $stored, array $cleared, array $edited): array
    {
        $saved = $this->state($fields, $stored);
        $empty = $this->state($fields, []);
        $taken = [];

        foreach ($fields as $field) {
            $key = $field['key'];
            if (!isset($saved[$key])) continue;

            $blank = $saved[$key] == $empty[$key];

            if ($field['type'] === 'rows') {
                if (!$blank) $this->answers[$key] = $saved[$key] + $this->rows($key);

                continue;
            }

            if (in_array($key, $edited, true) || ($blank && !in_array($key, $cleared, true))) continue;

            $this->answers[$key] = $saved[$key];
            $taken[] = $key;
        }

        return $taken;
    }

    public function overflowing(array $fields, array $stored): ?array
    {
        $saved = $this->state($fields, $stored);

        return collect($fields)->first(fn(array $field) => $field['type'] === 'rows'
            && count(($saved[$field['key']] ?? []) + $this->rows($field['key'])) > AnswerEngine::MAX_ROWS);
    }

    public function carry(array $fields, array $values, array $carried, array $edited): array
    {
        foreach ($fields as $field) {
            $key = $field['key'];
            if ($field['type'] === 'rows' || in_array($field['type'], self::INPUTLESS, true) || in_array($key, $edited, true)) continue;

            $empty = $this->state([$field], [])[$key];
            $ours = in_array($key, $carried, true);
            if (!$ours && ($this->answers[$key] ?? $empty) != $empty) continue;

            $next = $this->suggestion($field, $values);
            if ($next === $empty && !$ours) continue;

            $this->answers[$key] = $next;
            $carried = $next === $empty ? array_diff($carried, [$key]) : [...$carried, $key];
        }

        return array_values(array_unique($carried));
    }

    public function withdraw(array $fields, array $values, array $carried, array $edited, array $visible): array
    {
        foreach ($fields as $field) {
            $key = $field['key'];
            if (($visible[$key] ?? false) || in_array($key, $edited, true)) continue;

            $suggested = empty($field['carry_from']) || !isset($values[$key]) ? null : $this->suggestion($field, $values);
            if (!in_array($key, $carried, true) && ($suggested === null || ($this->answers[$key] ?? null) !== $suggested)) continue;

            $this->answers[$key] = $this->state([$field], [])[$key];
            $carried = array_diff($carried, [$key]);
        }

        return array_values($carried);
    }

    public function addRow(array $fields, string $key): void
    {
        $rows = collect($fields)->first(fn(array $field) => $field['key'] === $key && $field['type'] === 'rows');

        if ($rows && count($this->rows($key)) < AnswerEngine::MAX_ROWS) {
            $this->answers[$key] = $this->rows($key) + [Str::random(13) => $this->state($rows['fields'], [])];
        }
    }

    public function removeRow(string $key, string $rowId): void
    {
        if (is_array($this->answers[$key] ?? null)) unset($this->answers[$key][$rowId]);
    }

    public function rows(string $key): array
    {
        $rows = $this->answers[$key] ?? [];

        if (!is_array($rows)) return [];

        $sound = array_filter($rows, fn($row, $id) => is_array($row) && preg_match(AnswerEngine::ID_PATTERN, (string) $id), ARRAY_FILTER_USE_BOTH);

        return array_slice($sound, 0, AnswerEngine::MAX_ROWS, true);
    }

    public function malformed(array $fields): array
    {
        $errors = [];

        foreach ($fields as $field) {
            if ($field['type'] !== 'rows') continue;

            $key = $field['key'];
            $rows = $this->answers[$key] ?? [];

            if ($rows !== $this->rows($key)) {
                $problem = is_array($rows) && count($rows) > AnswerEngine::MAX_ROWS ? 'rows_limit' : 'answer_format';
                $errors[$key] = __("resources/form/strings.errors.{$problem}", ['field' => $field['label']]);
            }
        }

        return $errors;
    }

    public function payload(array $fields, array $stored = []): array
    {
        $payload = $this->read($fields, $this->answers);

        foreach (FillRules::files($stored) as $id => [$slot]) {
            $parts = explode('.', $slot);

            if (count($parts) === 1) {
                $payload[$slot][] = $id;

                continue;
            }

            [$key, $rowId, $child] = $parts;
            $at = array_search($rowId, array_column($payload[$key] ?? [], '_id'), true);

            if ($at !== false) $payload[$key][$at][$child][] = $id;
        }

        return $payload;
    }

    public function unreadable(array $fields, array $payload, array $clean, string $prefix = ''): array
    {
        $errors = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if ($field['type'] === 'rows') {
                foreach ($payload[$key] ?? [] as $at => $row) {
                    $errors += $this->unreadable($field['fields'], $row, $clean[$key][$at] ?? [], "{$prefix}{$key}.{$row['_id']}.");
                }
            } elseif ($field['type'] !== 'file' && filled($payload[$key] ?? null) && !isset($clean[$key])) {
                $errors[$prefix . $key] = __('resources/form/strings.errors.answer_format', ['field' => $field['label']]);
            }
        }

        return $errors;
    }

    private function suggestion(array $field, array $values): mixed
    {
        $key = $field['key'];
        $departed = $field['type'] === 'person' && ($values[$key]['name'] ?? null) === '';

        return $this->state([$field], empty($field['carry_from']) || $departed ? [] : $values)[$key];
    }

    private function state(array $fields, array $values): array
    {
        $state = [];

        foreach ($fields as $field) {
            if (in_array($field['type'], self::INPUTLESS, true)) continue;

            $value = $values[$field['key']] ?? null;

            $state[$field['key']] = match ($field['type']) {
                'rows' => collect($value ?? [])->mapWithKeys(fn(array $row) => [$row['_id'] => $this->state($field['fields'], $row)])->all(),
                'date' => $this->parts($value),
                'choice' => in_array($value, array_column($field['options'] ?? [], 'key'), true) ? $value : '',
                'multi_choice' => array_values(array_intersect((array) ($value ?? []), array_column($field['options'] ?? [], 'key'))),
                'boolean' => $value === null || $value === '' ? '' : ($value ? '1' : '0'),
                'person' => is_array($value) ? $value['id'] : ($value ?? ''),
                default => (string) ($value ?? ''),
            };
        }

        return $state;
    }

    private function read(array $fields, array $state): array
    {
        $values = [];

        foreach ($fields as $field) {
            if (in_array($field['type'], self::INPUTLESS, true)) continue;

            $value = $state[$field['key']] ?? null;

            if ($field['type'] === 'rows') {
                $value = collect($this->rows($field['key']))
                    ->map(fn(array $row, $id) => ['_id' => (string) $id] + $this->read($field['fields'], $row))
                    ->values()
                    ->all();
            } elseif ($field['type'] === 'date') {
                $value = $this->gregorian((array) $value);
            }

            if ($value !== null && $value !== '' && $value !== []) $values[$field['key']] = $value;
        }

        return $values;
    }

    private function parts(mixed $date): array
    {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}\z/', $date)) return ['Year' => '', 'Month' => '', 'Day' => ''];

        $jalali = Jalalian::fromCarbon(Carbon::parse($date));

        return ['Year' => (string) $jalali->getYear(), 'Month' => (string) $jalali->getMonth(), 'Day' => (string) $jalali->getDay()];
    }

    private function gregorian(array $parts): ?string
    {
        $year = (int) ($parts['Year'] ?? 0);
        $month = (int) ($parts['Month'] ?? 0);
        $day = (int) ($parts['Day'] ?? 0);

        if (!$year && !$month && !$day) return null;

        return CalendarUtils::checkDate($year, $month, $day, true)
            ? (new Jalalian($year, $month, $day))->toCarbon()->toDateString()
            : "{$year}/{$month}/{$day}";
    }
}
