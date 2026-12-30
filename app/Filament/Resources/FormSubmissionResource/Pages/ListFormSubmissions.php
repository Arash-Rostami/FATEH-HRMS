<?php

namespace App\Filament\Resources\FormSubmissionResource\Pages;

use App\Filament\Pages\ListRecords;
use App\Filament\Resources\FormSubmissionResource;
use App\Filament\Resources\FormSubmissionResource\Schemas\FormSubmissionTablePresenter;
use App\Traits\Filament\FilamentHeaderActions;

class ListFormSubmissions extends ListRecords
{
    use FilamentHeaderActions;

    protected static string $resource = FormSubmissionResource::class;

    protected function listHeaderActions(): array
    {
        return [
            FormSubmissionTablePresenter::exportAction(),
            FormSubmissionTablePresenter::issueFeedTokenAction(),
            FormSubmissionTablePresenter::revokeFeedTokensAction(),
            FormSubmissionTablePresenter::allowLateDateAction(),
            FormSubmissionResource::setupGuideAction(),
        ];
    }
}
