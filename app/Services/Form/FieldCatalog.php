<?php

namespace App\Services\Form;

use App\Models\User;
use App\Services\TenantService;

class FieldCatalog
{
    public const TYPES = [
        'short_text', 'long_text', 'email', 'phone', 'url', 'integer', 'decimal', 'slider', 'scale', 'date', 'time',
        'duration', 'choice', 'multi_choice', 'boolean', 'person', 'file', 'rows', 'calculated', 'prefilled', 'heading', 'note',
    ];

    private const KEY_PATTERN = '/^[a-z][a-z0-9_]{0,39}\z/';

    public const NUMERIC = ['integer', 'decimal', 'slider', 'scale', 'duration', 'calculated'];

    private const VALUELESS = ['heading', 'note'];

    public const PER_PAGE = 10;

    public const PER_PAGE_LIMITS = [5, 50];

    public const NOT_IDENTIFYING = ['short_text', 'long_text', 'file', 'rows', 'calculated', 'heading', 'note'];

    private array $errors = [];

    private array $seen = [];

    private array $locked = [];

    private array $top = [];

    private ?array $activeIds = null;

    public static function operators(?string $type): array
    {
        return match (true) {
            $type === 'choice' => ['equals', 'not_equals', 'in', 'filled'],
            $type === 'multi_choice' => ['in', 'filled'],
            $type === 'boolean', in_array($type, self::NUMERIC, true) => ['equals', 'not_equals', 'filled'],
            default => ['filled'],
        };
    }

    public static function questions(array $fields): array
    {
        return array_values(array_filter($fields, fn($field) => !in_array($field['type'] ?? null, [...self::VALUELESS, 'prefilled'], true)));
    }

    public static function pages(array $fields, int $perPage): array
    {
        $left = count(self::questions($fields));
        $pages = [];
        $page = $held = 0;

        foreach ($fields as $field) {
            $breaks = ($field['type'] ?? null) === 'heading' && !empty($field['new_page']);

            if ($held && ($breaks || ($held >= $perPage && $left))) {
                $page++;
                $held = 0;
            }

            $pages[$field['key']] = $page;
            $asks = count(self::questions([$field]));
            $held += $asks;
            $left -= $asks;
        }

        return $pages;
    }

    public function errors(mixed $definition, mixed $settings, ?array $previous = null, ?array $activeIds = null): array
    {
        $this->activeIds = $activeIds;
        $this->errors = $this->seen = [];
        $this->locked = self::types($previous['fields'] ?? []) + ($previous['retired'] ?? []);

        if (($definition['v'] ?? null) !== 1) $this->fail('version');

        $fields = $definition['fields'] ?? null;

        if (!is_array($fields) || !array_is_list($fields) || $fields === []) {
            $this->fail('empty');
        } elseif (!is_array($settings)) {
            $this->fail('settings');
        } else {
            $this->top = collect($fields)
                ->filter(fn($field) => is_array($field) && is_string($field['key'] ?? null))
                ->keyBy('key')
                ->all();
            $this->checkSettings($settings, $this->checkFields($fields));
        }

        return array_values(array_unique($this->errors));
    }

    public static function types(mixed $fields): array
    {
        return collect(is_array($fields) ? $fields : [])
            ->flatMap(fn($field) => [
                $field,
                ...(($field['type'] ?? null) === 'rows' && is_array($field['fields'] ?? null) ? array_values($field['fields']) : []),
            ])
            ->filter(fn($field) => is_array($field) && is_string($field['key'] ?? null))
            ->pluck('type', 'key')
            ->all();
    }

