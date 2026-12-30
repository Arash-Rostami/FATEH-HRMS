<?php

namespace App\Filament\Resources\FormResource\Schemas\Helper;

use App\Models\Form;
use App\Services\Form\FieldCatalog;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;

class FieldPickers
{
    public static function published(Get $get, object $livewire, ?Form $record): bool
    {
        if (!$live = $record?->live) return false;

        $types = once(fn() => FieldCatalog::types($live->definition['fields'] ?? []));
        $key = (string) $get('key');

        return isset($types[$key])
            && $types[$key] === $get('type')
            && self::uses($livewire, $key) < 2;
    }

    public static function uses(object $livewire, string $key): int
    {
        return collect($livewire->data['definition']['fields'] ?? [])
            ->flatMap(fn(array $field) => [$field, ...($field['type'] ?? null) === 'rows' ? array_values($field['fields'] ?? []) : []])
            ->where('key', $key)
            ->count();
    }

    public static function earlier(Component $component, object $livewire): Collection
    {
        [, , , $item, $branch, $child] = array_pad(explode('.', $component->getStatePath()), 6, null);
        $before = fn(array $items, ?string $id) => array_slice($items, 0, (int) array_search($id, array_map('strval', array_keys($items)), true), true);
        $fields = $livewire->data['definition']['fields'] ?? [];
        $earlier = array_values($before($fields, $item));

        if ($branch === 'fields') {
            $earlier = [...$earlier, ...array_values($before($fields[$item]['fields'] ?? [], $child))];
        }

        return self::keyed($earlier);
    }

    public static function source(Component $component, object $livewire, Get $get): ?array
    {
        return self::earlier($component, $livewire)->get((string) $get('show_if.field'));
    }

    public static function options(Collection $fields): array
    {
        return $fields->map(fn(array $field, string $key) => filled($field['label'] ?? null) ? $field['label'] : $key)->all();
    }

    public static function optionLabels(?array $source): array
    {
        return collect($source['options'] ?? [])
            ->filter(fn(array $option) => filled($option['key'] ?? null) && filled($option['label'] ?? null))
            ->pluck('label', 'key')
            ->all();
    }

    public static function operators(?string $type): array
    {
        return collect(FieldCatalog::operators($type))
            ->mapWithKeys(fn(string $op) => [$op => __("resources/form/strings.ops.{$op}")])
            ->all();
    }

    public static function secondOperands(Component $component, object $livewire, Get $get): array
    {
        $fields = self::earlier($component, $livewire);
        $first = $fields->get((string) $get('calc.first'));

        return self::options(match ($get('calc.op')) {
            'row_sum' => self::keyed($first['fields'] ?? [])->whereIn('type', FieldCatalog::NUMERIC),
            'duration' => $fields->where('type', $first['type'] ?? null),
            default => $fields->whereIn('type', FieldCatalog::NUMERIC),
        });
    }

    public static function carrySources(object $livewire, ?string $type): array
    {
        $types = in_array($type, FieldCatalog::NUMERIC, true) ? FieldCatalog::NUMERIC : [$type];

        return self::options(self::keyed($livewire->data['definition']['fields'] ?? [])->whereIn('type', $types));
    }

    public static function unconditional(Get $get): Collection
    {
        return self::keyed($get('definition.fields') ?? [])
            ->filter(fn(array $field) => !empty($field['required']) && blank($field['show_if']['field'] ?? null));
    }

    public static function identifying(Get $get): array
    {
        return [
            '@person' => __('resources/form/strings.person_key'),
            '@date' => __('resources/form/strings.date_key'),
        ] + self::options(self::unconditional($get)->whereNotIn('type', FieldCatalog::NOT_IDENTIFYING));
    }

    private static function keyed(array $fields): Collection
    {
        return collect($fields)->filter(fn(array $field) => filled($field['key'] ?? null))->keyBy('key');
    }
}
