<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Filament\Pages\CreateRecord;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormResource\Schemas\Helper\FormPacker;
use App\Traits\Filament\FilamentPageBehavior;

class CreateForm extends CreateRecord
{
    use FilamentPageBehavior;

    protected static string $resource = FormResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return FormPacker::pack($data) + ['user_id' => auth()->id()];
    }

    protected function getRedirectUrl(): string
    {
        return FormResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