    private function checkFields(array $fields, array $scope = [], bool $nested = false): array
    {
        $level = [];

        foreach ($fields as $field) {
            if (!is_array($field)) {
                $this->fail('field');
                continue;
            }

            $key = $field['key'] ?? null;
            $type = $field['type'] ?? null;
            $label = is_string($field['label'] ?? null) ? trim($field['label']) : '';
            $name = $label !== '' ? $label : (is_string($key) ? $key : '-');

            if (!is_string($key) || !preg_match(self::KEY_PATTERN, $key)) {
                $this->fail('key', $name);
                continue;
            }

            if (!in_array($type, self::TYPES, true)) {
                $this->fail('type', $name);
                continue;
            }

            if ($label === '') $this->fail('label', $name);
            if ($key === 'form') $this->fail('reserved_key', $name);
            if (isset($this->seen[$key])) $this->fail('duplicate_key', $name);
            if (isset($this->locked[$key]) && $this->locked[$key] !== $type) $this->fail('type_changed', $name);
            $this->seen[$key] = true;

            if (array_key_exists('required', $field) && !is_bool($field['required'])) $this->fail('required', $name);
            if (array_key_exists('help', $field) && !is_string($field['help'])) $this->fail('help', $name);
            if (($type === 'integer' || $type === 'decimal') && is_numeric($field['min'] ?? null) && is_numeric($field['max'] ?? null) && $field['min'] > $field['max']) $this->fail('bounds', $name);
            if ($type !== 'rows' && !empty($field['fields'])) $this->fail('fields', $name);
            if ($type === 'choice' || $type === 'multi_choice') $this->checkOptions($field['options'] ?? null, $name);
            if ($type === 'slider' && !(is_int($field['min'] ?? null) && is_int($field['max'] ?? null) && $field['min'] < $field['max'])) $this->fail('slider', $name);

            if ($type === 'rows') {
                $children = $field['fields'] ?? null;

                if ($nested) {
                    $this->fail('rows_nested', $name);
                } elseif (!is_array($children) || !array_is_list($children) || $children === []) {
                    $this->fail('rows_empty', $name);
                } else {
                    $this->checkFields($children, $scope, true);
                }
            }

            if (!empty($field['show_if'])) $this->checkShowIf($field['show_if'], $scope, $name);
            if ($type === 'calculated') $this->checkCalc($field['calc'] ?? null, $scope, $name, $nested);
            if (!empty($field['carry_from'])) $this->checkCarryFrom($field['carry_from'], $type, $name, $nested);

            $level[$key] = $scope[$key] = $field;
        }

        return $level;
    }

    private function checkOptions(mixed $options, string $name): void
    {
        if (!is_array($options) || !array_is_list($options) || $options === []) {
            $this->fail('options_empty', $name);

            return;
        }

        $keys = [];

        foreach ($options as $option) {
            if (!is_string($option['key'] ?? null) || $option['key'] === '' || !is_string($option['label'] ?? null) || blank($option['label'])) {
                $this->fail('options_invalid', $name);

                return;
            }

            $keys[] = $option['key'];
        }

        if (count(array_unique($keys)) !== count($keys)) $this->fail('options_duplicate', $name);
    }

    private function checkShowIf(mixed $rule, array $scope, string $name): void
    {
        $source = is_string($rule['field'] ?? null) ? ($scope[$rule['field']] ?? null) : null;
        $type = $source['type'] ?? null;
        $value = $rule['value'] ?? null;
        $op = $rule['op'] ?? null;
        $keys = is_array($source['options'] ?? null) ? array_column($source['options'], 'key') : [];

        $valid = $source
            && !in_array($type, [...self::VALUELESS, 'rows', 'file'], true)
            && in_array($op, self::operators($type), true)
            && !$this->usesTotal($rule['field'])
            && match (true) {
                $op === 'filled' => true,
                $op === 'in' => is_array($value) && $value !== [] && array_filter($value, fn($item) => !in_array($item, $keys, true)) === [],
                $type === 'choice' => in_array($value, $keys, true),
                $type === 'boolean' => is_bool($value),
                default => is_int($value) || is_float($value),
            };

        if (!$valid) $this->fail('show_if', $name);
    }

    private function checkCarryFrom(mixed $source, string $type, string $name, bool $nested): void
    {
        $sourceType = is_string($source) ? ($this->top[$source]['type'] ?? null) : null;

        $valid = !$nested && !in_array($type, [...self::VALUELESS, 'rows', 'file'], true)
            && ($sourceType === $type || (in_array($type, self::NUMERIC, true) && in_array($sourceType, self::NUMERIC, true)))
            && !$this->usesTotal($source);

        if (!$valid) $this->fail('carry_from', $name);
    }

