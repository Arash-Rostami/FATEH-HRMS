<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FormResource\Pages\CreateForm;
use App\Filament\Resources\FormResource\Pages\EditForm;
use App\Filament\Resources\FormResource\Pages\ListForms;
use App\Filament\Resources\FormResource\Pages\ViewForm;
use App\Filament\Resources\FormResource\RelationManagers\SubmissionsRelationManager;
use App\Filament\Resources\FormResource\Schemas\FormFormPresenter;
use App\Filament\Resources\FormResource\Schemas\FormInfolistPresenter;
use App\Filament\Resources\FormResource\Schemas\FormTablePresenter;
use App\Models\Form;
use App\Support\FormAccessPolicy;
use App\Traits\Filament\AuthorizesByPermission;
use App\Traits\Filament\FilamentActions;
use App\Traits\Filament\FilamentAdminGuide;
use App\Traits\Filament\FilamentFilters;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class FormResource extends Resource
{
    use FilamentAdminGuide, FilamentActions, FilamentFilters, AuthorizesByPermission {
        AuthorizesByPermission::permits as traitPermits;
    }

    protected static ?string $model = Form::class;
    protected static string|null|BackedEnum $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?int $navigationSort = 5;
    protected static ?string $recordTitleAttribute = 'title';

    protected static array $guide = [
        ['label' => 'بررسی', 'icon' => 'menu_book', 'view' => 'filament.resources.form.guide.overview'],
        ['label' => 'ساخت فرم', 'icon' => 'construction', 'view' => 'filament.resources.form.guide.builder'],
    ];

    protected static function permits(string $action, ?Model $record = null): bool
    {
        return FormAccessPolicy::isEligible()
            &&!($action === 'delete' && ($record?->live_id || $record?->awaiting))
            && static::traitPermits($action, $record);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->listedFor(Auth::user())->with(['live', 'user:id,name']);
    }

    public static function getGlobalSearchResultActions(Model $record): array
    {
        return [
            Action::make('edit')
                ->icon('heroicon-m-pencil')
                ->url(static::getUrl('edit', ['record' => $record]))
                ->visible(static::canEdit($record) && !$record->awaiting),
        ];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            __('resources/form/strings.fields.creator') => $record->user?->name ?? '-',
        ];
    }

    public static function getGlobalSearchResultUrl(Model $record): string
    {
        return static::getUrl('view', ['record' => $record]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('resources/form/strings.sections.basics'))
                ->icon('heroicon-o-clipboard-document-list')
                ->schema([
                    FormFormPresenter::title(),
                    FormFormPresenter::opensAt(),
                    FormFormPresenter::closesAt(),
                    FormFormPresenter::completionText(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(__('resources/form/strings.sections.fields'))
                ->icon('heroicon-o-queue-list')
                ->schema([
                    FormFormPresenter::fields(),
                ])
                ->columnSpanFull(),

            Section::make(__('resources/form/strings.sections.rules'))
                ->icon('heroicon-o-adjustments-horizontal')
                ->schema([
                    FormFormPresenter::uniqueBy(),
                    FormFormPresenter::seriesBy(),
                    FormFormPresenter::dateField(),
                    FormFormPresenter::lateDays(),
                    FormFormPresenter::perPage()->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            Section::make(__('resources/form/strings.sections.audience'))
                ->icon('heroicon-o-user-group')
                ->schema([
                    FormFormPresenter::audienceAll(),
                    FormFormPresenter::audienceUsers(),
                    FormFormPresenter::audienceDepartments(),
                    FormFormPresenter::approvers(),
                    FormFormPresenter::publishApprovers(),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()
                ->tabs([
                    Tab::make(__('resources/form/strings.sections.basics'))
                        ->icon('heroicon-o-clipboard-document-list')
                        ->schema([
                            Section::make()
                                ->extraAttributes(['class' => 'fi-infolist-panel'])
                                ->hiddenLabel()
                                ->schema([
                                    FormInfolistPresenter::title(),
                                    FormInfolistPresenter::status(),
                                    FormInfolistPresenter::version(),
                                    FormInfolistPresenter::link(),
                                    FormInfolistPresenter::opensAt(),
                                    FormInfolistPresenter::closesAt(),
                                    FormInfolistPresenter::blockers(),
                                    FormInfolistPresenter::divider(),
                                    FormInfolistPresenter::outline(),
                                    FormInfolistPresenter::rules(),
                                    FormInfolistPresenter::audience(),
                                    FormInfolistPresenter::approvers(),
                                    FormInfolistPresenter::publishApprovers(),
                                    FormInfolistPresenter::publishPending(),
                                    FormInfolistPresenter::publishReturn(),
                                    FormInfolistPresenter::completionText(),
                                    FormInfolistPresenter::divider(),
                                    FormInfolistPresenter::creator(),
                                    FormInfolistPresenter::createdAt(),
                                    FormInfolistPresenter::updatedAt(),
                                ])
                                ->columns(2)
                                ->columnSpanFull(),
                        ]),

                    Tab::make(__('resources/form/strings.sections.statistics'))
                        ->icon('heroicon-o-chart-bar')
                        ->visible(fn(Form $record): bool => !$record->is_template && FormSubmissionResource::canViewAny())
                        ->schema([
                            Section::make()
                                ->extraAttributes(['class' => 'fi-infolist-panel'])
                                ->hiddenLabel()
                                ->schema([
                                    FormInfolistPresenter::statusTotals(),
                                ])
                                ->columnSpanFull(),
                        ]),
                ])
                ->columnSpanFull()
                ->persistTabInQueryString()
                ->extraAttributes(['class' => 'fi-infolist-panel']),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                FormTablePresenter::title(),
                FormTablePresenter::statusBadge(),
                FormTablePresenter::changes(),
                FormTablePresenter::version(),
                FormTablePresenter::creator(),
                FormTablePresenter::createdAt(),
                FormTablePresenter::updatedAt(),
            ])
            ->filters([
                FormTablePresenter::templateFilter(),
                self::createdAtFilter(),
            ])
            ->recordActions([
                self::viewAction(),
                self::editAction()->hidden(fn(Form $record): bool => (bool) $record->awaiting),
                FormTablePresenter::copyAction()->iconButton()->tooltip(__('resources/form/strings.actions.copy')),
                self::deleteAction()->databaseTransaction(),
            ], RecordActionsPosition::AfterCells)
            ->striped()
            ->emptyStateIcon('heroicon-o-bookmark')
            ->emptyStateActions(self::guideEmptyStateActions())
            ->defaultSort('updated_at', 'desc');
    }

    public static function getModelLabel(): string
    {
        return __('resources/form/strings.label');
    }

    public static function getNavigationLabel(): string
    {
        return __('resources/form/strings.nav_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('resources/form/strings.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('resources/form/strings.nav_group');
    }

    public static function getRelations(): array
    {
        return [
            SubmissionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListForms::route('/'),
            'create' => CreateForm::route('/create'),
            'view' => ViewForm::route('/{record}'),
            'edit' => EditForm::route('/{record}/edit'),
        ];
    }
}
