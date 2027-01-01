<?php

namespace App\Filament\Resources\FormResource\RelationManagers;

use App\Filament\RelationManagers\RelationManager;
use App\Filament\Resources\FormResource\Pages\EditForm;
use App\Filament\Resources\FormResource\Pages\ViewForm;
use App\Filament\Resources\FormSubmissionResource;
use App\Filament\Resources\FormSubmissionResource\Schemas\FormSubmissionTablePresenter;
use App\Models\FormSubmission;
use App\Traits\Filament\FilamentActions;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SubmissionsRelationManager extends RelationManager
{
    use FilamentActions;

    protected static string $relationship = 'submissions';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (is_a($pageClass, ViewForm::class, true) || is_a($pageClass, EditForm::class, true))
            &&!$ownerRecord->is_template
            && parent::canViewForRecord($ownerRecord, $pageClass);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('resources/form_submission/strings.plural_label');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = (int) FormSubmissionResource::statusTotals($ownerRecord)->sum('total');

        return $count ? convertToPersian($count) : null;
    }

    public function table(Table $table): Table
    {
        $url = fn(FormSubmission $record): string => FormSubmissionResource::getUrl('view', ['record' => $record]);

        return $table
            ->modifyQueryUsing(fn(Builder $query) => FormSubmissionResource::listable($query)
                ->select(['id', 'form_id', 'revision_id', 'user_id', 'department_id', 'status', 'awaiting', 'report_date', 'submitted_at'])
                ->with('user:id,name'))
            ->columns([
                FormSubmissionTablePresenter::id(),
                FormSubmissionTablePresenter::reporter(),
                FormSubmissionTablePresenter::department(),
                FormSubmissionTablePresenter::status(),
                FormSubmissionTablePresenter::waiting(),
                FormSubmissionTablePresenter::reportDate(),
                FormSubmissionTablePresenter::submittedAt(),
            ])
            ->filters([
                FormSubmissionTablePresenter::statusFilter(),
                FormSubmissionTablePresenter::reportDateFilter(),
            ])
            ->headerActions([
                FormSubmissionTablePresenter::exportAction($this->getOwnerRecord())
                    ->fillForm(['form_id' => $this->getOwnerRecord()->getKey()])
                    ->hidden(!$this->getOwnerRecord()->live_id),
            ])
            ->recordUrl($url)
            ->recordActions([
                self::viewAction()->url($url),
            ], RecordActionsPosition::AfterCells)
            ->striped()
            ->emptyStateIcon('heroicon-o-bookmark')
            ->defaultSort('submitted_at', 'desc');
    }
}
