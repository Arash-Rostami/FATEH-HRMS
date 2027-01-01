<?php

namespace App\Filament\Resources\FormSubmissionResource\Schemas;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\AllowLateDateAction;
use App\Livewire\Dashboard\Form\Actions\ApproveSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\CancelSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\IssueFeedTokenAction;
use App\Livewire\Dashboard\Form\Actions\ReturnSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\RevokeFeedTokensAction;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Department;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\SubmissionProjection;
use App\Support\FormAccessPolicy;
use App\Traits\Filament\FilamentFilters;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class FormSubmissionTablePresenter
{
    use FilamentFilters;

    public static function id(): TextColumn
    {
        return TextColumn::make('id')
            ->label(__('resources/form_submission/strings.fields.reference'))
            ->formatStateUsing(fn($state) => convertToPersian($state))
            ->searchable()
            ->sortable()
            ->toggleable();
    }

    public static function title(): TextColumn
    {
        return TextColumn::make('revision.title')
            ->label(__('resources/form_submission/strings.fields.form'))
            ->limit(60)
            ->searchable()
            ->toggleable();
    }

    public static function reporter(): TextColumn
    {
        return TextColumn::make('user.name')
            ->label(__('resources/form_submission/strings.fields.reporter'))
            ->placeholder('-')
            ->searchable()
            ->sortable()
            ->toggleable();
    }

    public static function department(): TextColumn
    {
        return TextColumn::make('department_id')
            ->label(__('resources/form_submission/strings.fields.department'))
            ->formatStateUsing(fn(string $state): string => Department::getCachedOptions()[$state] ?? $state)
            ->placeholder('-')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function status(): TextColumn
    {
        return TextColumn::make('status')
            ->label(__('resources/form_submission/strings.fields.status'))
            ->badge()
            ->sortable()
            ->toggleable();
    }

    public static function waiting(): TextColumn
    {
        return TextColumn::make('waiting')
            ->label(__('resources/form_submission/strings.fields.waiting'))
            ->state(fn(FormSubmission $record): array => self::names($record->awaiting ?? []))
            ->listWithLineBreaks()
            ->limitList(2)
            ->placeholder('-')
            ->toggleable();
    }

    public static function reportDate(): TextColumn
    {
        return TextColumn::make('report_date')
            ->label(__('resources/form_submission/strings.fields.report_date'))
            ->formatStateUsing(fn(FormSubmission $record): string => toJalali($record->report_date, 'Y/m/d'))
            ->placeholder('-')
            ->sortable()
            ->toggleable();
    }

    public static function submittedAt(): TextColumn
    {
        return TextColumn::make('submitted_at')
            ->label(__('resources/form_submission/strings.fields.submitted_at'))
            ->formatStateUsing(fn(FormSubmission $record): string => $record->adminDateLabel('submitted_at', '-'))
            ->placeholder('-')
            ->sortable()
            ->color('gray')
            ->toggleable();
    }

    public static function formGroup(): Group
    {
        return Group::make('form_id')
            ->label(__('resources/form_submission/strings.fields.form'))
            ->getTitleFromRecordUsing(fn(FormSubmission $record): string => self::forms()[$record->form_id] ?? $record->revision->title)
            ->orderQueryUsing(fn(Builder $query) => $query->orderByDesc('form_id'))
            ->collapsible();
    }

    public static function statusFilter(): SelectFilter
    {
        return SelectFilter::make('status')
            ->label(__('resources/form_submission/strings.fields.status'))
            ->options(FormSubmissionStatus::class);
    }

    public static function formFilter(): SelectFilter
    {
        return SelectFilter::make('form_id')
            ->label(__('resources/form_submission/strings.fields.form'))
            ->searchable()
            ->options(fn(): array => self::forms());
    }

    public static function vacantSeatFilter(): Filter
    {
        return Filter::make('vacant_seat')
            ->label(__('resources/form_submission/strings.filters.vacant_seat'))
            ->toggle()
            ->query(fn(Builder $query) => $query->withVacantSeat());
    }

    public static function reportDateFilter(): Filter
    {
        return self::jalaliDateRangeFilter(
            'report_date', 'report_date',
            __('resources/form_submission/strings.fields.report_date'),
            __('resources/general/strings.filters.date_from'),
            __('resources/general/strings.filters.date_until'),
        );
    }

    public static function names(array $ids): array
    {
        $names = $ids ? User::getCachedAllOptions() : [];

        return array_values(array_map(fn(int $id) => $names[$id] ?? FormPresenter::DEPARTED, $ids));
    }

    public static function fillVacantAction(): Action
    {
        return self::decision(
            'fillVacant',
            fn(FormSubmission $record): bool => FormAccessPolicy::canManageResponses()
                && FormAccessPolicy::vacantSeats($record) !== []
                && FormAccessPolicy::canDecide($record),
            fn(FormSubmission $record, int $lockVersion, array $data, $livewire) => app(ApproveSubmissionAction::class)->execute($record, $lockVersion, Auth::user(), $livewire->vacant),
        )
            ->icon('heroicon-o-user-plus')
            ->color('success')
            ->mountUsing(function (FormSubmission $record, $livewire): void {
                $livewire->vacant = array_values(array_diff(FormAccessPolicy::clearableSeats($record, Auth::user()), [Auth::id()]));
            })
            ->modalDescription(fn(FormSubmission $record, $livewire): string => implode(' ', array_filter([
                __('resources/form_submission/strings.descriptions.fillVacant', [
                    'names' => implode('، ', self::names($livewire->vacant)),
                ]),
                in_array(Auth::id(), $record->awaiting ?? [], true) ? __('resources/form_submission/strings.descriptions.ownSeat') : null,
            ])));
    }

    public static function returnAction(): Action
    {
        return self::decision(
            'sendBack',
            fn(FormSubmission $record): bool => FormAccessPolicy::canReturn($record),
            fn(FormSubmission $record, int $lockVersion, array $data) => app(ReturnSubmissionAction::class)->execute($record, $data['reason'], $lockVersion, Auth::user()),
        )
            ->icon('heroicon-o-arrow-uturn-right')
            ->color('warning')
            ->schema([self::reason()]);
    }

    public static function reopenAction(): Action
    {
        return self::decision(
            'reopen',
            fn(FormSubmission $record): bool => FormAccessPolicy::canReopen($record),
            fn(FormSubmission $record, int $lockVersion, array $data) => app(ReturnSubmissionAction::class)->execute($record, $data['reason'], $lockVersion, Auth::user()),
        )
            ->icon('heroicon-o-lock-open')
            ->color('warning')
            ->schema([self::reason()]);
    }

    public static function cancelAction(): Action
    {
        return self::decision(
            'cancelReport',
            fn(FormSubmission $record): bool => FormAccessPolicy::canCancel($record),
            fn(FormSubmission $record, int $lockVersion, array $data) => app(CancelSubmissionAction::class)->execute($record, $data['reason'], $lockVersion, Auth::user()),
        )
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->schema([self::reason()]);
    }

    public static function allowLateDateAction(): Action
    {
        return Action::make('allowLateDate')
            ->label(__('resources/form_submission/strings.actions.allowLateDate'))
            ->icon('heroicon-o-calendar-days')
            ->color('gray')
            ->modalDescription(__('resources/form_submission/strings.descriptions.allowLateDate'))
            ->visible(fn(): bool => FormAccessPolicy::canManageResponses())
            ->schema([
                self::formSelect(),
                Select::make('person_id')
                    ->label(__('resources/form_submission/strings.fields.person'))
                    ->options(fn(): array => Arr::except(User::getCachedActiveOptions()->all(), [Auth::id()]))
                    ->searchable()
                    ->required(),
                DatePicker::make('date')
                    ->label(__('resources/form_submission/strings.fields.report_date'))
                    ->when(Auth::user()?->getPreference('persian_dates', true) ?? true, fn(DatePicker $picker) => $picker->jalali(), fn(DatePicker $picker) => $picker->native(false))
                    ->required(),
            ])
            ->action(function (array $data): void {
                self::attempt(function () use ($data): string {
                    app(AllowLateDateAction::class)->execute(Form::findOrFail($data['form_id']), (int) $data['person_id'], $data['date'], Auth::user());

                    return __('resources/form_submission/strings.notifications.late_date');
                });
            });
    }

    public static function exportAction(?Form $owner = null): Action
    {
        return self::dataAction('exportReports')
            ->icon('heroicon-o-arrow-down-tray')
            ->schema([
                self::formSelect()
                    ->live()
                    ->afterStateUpdated(fn(Set $set) => $set('table', null)),
                Select::make('table')
                    ->label(__('resources/form_submission/strings.fields.table'))
                    ->placeholder(__('resources/form_submission/strings.fields.main_table'))
                    ->options(function (Get $get) use ($owner): array {
                        $formId = (int) $get('form_id');
                        $root = $owner?->getKey() === $formId ? $owner : app(SubmissionProjection::class)->root($formId);

                        return $root ? app(SubmissionProjection::class)->tables($root) : [];
                    }),
            ])
            ->action(fn(array $data, $livewire) => $livewire->redirect(route('forms.export', ['form' => $data['form_id'], 'table' => $data['table'] ?? null])));
    }

    public static function issueFeedTokenAction(): Action
    {
        return self::dataAction('issueFeedToken')
            ->icon('heroicon-o-key')
            ->schema([self::formSelect()])
            ->action(function (array $data): void {
                $root = self::root($data['form_id']);
                $token = app(IssueFeedTokenAction::class)->execute($root, Auth::user());

                Notification::make()
                    ->title(__('resources/form_submission/strings.notifications.feed_token'))
                    ->body(e(route('forms.feed', $root->id)) . '<br>' . e($token))
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    public static function revokeFeedTokensAction(): Action
    {
        return self::dataAction('revokeFeedTokens')
            ->icon('heroicon-o-no-symbol')
            ->schema([self::formSelect()])
            ->action(function (array $data): void {
                $count = app(RevokeFeedTokensAction::class)->execute(self::root($data['form_id']), Auth::user());

                Notification::make()
                    ->title(__('resources/form_submission/strings.notifications.feed_revoked', ['count' => convertToPersian($count)]))
                    ->success()
                    ->send();
            });
    }

    private static function dataAction(string $name): Action
    {
        return Action::make($name)
            ->label(__("resources/form_submission/strings.actions.{$name}"))
            ->color('gray')
            ->modalDescription(__("resources/form_submission/strings.descriptions.{$name}"))
            ->visible(fn(): bool => FormAccessPolicy::canExport());
    }

    private static function formSelect(): Select
    {
        return Select::make('form_id')
            ->label(__('resources/form_submission/strings.fields.form'))
            ->options(fn(): array => self::forms())
            ->searchable()
            ->required();
    }

    private static function root(int|string $formId): Form
    {
        return app(SubmissionProjection::class)->root((int) $formId) ?? abort(404);
    }

    private static function decision(string $name, Closure $allowed, Closure $write): Action
    {
        return Action::make($name)
            ->label(__("resources/form_submission/strings.actions.{$name}"))
            ->requiresConfirmation()
            ->modalDescription(__("resources/form_submission/strings.descriptions.{$name}"))
            ->visible($allowed)
            ->action(function (FormSubmission $record, array $data, $livewire) use ($write): void {
                self::attempt(function () use ($record, $data, $livewire, $write): string {
                    $decided = $write($record, $livewire->lockVersion, $data, $livewire);
                    $livewire->lockVersion = $decided->lock_version;
                    $record->refresh();

                    return FormPresenter::decisionMessage($decided->status)[0];
                });
            });
    }

    private static function reason(): Textarea
    {
        return Textarea::make('reason')
            ->label(__('resources/form_submission/strings.fields.reason'))
            ->required()
            ->maxLength(1000);
    }

    private static function forms(): array
    {
        return once(fn(): array => Form::query()
            ->select('id')
            ->withLiveTitle()
            ->published()
            ->orderByDesc('id')
            ->get()
            ->pluck('title', 'id')
            ->all());
    }

    private static function attempt(Closure $operation): void
    {
        try {
            $message = $operation();
        } catch (ValidationException $e) {
            Notification::make()
                ->title(collect($e->errors())->flatten()->first())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()->title($message)->success()->send();
    }
}
