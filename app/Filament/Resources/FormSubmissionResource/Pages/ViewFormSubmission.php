<?php

namespace App\Filament\Resources\FormSubmissionResource\Pages;

use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\FormSubmissionResource;
use App\Filament\Resources\FormSubmissionResource\Schemas\FormSubmissionTablePresenter;
use Livewire\Attributes\Locked;

class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    #[Locked]
    public int $lockVersion = 0;

    #[Locked]
    public array $vacant = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->lockVersion = $this->getRecord()->lock_version;
    }

    protected function getHeaderActions(): array
    {
        return [
            FormSubmissionTablePresenter::fillVacantAction(),
            FormSubmissionTablePresenter::returnAction(),
            FormSubmissionTablePresenter::reopenAction(),
            FormSubmissionTablePresenter::cancelAction(),
        ];
    }
}
