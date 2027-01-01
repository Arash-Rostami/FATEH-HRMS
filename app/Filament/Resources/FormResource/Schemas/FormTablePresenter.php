<?php

namespace App\Filament\Resources\FormResource\Schemas;

use App\Enums\FormStatus;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormResource\Schemas\Helper\FormPacker;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\ToggleIntakeAction;
use App\Livewire\Dashboard\Form\Actions\WithdrawPublishAction;
use App\Models\Form;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ReplicateAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FormTablePresenter
{
    public static function title(): TextColumn
    {
        return TextColumn::make('title')
            ->label(__('resources/form/strings.fields.title'))
            ->limit(60)
            ->searchable()
            ->sortable()
            ->toggleable();
    }

    public static function statusBadge(): TextColumn
    {
        return TextColumn::make('status')
            ->label(__('resources/form/strings.fields.status'))
            ->state(fn(Form $record): FormStatus => FormStatus::of($record))
            ->badge();
    }

    public static function changes(): IconColumn
    {
        return IconColumn::make('changes')
            ->label(__('resources/form/strings.fields.changes'))
            ->state(fn(Form $record): ?string => match (true) {
                (bool) $record->awaiting => FormStatus::Waiting->value,
                $record->live_id && $record->hasUnpublishedChanges() => 'changed',
                default => null,
            })
            ->icon(fn(string $state): string => $state === FormStatus::Waiting->value ? 'heroicon-o-clock' : 'heroicon-o-pencil-square')
            ->tooltip(fn(?string $state): ?string => $state === FormStatus::Waiting->value ? FormStatus::Waiting->getLabel() : null)
            ->color('warning')
            ->toggleable();
    }

    public static function version(): TextColumn
    {
        return TextColumn::make('live.version')
            ->label(__('resources/form/strings.fields.version'))
            ->formatStateUsing(fn($state) => convertToPersian($state))
            ->placeholder('-')
            ->toggleable();
    }

    public static function creator(): TextColumn
    {
        return TextColumn::make('user.name')
            ->label(__('resources/form/strings.fields.creator'))
            ->placeholder('-')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function createdAt(): TextColumn
    {
        return TextColumn::make('created_at')
            ->label(__('resources/form/strings.fields.created_at'))
            ->formatStateUsing(fn(Form $record): string => $record->createdLabel('-'))
            ->sortable()
            ->color('gray')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function updatedAt(): TextColumn
    {
        return TextColumn::make('updated_at')
            ->label(__('resources/form/strings.fields.updated_at'))
            ->formatStateUsing(fn(Form $record): string => $record->updatedLabel('-'))
            ->sortable()
            ->color('gray')
            ->toggleable(isToggledHiddenByDefault: false);
    }

    public static function templateFilter(): TernaryFilter
    {
        return TernaryFilter::make('is_template')
            ->label(__('resources/form/strings.filters.templates'))
            ->placeholder(__('resources/form/strings.filters.all'))
            ->trueLabel(__('resources/form/strings.filters.only_templates'))
            ->falseLabel(__('resources/form/strings.filters.without_templates'))
            ->default(false)
            ->queries(
                true: fn(Builder $q) => $q->where('is_template', true),
                false: fn(Builder $q) => $q->where('is_template', false),
                blank: fn(Builder $q) => $q,
            );
    }

    public static function publishAction(): Action
    {
        return Action::make('publish')
            ->label(__('resources/form/strings.actions.publish'))
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(fn(Form $record): string => __('resources/form/strings.actions.' . (empty($record->settings['publish_approver_ids']) ? 'publish_description' : 'publish_request_description')))
            ->visible(fn(Form $record): bool => FormResource::canEdit($record) && !$record->is_template && !$record->awaiting && $record->hasUnpublishedChanges())
            ->action(function (Form $record, $livewire): void {
                abort_unless(FormResource::canEdit($record), 403);

                self::attempt(function () use ($record, $livewire): string {
                    $revision = app(PublishFormAction::class)->execute($record, auth()->user(), $livewire->lockVersion);
                    $livewire->lockVersion = $record->lock_version;

                    return __('resources/form/strings.notifications.' . ($revision ? 'published' : 'publish_requested'));
                });
            });
    }

    public static function withdrawAction(): Action
    {
        return Action::make('withdrawPublish')
            ->label(__('resources/form/strings.actions.withdraw'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription(__('resources/form/strings.actions.withdraw_description'))
            ->visible(fn(Form $record): bool => FormResource::canEdit($record) && (bool) $record->awaiting)
            ->action(function (Form $record, $livewire): void {
                abort_unless(FormResource::canEdit($record), 403);

                self::attempt(function () use ($record, $livewire): string {
                    app(WithdrawPublishAction::class)->execute($record, auth()->user(), $livewire->lockVersion);
                    $livewire->lockVersion = $record->lock_version;

                    return __('resources/form/strings.notifications.withdrawn');
                });
            });
    }

    public static function closeAction(): Action
    {
        return self::intakeAction('close', false)
            ->icon('heroicon-o-lock-closed')
            ->color('danger');
    }

    public static function openAction(): Action
    {
        return self::intakeAction('open', true)
            ->icon('heroicon-o-lock-open')
            ->color('success');
    }

    private static function intakeAction(string $name, bool $open): Action
    {
        return Action::make("{$name}Intake")
            ->label(__("resources/form/strings.actions.{$name}"))
            ->requiresConfirmation()
            ->visible(fn(Form $record): bool => FormResource::canEdit($record) && !$record->is_template && $record->live_id && (bool) $record->closed_at === $open)
            ->action(function (Form $record) use ($open): void {
                abort_unless(FormResource::canEdit($record), 403);

                self::attempt(function () use ($record, $open): string {
                    app(ToggleIntakeAction::class)->execute($record, auth()->user(), $open);

                    return __('resources/form/strings.notifications.' . ($open ? 'opened' : 'closed'));
                });
            });
    }

    public static function copyAction(): ReplicateAction
    {
        return self::replicaAction('copy', __('resources/form/strings.actions.copy'), false)
            ->icon('heroicon-o-square-2-stack')
            ->successNotificationTitle(__('resources/form/strings.notifications.copied'));
    }

    public static function saveTemplateAction(): ReplicateAction
    {
        return self::replicaAction('saveTemplate', __('resources/form/strings.actions.save_template'), true)
            ->icon('heroicon-o-bookmark-square')
            ->successNotificationTitle(__('resources/form/strings.notifications.template_saved'))
            ->visible(fn(Form $record): bool => !$record->is_template);
    }

    private static function replicaAction(string $name, string $label, bool $template): ReplicateAction
    {
        return ReplicateAction::make($name)
            ->label($label)
            ->modalHeading($label)
            ->modalSubmitActionLabel($label)
            ->color('gray')
            ->requiresConfirmation()
            ->beforeReplicaSaved(fn(Form $replica) => FormPacker::resetReplica($replica, $template));
    }

    private static function attempt(Closure $operation): void
    {
        try {
            $success = $operation();
        } catch (ValidationException $e) {
            Notification::make()
                ->title(__('resources/form/strings.notifications.publish_failed'))
                ->body(collect($e->errors())->flatten()->map(fn(string $error) => e($error))->implode('<br>'))
                ->danger()
                ->persistent()
                ->send();

            return;
        } catch (QueryException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title($success)->success()->send();
    }
}
