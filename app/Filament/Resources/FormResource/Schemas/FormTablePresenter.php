<?php

namespace App\Filament\Resources\FormResource\Schemas;

use App\Filament\Resources\FormResource;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\ToggleIntakeAction;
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
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FormTablePresenter
{
    private const STATUS_COLORS = [
        'template' => 'info',
        'draft' => 'gray',
        'closed' => 'danger',
        'scheduled' => 'warning',
        'expired' => 'gray',
        'open' => 'success',
    ];

    public static function status(Form $record): string
    {
        return match (true) {
            $record->is_template => 'template',
            !$record->live_id => 'draft',
            (bool) $record->closed_at => 'closed',
            (bool) $record->opens_at?->isFuture() => 'scheduled',
            (bool) $record->closes_at?->isPast() => 'expired',
            default => 'open',
        };
    }

    public static function statusColor(string $status): string
    {
        return self::STATUS_COLORS[$status];
    }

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
            ->state(fn(Form $record): string => self::status($record))
            ->formatStateUsing(fn(string $state): string => __("resources/form/strings.statuses.{$state}"))
            ->badge()
            ->color(fn(string $state): string => self::statusColor($state));
    }

    public static function changes(): IconColumn
    {
        return IconColumn::make('changes')
            ->label(__('resources/form/strings.fields.changes'))
            ->state(fn(Form $record): ?bool => $record->live_id && $record->hasUnpublishedChanges() ? true : null)
            ->icon('heroicon-o-pencil-square')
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
            ->formatStateUsing(fn($state) => $state ? toJalali($state, 'Y/m/d') : '-')
            ->sortable()
            ->color('gray')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function updatedAt(): TextColumn
    {
        return TextColumn::make('updated_at')
            ->label(__('resources/form/strings.fields.updated_at'))
            ->formatStateUsing(fn($state) => $state ? toJalali($state, 'Y/m/d') : '-')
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
            ->modalDescription(__('resources/form/strings.actions.publish_description'))
            ->visible(fn(Form $record): bool => FormResource::canEdit($record) && !$record->is_template && $record->hasUnpublishedChanges())
            ->action(function (Form $record, $livewire): void {
                self::attempt(function () use ($record, $livewire) {
                    app(PublishFormAction::class)->execute($record, auth()->user(), $livewire->lockVersion);
                    $livewire->lockVersion = $record->lock_version;
                }, __('resources/form/strings.notifications.published'));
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
                self::attempt(
                    fn() => app(ToggleIntakeAction::class)->execute($record, auth()->user(), $open),
                    __('resources/form/strings.notifications.' . ($open ? 'opened' : 'closed')),
                );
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
            ->beforeReplicaSaved(fn(Form $replica) => $replica->forceFill([
                'root_id' => null,
                'version' => null,
                'live_id' => null,
                'opens_at' => null,
                'closes_at' => null,
                'closed_at' => null,
                'history' => [],
                'lock_version' => 0,
                'user_id' => auth()->id(),
                'is_template' => $template,
                'definition' => Arr::except($replica->definition ?? [], 'retired'),
            ]));
    }

    private static function attempt(Closure $operation, string $success): void
    {
        try {
            $operation();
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
