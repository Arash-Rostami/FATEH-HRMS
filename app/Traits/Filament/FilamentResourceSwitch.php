<?php

namespace App\Traits\Filament;

trait FilamentResourceSwitch
{
    use BuildsSwitchButton;

    abstract protected static function switchGroup(): array;

    public static function switchActions(string $active): array
    {
        $resources = array_filter(static::switchGroup(), fn (string $resource) => $resource::canViewAny());

        return array_values(array_map(fn (string $resource) => static::switchButton($resource, $active), $resources));
    }
}
