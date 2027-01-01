<?php

namespace App\Filament\Resources;

use App\Enums\FormSubmissionStatus;
use App\Filament\Resources\FormSubmissionResource\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissionResource\Pages\ViewFormSubmission;
use App\Filament\Resources\FormSubmissionResource\Schemas\FormSubmissionInfolistPresenter;
use App\Filament\Resources\FormSubmissionResource\Schemas\FormSubmissionTablePresenter;
use App\Models\FormSubmission;
use App\Support\FormAccessPolicy;
use App\Traits\Filament\AuthorizesByPermission;
use App\Traits\Filament\FilamentActions;
use App\Traits\Filament\FilamentAdminGuide;
use App\Traits\Filament\FilamentFilters;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class FormSubmissionResource extends Resource
{
    use FilamentAdminGuide, FilamentActions, FilamentFilters, AuthorizesByPermission {
        AuthorizesByPermission::permits as traitPermits;
    }

    protected static ?string $model = FormSubmission::class;
    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-inbox-stack';
    protected static ?int $navigationSort = 6;

    protected static array $guide = [
        ['label' => 'بررسی', 'icon' => 'menu_book', 'view' => 'filament.resources.form_submission.guide.overview'],
    ];

    public static function shouldRegisterNavigation(): bool
    {
        return !FormResource::canViewAny() && !tenantOffName(static::getSlug());
    }

    protected static function permits(string $action, ?Model $record = null): bool
    {
        return $action === 'view'
            && FormAccessPolicy::isEligible()
            && static::traitPermits($action, $record);
    }

    public static function getEloquentQuery(): Builder
    {
        return self::listable(parent::getEloquentQuery())->with('user:id,name');
    }

    public static function listable(Builder $query): Builder
    {
        return $query->when(!Auth::user()->isDeveloper(), fn(Builder $query) => $query
            ->whereNotNull('submitted_at')
            ->when(!FormAccessPolicy::canManageResponses(), fn(Builder $query) => $query->where(fn(Builder $query) => $query
                ->where('status', '!=', FormSubmissionStatus::Cancelled)
                ->orWhere('user_id', Auth::id()))));
    }

    public static function statusTotals(Model $form): Collection
    {
        $formId = $form->getKey();
        $viewer = Auth::id();

        return once(function () use ($formId, $viewer): Collection {
            return self::listable(FormSubmission::query()->where('form_id', $formId))
                ->toBase()
                ->selectRaw('status, submitted_at is null as unsent, count(*) as total')
                ->groupBy('status', 'unsent')
                ->get();
        });
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        return $record ? "{$record->revision->title} #" . convertToPersian($record->id) : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->extraAttributes(['class' => 'fi-infolist-panel'])
                ->hiddenLabel()
                ->schema([
                    FormSubmissionInfolistPresenter::title(),
                    FormSubmissionInfolistPresenter::reference(),
                    FormSubmissionInfolistPresenter::status(),
                    FormSubmissionInfolistPresenter::reporter(),
                    FormSubmissionInfolistPresenter::department(),
                    FormSubmissionInfolistPresenter::reportDate(),
                    FormSubmissionInfolistPresenter::submittedAt(),
                    FormSubmissionInfolistPresenter::decidedAt(),
                    FormSubmissionInfolistPresenter::waiting(),
                    FormSubmissionInfolistPresenter::vacant(),
                    FormSubmissionInfolistPresenter::divider(),
                    FormSubmissionInfolistPresenter::answers(),
                    FormSubmissionInfolistPresenter::divider(),
                    FormSubmissionInfolistPresenter::history(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query
                ->select(['id', 'form_id', 'revision_id', 'user_id', 'department_id', 'status', 'awaiting', 'report_date', 'submitted_at'])
                ->with('revision:id,title'))
            ->columns([
                FormSubmissionTablePresenter::id(),
                FormSubmissionTablePresenter::title(),
                FormSubmissionTablePresenter::reporter(),
                FormSubmissionTablePresenter::department(),
                FormSubmissionTablePresenter::status(),
                FormSubmissionTablePresenter::waiting(),
                FormSubmissionTablePresenter::reportDate(),
                FormSubmissionTablePresenter::submittedAt(),
            ])
            ->filters([
                FormSubmissionTablePresenter::statusFilter(),
                FormSubmissionTablePresenter::formFilter(),
                FormSubmissionTablePresenter::vacantSeatFilter(),
                FormSubmissionTablePresenter::reportDateFilter(),
            ])
            ->filtersFormColumns(2)
            ->groups([FormSubmissionTablePresenter::formGroup()])
            ->defaultGroup(FormSubmissionTablePresenter::formGroup())
            ->groupingDirectionSettingHidden()
            ->recordActions([
                self::viewAction(),
            ], RecordActionsPosition::AfterCells)
            ->striped()
            ->emptyStateIcon('heroicon-o-bookmark')
            ->emptyStateActions(self::guideEmptyStateActions())
            ->defaultSort('submitted_at', 'desc');
    }

    public static function getModelLabel(): string
    {
        return __('resources/form_submission/strings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('resources/form_submission/strings.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('resources/form_submission/strings.nav_group');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFormSubmissions::route('/'),
            'view' => ViewFormSubmission::route('/{record}'),
        ];
    }
}