    private function checkCalc(mixed $calc, array $scope, string $name, bool $nested): void
    {
        $args = $calc['args'] ?? null;
        $args = is_array($args) && array_is_list($args) ? $args : [];
        $types = array_map(fn($arg) => is_string($arg) ? ($scope[$arg]['type'] ?? null) : null, $args);
        $numeric = array_diff($types, self::NUMERIC) === [];

        $valid = match ($calc['op'] ?? null) {
            'sum', 'multiply' => count($args) >= 2 && $numeric,
            'subtract', 'divide' => count($args) === 2 && $numeric,
            'duration' => $types === ['time', 'time'] || $types === ['date', 'date'],
            'row_sum' => count($args) === 2 && $types[0] === 'rows' && is_string($args[1])
                && in_array(self::types($scope[$args[0]]['fields'] ?? [])[$args[1]] ?? null, self::NUMERIC, true),
            'option_number' => $types === ['choice']
                && collect($scope[$args[0]]['options'] ?? [])->every(fn($option) => is_numeric($option['number'] ?? null)),
            'running_total' => !$nested && count($args) === 1 && $numeric && !$this->usesTotal($args[0]),
            default => false,
        };

        if (!$valid || ($nested && collect($args)->contains(fn($arg) => $this->usesTotal($arg)))) $this->fail('calc', $name);
    }

    private function usesTotal(mixed $key, array $seen = []): bool
    {
        if (!is_string($key) || isset($seen[$key])) return false;

        $calc = $this->top[$key]['calc'] ?? [];
        if (($calc['op'] ?? null) === 'running_total') return true;

        return collect($calc['args'] ?? [])->contains(fn($arg) => $this->usesTotal($arg, $seen + [$key => true]));
    }

    private function checkSettings(array $settings, array $fields): void
    {
        $usesDate = false;

        foreach (['unique_by', 'series_by'] as $setting) {
            $list = $settings[$setting] ?? null;
            if (blank($list)) continue;

            $keys = array_filter((array) $list, 'is_string');
            $valid = is_array($list) && count(array_unique($keys)) === count($list);

            foreach ($keys as $key) {
                $field = $fields[$key] ?? null;
                $usesDate = $usesDate || $key === '@date';
                $valid = $valid && ($key === '@person' || $key === '@date' || ($field
                    && !empty($field['required'])
                    && empty($field['show_if'])
                    && !in_array($field['type'], self::NOT_IDENTIFYING, true)));
            }

            if (!$valid) $this->fail($setting);
        }

        $dateField = $settings['date_field'] ?? null;
        $lateDays = $settings['late_days'] ?? null;

        if ($lateDays !== null && (!is_int($lateDays) || $lateDays < 0)) $this->fail('late_days');

        $perPage = $settings['per_page'] ?? null;
        [$least, $most] = self::PER_PAGE_LIMITS;

        if ($perPage !== null && (!is_int($perPage) || $perPage < $least || $perPage > $most)) $this->fail('per_page');

        if (filled($dateField)) {
            $field = is_string($dateField) ? ($fields[$dateField] ?? null) : null;

            if (($field['type'] ?? null) !== 'date' || empty($field['required']) || !empty($field['show_if'])) {
                $this->fail('date_field');
            }
        } elseif ($usesDate || $lateDays !== null) {
            $this->fail('date_field_required');
        }

        $this->checkApprovers($settings);
    }

    private function checkApprovers(array $settings): void
    {
        $lists = [];

        foreach (['approver_ids' => 'approvers', 'publish_approver_ids' => 'publish_approvers'] as $setting => $error) {
            $approvers = $settings[$setting] ?? [];
            $ids = array_filter((array) $approvers, 'is_int');

            if (!is_array($approvers) || count(array_unique($ids)) !== count($approvers)) {
                $this->fail($error);
            } elseif ($ids) {
                $lists[$error] = $ids;
            }
        }

        if (!$lists) return;

        $all = array_values(array_unique(array_merge(...array_values($lists))));
        $active = $this->activeIds ?? User::visibleOnBoard()->whereKey($all)->pluck('id')->all();
        $outside = app(TenantService::class)->outsidePilot('forms', $all);

        foreach ($lists as $error => $ids) {
            if (array_diff($ids, $active)) {
                $this->fail($error);
            } elseif (array_intersect($ids, $outside)) {
                $this->fail("{$error}_pilot");
            }
        }
    }

    private function fail(string $error, string $field = ''): void
    {
        $this->errors[] = __("resources/form/strings.errors.{$error}", ['field' => $field]);
    }
}
