<?php

namespace App\Filament\Resources\FeedResource\Pages;

use App\Filament\Resources\FeedResource;
use App\Filament\Resources\FeedResource\Schemas\FeedFormPresenter;
use App\Models\Feed;
use App\Traits\Filament\FilamentEditHeading;
use App\Traits\Filament\FilamentHeaderActions;
use App\Traits\Filament\FilamentPageBehavior;
use App\Filament\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditFeed extends EditRecord
{
    use FilamentEditHeading, FilamentHeaderActions, FilamentPageBehavior;

    protected static string $resource = FeedResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return FeedFormPresenter::unpackLottery(FeedFormPresenter::unpackPollSettings(FeedFormPresenter::splitMediaPaths($data)));
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $stored = Feed::query()->lockForUpdate()->findOrFail($record->getKey());
            $record->setRawAttributes($stored->getAttributes(), true);

            return parent::handleRecordUpdate($record, FeedFormPresenter::packLottery($data, $record));
        });
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return FeedFormPresenter::packPollSettings(FeedFormPresenter::mergeMediaPaths($data));
    }

    protected function trackedFileColumns(): array
    {
        return ['media_paths' => []];
    }
}
