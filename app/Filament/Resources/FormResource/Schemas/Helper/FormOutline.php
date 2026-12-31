<?php

namespace App\Filament\Resources\FormResource\Schemas\Helper;

use App\Models\Form;

class FormOutline
{
    public static function lines(array $fields, string $prefix = ''): array
    {
        return collect($fields)->flatMap(fn(array $field) => [
            $prefix . $field['label'] . ' (' . __("resources/form/strings.types.{$field['type']}") . ')'
                . (empty($field['required']) ? '' : ' *')
                . (empty($field['show_if']) ? '' : ' - ' . __('resources/form/strings.fields.show_if_op'))
                . (empty($field['help']) ? '' : ' — ' . $field['help']),
            ...self::lines($field['fields'] ?? [], '↳ '),
        ])->all();
    }

    public static function rules(Form $record): array
    {
        $settings = $record->settings ?? [];
        $labels = [
            '@person' => __('resources/form/strings.person_key'),
            '@date' => __('resources/form/strings.date_key'),
            ...collect($record->definition['fields'] ?? [])->pluck('label', 'key')->all(),
        ];
        $names = fn(mixed $keys): string => collect($keys)->map(fn(string $key) => $labels[$key] ?? $key)->implode('، ');
        $line = fn(string $field, string $value): string => __("resources/form/strings.fields.{$field}") . ': ' . $value;

        return array_values(array_filter([
            $line('unique_by', empty($settings['unique_by']) ? __('resources/form/strings.unlimited') : $names($settings['unique_by'])),
            empty($settings['series_by']) ? null : $line('series_by', $names($settings['series_by'])),
            empty($settings['date_field']) ? null : $line('date_field', $names([$settings['date_field']])),
            isset($settings['late_days']) ? $line('late_days', convertToPersian($settings['late_days'])) : null,
            isset($settings['per_page']) ? $line('per_page', convertToPersian($settings['per_page'])) : null,
        ]));
    }
}
