<?php

namespace App\Traits\Filament;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\SoftDeletes;

trait FilamentHeaderActions
{
    use BuildsSwitchButton;

    private function autoSwitchActions(string $active): array
    {
        $group = collect(config('switches.groups', []))->first(fn (array $resources) => in_array($active, $resources, true));

        if ($group === null) {
            return [];
        }

        $visible = array_values(array_filter($group, fn (string $resource) => ! tenantOffName($resource::getSlug()) && $resource::canViewAny()));

        return count($visible) < 2 ? [] : array_map(fn (string $resource) => static::switchButton($resource, $active), $visible);
    }

    protected function getHeaderActions(): array
    {
        return match (true) {
            $this instanceof ListRecords => [...$this->autoSwitchActions(static::getResource()), ...$this->listHeaderActions()],
            $this instanceof EditRecord => $this->editHeaderActions(),
            default => [],
        };
    }

    private function editHeaderActions(): array
    {
        $actions = [
            CreateAction::make()
                ->icon('heroicon-o-sparkles')
                ->label(__('resources/general/strings.table.action_create')),
            ViewAction::make()
                ->icon('heroicon-o-eye')
                ->label(__('resources/general/strings.table.action_view')),
            DeleteAction::make()
                ->icon('heroicon-o-trash')
                ->label(__('resources/general/strings.table.action_delete')),
        ];

        if (in_array(SoftDeletes::class, class_uses_recursive(static::getResource()::getModel()), true)) {
            $actions[] = RestoreAction::make()
                ->icon('heroicon-o-arrow-uturn-left')
                ->label(__('resources/general/strings.table.action_restore'));
        }

        return $actions;
    }

    private function listHeaderActions(): array
    {
        $actions = [
            CreateAction::make()
                ->icon('heroicon-o-sparkles')
                ->label(__('resources/general/strings.table.action_create')),
        ];

        $resource = static::getResource();
        if (method_exists($resource, 'guideTabs') && !empty($resource::guideTabs())) {
            array_unshift($actions, $resource::setupGuideAction());
        }

        return $actions;
    }
}
