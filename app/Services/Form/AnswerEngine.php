<?php

namespace App\Services\Form;

use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DateTime;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AnswerEngine
{
    public const ID_PATTERN = '/^[A-Za-z0-9]{1,26}\z/';

    public const MAX_ROWS = 200;

    private const INPUTLESS = ['heading', 'note', 'calculated', 'prefilled'];

    private const LIMIT = '1000000000000000000000000';

    private const DIGITS = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    public function assertRowLimit(array $definition, array $input): void
    {
        foreach ($definition['fields'] ?? [] as $field) {
            $rows = $input[$field['key']] ?? null;

            if ($field['type'] === 'rows' && is_array($rows) && count($rows) > self::MAX_ROWS) {
                throw ValidationException::withMessages([$field['key'] => __('resources/form/strings.errors.rows_limit', ['field' => $field['label']])]);
            }
        }
    }

    public function normalize(array $definition, array $input): array
    {
        $people = null;

        return $this->clean($definition['fields'] ?? [], $input, $people);
    }

    public function evaluate(array $definition, array $answers, array $previous = []): array
    {
        return $this->walk($definition['fields'] ?? [], $answers, $this->index($definition), previous: $previous);
    }

    public function visibility(array $definition, array $answers): array
    {
        return $this->evaluate($definition, $answers)[0];
    }

    public function compute(array $definition, array $answers, array $previous = []): array
    {
        return $this->evaluate($definition, $answers, $previous)[1];
    }

    public function errors(array $definition, array $answers): array
    {
        return $this->check($definition['fields'] ?? [], $answers, $this->visibility($definition, $answers));
    }

    private function clean(array $fields, array $input, ?Collection &$people): array
    {
        $answers = [];

        foreach ($fields as $field) {
            $raw = $input[$field['key']] ?? null;
            $value = $raw === null ? null : $this->value($field, $raw, $people);

            if ($value !== null && $value !== '' && $value !== []) $answers[$field['key']] = $value;
        }

        return $answers;
    }

    private function value(array $field, mixed $raw, ?Collection &$people): mixed
    {
        return match ($field['type']) {
            'short_text', 'long_text', 'email', 'url', 'choice' => $this->text($raw),
            'phone' => strtr($this->text($raw) ?? '', self::DIGITS),
            'integer', 'slider', 'scale', 'duration' => $this->integer($raw),
            'decimal' => $this->decimal($raw),
            'date' => $this->moment($raw, 'Y-m-d'),
            'time' => $this->moment($raw, 'H:i'),
            'multi_choice' => is_array($raw) ? array_values(array_unique(array_filter(array_map($this->text(...), $raw)))) : null,
            'boolean' => match (true) {
                in_array($raw, [true, 1, '1'], true) => true,
                in_array($raw, [false, 0, '0'], true) => false,
                default => null,
            },
            'person' => $this->person($raw, $people),
            'file' => $this->fileIds($raw),
            'rows' => $this->rows($field['fields'] ?? [], $raw, $people),
            default => null,
        };
    }

    private function text(mixed $raw): ?string
    {
        return is_string($raw) && mb_check_encoding($raw, 'UTF-8') ? trim($raw) : null;
    }

    private function integer(mixed $raw): ?int
    {
        $text = is_int($raw) ? (string) $raw : strtr($this->text($raw) ?? '', self::DIGITS);

        return preg_match('/^-?\d{1,15}\z/', $text) ? (int) $text : null;
    }

    private function decimal(mixed $raw): ?string
    {
        $text = match (true) {
            is_float($raw) => number_format($raw, 6, '.', ''),
            is_int($raw) => (string) $raw,
            default => strtr($this->text($raw) ?? '', self::DIGITS + ['٫' => '.']),
        };

        return preg_match('/^-?\d{1,15}(\.\d{1,6})?\z/', $text) ? $this->plain(BigDecimal::of($text)) : null;
    }

    private function plain(BigDecimal $number): ?string
    {
        $number = $number->toScale(6, RoundingMode::Down);

        return $number->abs()->isLessThan(self::LIMIT) ? (string) $number->strippedOfTrailingZeros() : null;
    }

    private function moment(mixed $raw, string $format): ?string
    {
        $text = strtr($this->text($raw) ?? '', self::DIGITS);
        $date = str_contains($text, "\0") ? false : DateTime::createFromFormat("!{$format}", $text);

        return $date && $date->format($format) === $text ? $text : null;
    }

    private function person(mixed $raw, ?Collection &$people): ?array
    {
        $id = $this->integer(is_array($raw) ? ($raw['id'] ?? null) : $raw);
        if ($id === null || $id < 1) return null;

        $people ??= User::getCachedActiveOptions();

        return ['id' => $id, 'name' => (string) ($people[$id] ?? '')];
    }

    private function fileIds(mixed $raw): ?array
    {
        if (!is_array($raw)) return null;

        $ids = array_map(fn($file) => is_array($file) ? ($file['id'] ?? null) : $file, $raw);

        return array_values(array_unique(array_filter($ids, fn($id) => is_string($id) && preg_match(self::ID_PATTERN, $id))));
    }

    private function rows(array $fields, mixed $raw, ?Collection &$people): ?array
    {
        if (!is_array($raw)) return null;

        $rows = $seen = [];

        foreach (array_slice(array_values(array_filter($raw, 'is_array')), 0, self::MAX_ROWS) as $row) {
            $id = $row['_id'] ?? null;
            if (!is_string($id) || !preg_match(self::ID_PATTERN, $id) || isset($seen[$id])) $id = Str::random(13);
            $seen[$id] = true;
            $rows[] = ['_id' => $id] + $this->clean($fields, $row, $people);
        }

        return $rows;
    }

    private function index(array $definition): array
    {
        return collect($definition['fields'] ?? [])
            ->flatMap(fn(array $field) => [$field, ...($field['fields'] ?? [])])
            ->keyBy('key')
            ->all();
    }

    private function walk(array $fields, array $answers, array $definitions, array $outer = [], array $previous = []): array
    {
        $visible = $values = [];

        foreach ($fields as $field) {
            $key = $field['key'];
            $scope = $values + $outer;

            if (!($visible[$key] = $this->shown($field['show_if'] ?? null, $scope))) continue;

            if ($field['type'] === 'rows') {
                $rows = [];

                foreach ($answers[$key] ?? [] as $row) {
                    [$shown, $cells] = $this->walk($field['fields'], $row, $definitions, $scope);
                    foreach ($shown as $child => $is) $visible["{$key}.{$row['_id']}.{$child}"] = $is;
                    $rows[] = ['_id' => $row['_id']] + $cells;
                }

                $value = $rows ?: null;
            } elseif ($field['type'] === 'calculated') {
                $value = $this->calculate($field['calc'] ?? [], $scope, $definitions, $previous === [] ? null : ($previous[$key] ?? '0'));
            } else {
                $value = in_array($field['type'], self::INPUTLESS, true) ? null : ($answers[$key] ?? null);
            }

            if ($value !== null) $values[$key] = $value;
        }

        return [$visible, $values];
    }

    private function shown(?array $rule, array $scope): bool
    {
        if (!$rule) return true;

        $actual = $scope[$rule['field']] ?? null;
        if ($actual === null) return false;

        $expected = $rule['value'] ?? null;
        $same = fn() => match (true) {
            is_bool($expected), is_string($expected) => $actual === $expected,
            default => BigDecimal::of((string) $actual)->isEqualTo($this->decimal($expected) ?? '0'),
        };

        return match ($rule['op']) {
            'filled' => true,
            'in' => array_intersect((array) $actual, (array) $expected) !== [],
            'equals' => $same(),
            'not_equals' => !$same(),
            default => false,
        };
    }

    private function calculate(array $calc, array $scope, array $definitions, ?string $before): ?string
    {
        $args = $calc['args'] ?? [];
        $values = array_map(fn(string $key) => $scope[$key] ?? null, $args);
        $complete = $values !== [] && !in_array(null, $values, true);

        return match ($calc['op'] ?? null) {
            'sum' => $this->total($values),
            'multiply' => $complete ? $this->plain(array_reduce($values, fn(BigDecimal $product, $value) => $product->multipliedBy((string) $value), BigDecimal::one())) : null,
            'subtract' => $complete ? $this->plain(BigDecimal::of((string) $values[0])->minus((string) $values[1])) : null,
            'divide' => $complete && !BigDecimal::of((string) $values[1])->isZero()
                ? $this->plain(BigDecimal::of((string) $values[0])->dividedBy((string) $values[1], 6, RoundingMode::Down))
                : null,
            'duration' => $complete ? $this->span($values[0], $values[1]) : null,
            'row_sum' => $this->total(array_column($scope[$args[0]] ?? [], $args[1])),
            'option_number' => $this->decimal(collect($definitions[$args[0]]['options'] ?? [])->firstWhere('key', $values[0])['number'] ?? null),
            'running_total' => $before === null ? null : $this->total([$before, $values[0] ?? null]),
            default => null,
        };
    }

    private function total(array $values): ?string
    {
        $values = array_filter($values, fn($value) => $value !== null);

        return $values === [] ? null : $this->plain(array_reduce($values, fn(BigDecimal $sum, $value) => $sum->plus((string) $value), BigDecimal::zero()));
    }

    private function span(string $start, string $end): ?string
    {
        $seconds = strtotime("{$end} UTC") - strtotime("{$start} UTC");

        if ($seconds < 0 && str_contains($start, ':')) $seconds += 86400;

        return $seconds < 0 ? null : (string) intdiv($seconds, str_contains($start, ':') ? 60 : 86400);
    }

    private function check(array $fields, array $answers, array $visible, string $prefix = ''): array
    {
        $errors = [];

        foreach ($fields as $field) {
            $key = $prefix . $field['key'];
            if (!($visible[$key] ?? false) || in_array($field['type'], self::INPUTLESS, true)) continue;

            $value = $answers[$field['key']] ?? null;
            $problem = $value === null || $value === '' || $value === []
                ? (empty($field['required']) ? null : 'answer_required')
                : $this->problem($field, $value);

            if ($problem) $errors[$key] = __("resources/form/strings.errors.{$problem}", ['field' => $field['label']]);

            foreach ($field['type'] === 'rows' ? ($value ?? []) : [] as $row) {
                $errors += $this->check($field['fields'], $row, $visible, "{$key}.{$row['_id']}.");
            }
        }

        return $errors;
    }

    private function problem(array $field, mixed $value): ?string
    {
        return match ($field['type']) {
            'short_text' => mb_strlen($value) > 500 ? 'answer_length' : null,
            'long_text' => mb_strlen($value) > 10000 ? 'answer_length' : null,
            'email' => mb_strlen($value) <= 254 && filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'answer_format',
            'url' => mb_strlen($value) <= 500 && preg_match('#^https?://#i', $value) && filter_var($value, FILTER_VALIDATE_URL) ? null : 'answer_format',
            'phone' => preg_match('/^\+?[0-9 ()-]{5,20}\z/', $value) && preg_match_all('/\d/', $value) >= 5 ? null : 'answer_format',
            'integer', 'decimal', 'slider' => $this->outside($value, $field['min'] ?? null, $field['max'] ?? null),
            'scale' => $this->outside($value, 0, 10),
            'duration' => $this->outside($value, 0, null),
            'choice', 'multi_choice' => array_diff((array) $value, array_column($field['options'] ?? [], 'key')) ? 'answer_option' : null,
            'person' => $value['name'] === '' ? 'answer_person' : null,
            default => null,
        };
    }

    private function outside(int|string $value, mixed $min, mixed $max): ?string
    {
        return (is_numeric($min) && $value < $min) || (is_numeric($max) && $value > $max) ? 'answer_range' : null;
    }
}
