<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Filament\Pages\ListRecords;
use App\Filament\Resources\FormResource;
use App\Traits\Filament\FilamentHeaderActions;

class ListForms extends ListRecords
{
    use FilamentHeaderActions;

    protected static string $resource = FormResource::class;
}
