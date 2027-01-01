<?php

namespace App\Filament\Resources\FormResource\Schemas\Helper;

use App\Models\Form;
use App\Services\Form\FieldCatalog;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class FormPacker
{
    public const CHOICES = ['choice', 'multi_choice'];

    public const BOUNDED = ['slider', 'integer', 'decimal'];

    public const UNANSWERED = ['heading', 'note', 'calculated'];

    public const UNSOURCED = ['heading', 'note', 'rows', 'file'];

    public const LISTED_OPS = ['sum', 'multiply'];

    public static function newKey(): string
    {
        return 'f_' . Str::lower(Str::random(6));
    }

    public static function duplicate(array $field): array
    {
        $keys = collect([$field, ...array_values($field['fields'] ?? [])])
            ->pluck('key')
            ->filter()
            ->mapWithKeys(fn(string $key) => [$key => self::newKey()])
            ->all();

        return self::rekey($field, $keys);
    }

    public static function cloneItem(Repeater $component, string $item): void
    {
        $items = $component->getRawState();
        $copy = self::duplicate($items[$item]);

        if ($uuid = $component->generateUuid()) {
            $items[$uuid] = $copy;
        } else {
            $items[] = $copy;
        }

        $component->rawState($items);
        $component->collapsed(false, shouldMakeComponentCollapsible: false);
        $component->callAfterStateUpdated();
        $component->shouldPartiallyRenderAfterActionsCalled() ? $component->partiallyRender() : null;
    }

    public static function resetReplica(Form $replica, bool $template): void
    {
        $replica->forceFill([
            'root_id' => null,
            'version' => null,
            'live_id' => null,
            'opens_at' => null,
            'closes_at' => null,
            'closed_at' => null,
            'history' => [],
            'awaiting' => null,
            'lock_version' => 0,
            'user_id' => auth()->id(),
            'is_template' => $template,
            'definition' => Arr::except($replica->definition ?? [], 'retired'),
            'audience' => ['all' => false, 'users' => [], 'departments' => []],
            'settings' => Arr::except($replica->settings ?? [], ['approver_ids', 'publish_approver_ids']),
        ]);
    }

    public static function pack(array $data): array
    {
        $fields = array_values($data['definition']['fields'] ?? []);
        $settings = $data['settings'] ?? [];
        $audience = $data['audience'] ?? [];
        $strings = fn(mixed $list) => array_values(array_unique(array_map('strval', array_values($list ?? []))));
        $ids = fn(mixed $list) => array_values(array_unique(array_map('intval', array_values($list ?? []))));

        return [
            'title' => trim((string) ($data['title'] ?? '')),
            'opens_at' => $data['opens_at'] ?? null,
            'closes_at' => $data['closes_at'] ?? null,
            'definition' => ['v' => 1, 'fields' => self::packFields($fields, FieldCatalog::types($fields))],
            'audience' => [
                'all' => filter_var($audience['all'] ?? false, FILTER_VALIDATE_BOOL),
                'users' => $ids($audience['users'] ?? []),
                'departments' => $strings($audience['departments'] ?? []),
            ],
            'settings' => array_filter([
                'unique_by' => $strings($settings['unique_by'] ?? []),
                'series_by' => $strings($settings['series_by'] ?? []),
                'date_field' => $settings['date_field'] ?? null,
                'late_days' => filled($settings['late_days'] ?? null) ? (int) $settings['late_days'] : null,
                'per_page' => in_array((int) ($settings['per_page'] ?? 0), [0, FieldCatalog::PER_PAGE], true) ? null : (int) $settings['per_page'],
                'approver_ids' => $ids($settings['approver_ids'] ?? []),
                'publish_approver_ids' => $ids($settings['publish_approver_ids'] ?? []),
                'completion_text' => trim((string) ($settings['completion_text'] ?? '')),
            ], filled(...)),
        ];
    }

    public static function unpack(Form $form): array
    {
        $fields = $form->definition['fields'] ?? [];

        return [
            'title' => $form->title,
            'opens_at' => $form->opens_at?->toDateTimeString(),
            'closes_at' => $form->closes_at?->toDateTimeString(),
            'definition' => ['fields' => self::unpackFields($fields, FieldCatalog::types($fields))],
            'audience' => ($form->audience ?? []) + ['all' => false, 'users' => [], 'departments' => []],
            'settings' => ($form->settings ?? []) + ['unique_by' => [], 'series_by' => [], 'approver_ids' => [], 'publish_approver_ids' => [], 'per_page' => FieldCatalog::PER_PAGE],
        ];
    }

    private static function rekey(array $field, array $keys): array
    {
        $swap = fn(mixed $key) => is_string($key) ? ($keys[$key] ?? $key) : $key;
        $field['key'] = $keys[$field['key'] ?? ''] ?? self::newKey();

        foreach (['show_if.field', 'calc.first', 'calc.second', 'carry_from'] as $path) {
            if (Arr::has($field, $path)) Arr::set($field, $path, $swap(Arr::get($field, $path)));
        }

        if (isset($field['calc']['args'])) $field['calc']['args'] = array_map($swap, $field['calc']['args']);
        if (isset($field['fields'])) $field['fields'] = array_map(fn(array $child) => self::rekey($child, $keys), $field['fields']);

        return $field;
    }

    private static function packFields(array $fields, array $types): array
    {
        return array_map(fn(array $field) => self::packField($field, $types), array_values($fields));
    }

    private static function packField(array $field, array $types): array
    {
        $type = (string) ($field['type'] ?? '');

        $packed = [
            'key' => trim((string) ($field['key'] ?? '')),
            'type' => $type,
            'label' => trim((string) ($field['label'] ?? '')),
            'width' => ($field['width'] ?? null) === 'half' ? 'half' : 'full',
            'required' => !in_array($type, self::UNANSWERED, true) && filter_var($field['required'] ?? false, FILTER_VALIDATE_BOOL),
        ];

        if (filled($help = trim((string) ($field['help'] ?? '')))) $packed['help'] = $help;
        if ($type === 'heading' && filter_var($field['new_page'] ?? false, FILTER_VALIDATE_BOOL)) $packed['new_page'] = true;

        if (in_array($type, self::CHOICES, true)) {
            $packed['options'] = array_map(fn(array $option) => [
                'key' => (string) ($option['key'] ?? ''),
                'label' => trim((string) ($option['label'] ?? '')),
                ...(is_numeric($option['number'] ?? null) ? ['number' => $option['number'] + 0] : []),
            ], array_values($field['options'] ?? []));
        }

        if ($type === 'rows') $packed['fields'] = self::packFields($field['fields'] ?? [], $types);

        if (in_array($type, self::BOUNDED, true)) {
            foreach (['min', 'max'] as $bound) {
                if (filled($field[$bound] ?? null)) $packed[$bound] = (int) $field[$bound];
            }
        }

        if ($type === 'calculated') $packed['calc'] = self::packCalc($field['calc'] ?? []);
        if (!in_array($type, self::UNSOURCED, true) && filled($field['carry_from'] ?? null)) $packed['carry_from'] = $field['carry_from'];
        if (filled($field['show_if']['field'] ?? null) && filled($field['show_if']['op'] ?? null)) $packed['show_if'] = self::packShowIf($field['show_if'], $types);

        return $packed;
    }

    private static function packCalc(array $calc): array
    {
        $op = (string) ($calc['op'] ?? '');
        $args = in_array($op, self::LISTED_OPS, true)
            ? array_values($calc['args'] ?? [])
            : [$calc['first'] ?? null, $calc['second'] ?? null];

        return ['op' => $op, 'args' => array_values(array_filter($args, filled(...)))];
    }

    private static function packShowIf(array $rule, array $types): array
    {
        $type = $types[$rule['field']] ?? null;
        $value = match (true) {
            $rule['op'] === 'filled' => null,
            $rule['op'] === 'in' => array_values($rule['values'] ?? []),
            $type === 'boolean' => filled($rule['value'] ?? null) ? (bool) (int) $rule['value'] : null,
            in_array($type, FieldCatalog::NUMERIC, true) => is_numeric($rule['number'] ?? null) ? $rule['number'] + 0 : null,
            default => $rule['value'] ?? null,
        };

        return ['field' => $rule['field'], 'op' => $rule['op']] + ($value === null ? [] : ['value' => $value]);
    }

    private static function unpackFields(array $fields, array $types): array
    {
        return array_map(function (array $field) use ($types) {
            if (isset($field['fields'])) $field['fields'] = self::unpackFields($field['fields'], $types);

            if ($calc = $field['calc'] ?? null) {
                $field['calc'] = in_array($calc['op'], self::LISTED_OPS, true)
                    ? $calc
                    : ['op' => $calc['op'], 'first' => $calc['args'][0] ?? null, 'second' => $calc['args'][1] ?? null];
            }

            if ($rule = $field['show_if'] ?? null) {
                $value = $rule['value'] ?? null;
                $field['show_if'] = Arr::only($rule, ['field', 'op']) + match (true) {
                    $rule['op'] === 'in' => ['values' => $value],
                    is_bool($value) => ['value' => (string) (int) $value],
                    in_array($types[$rule['field']] ?? null, FieldCatalog::NUMERIC, true) => ['number' => $value],
                    default => ['value' => $value],
                };
            }

            return $field;
        }, $fields);
    }
}
