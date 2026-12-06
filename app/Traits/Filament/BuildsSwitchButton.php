<?php

namespace App\Traits\Filament;

use Filament\Actions\Action;
use Illuminate\Support\Str;

trait BuildsSwitchButton
{
    protected static function switchButton(string $resource, string $active): Action
    {
        return Action::make('switch_'.Str::snake(class_basename($resource)))
            ->label(method_exists($resource, 'switchLabel') ? $resource::switchLabel() : $resource::getPluralModelLabel())
            ->icon($resource::getNavigationIcon())
            ->url($resource::getUrl())
            ->color($resource === $active ? 'primary' : 'gray')
            ->outlined($resource !== $active);
    }
}
