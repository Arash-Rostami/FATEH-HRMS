<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormResource\Schemas\FormTablePresenter;
use App\Models\Form;
use Filament\Actions\EditAction;
use Livewire\Attributes\Locked;

class ViewForm extends ViewRecord
{
    protected static string $resource = FormResource::class;

    #[Locked]
    public int $lockVersion = 0;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->lockVersion = $this->getRecord()->lock_version;
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return $this->getRelationManagers() !== [];
    }

    public function getContentTabLabel(): ?string
    {
        return __('resources/form/strings.label');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->icon('heroicon-o-pencil')
                ->label(__('resources/general/strings.table.action_edit'))
                ->hidden(fn(Form $record): bool => (bool) $record->awaiting),
            FormTablePresenter::publishAction(),
            FormTablePresenter::withdrawAction(),
            FormTablePresenter::closeAction(),
            FormTablePresenter::openAction(),
            FormTablePresenter::copyAction(),
            FormTablePresenter::saveTemplateAction(),
        ];
    }
}
