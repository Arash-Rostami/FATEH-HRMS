<?php

namespace App\Filament\Resources\FormResource\Pages;

use App\Filament\Pages\EditRecord;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormResource\Schemas\Helper\FormPacker;
use App\Models\Form;
use App\Traits\Filament\FilamentEditHeading;
use App\Traits\Filament\FilamentHeaderActions;
use App\Traits\Filament\FilamentPageBehavior;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

class EditForm extends EditRecord
{
    use FilamentEditHeading, FilamentHeaderActions, FilamentPageBehavior;

    protected static string $resource = FormResource::class;

    #[Locked]
    public int $lockVersion = 0;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->lockVersion = $this->getRecord()->lock_version;

        if ($this->getRecord()->awaiting) {
            Notification::make()->title(__('resources/form/strings.errors.waiting'))->warning()->send();

            $this->redirect($this->getRedirectUrl());
        }
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return FormPacker::unpack($this->getRecord());
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return FormPacker::pack($data);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data) {
            $fresh = Form::query()->whereKey($record->getKey())->lockForUpdate()->first();

            if (!$fresh || $fresh->awaiting || $fresh->lock_version !== $this->lockVersion) {
                Notification::make()->title(__('resources/form/strings.errors.' . ($fresh?->awaiting ? 'waiting' : 'stale')))->danger()->persistent()->send();

                throw (new Halt)->rollBackDatabaseTransaction();
            }

            $fresh->update($data + ['lock_version' => $this->lockVersion + 1]);
            $this->lockVersion = $fresh->lock_version;
            $record->setRawAttributes($fresh->getAttributes(), true);

            return $record->unsetRelation('live');
        });
    }

    protected function getRedirectUrl(): string
    {
        return FormResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
