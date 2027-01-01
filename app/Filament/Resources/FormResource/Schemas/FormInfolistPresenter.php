<?php

namespace App\Filament\Resources\FormResource\Schemas;

use App\Enums\FormStatus;
use App\Enums\FormSubmissionStatus;
use App\Filament\Resources\FormResource\Schemas\Helper\FormOutline;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Department;
use App\Models\Form;
use App\Models\User;
use App\Services\Form\FieldCatalog;
use App\Traits\Filament\FilamentFormDivider;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Enums\IconPosition;

class FormInfolistPresenter
{
    use FilamentFormDivider;

    public static function title(): TextEntry
    {
        return TextEntry::make('title')
            ->label(__('resources/form/strings.fields.title'))
            ->columnSpanFull();
    }

    public static function status(): TextEntry
    {
        return TextEntry::make('status')
            ->label(__('resources/form/strings.fields.status'))
            ->icon('heroicon-o-signal')
            ->state(fn(Form $record): FormStatus => FormStatus::of($record))
            ->badge();
    }

    public static function version(): TextEntry
    {
        return TextEntry::make('version')
            ->label(__('resources/form/strings.fields.version'))
            ->icon('heroicon-o-hashtag')
            ->state(fn(Form $record): string => $record->live
                ? convertToPersian($record->live->version)
                : __('resources/form/strings.never_published'));
    }

    public static function link(): TextEntry
    {
        return TextEntry::make('link')
            ->label(__('resources/form/strings.fields.link'))
            ->icon('heroicon-o-link')
            ->state(fn(Form $record): string => route('forms', ['form' => $record->id]))
            ->copyable()
            ->extraAttributes(['dir' => 'ltr'])
            ->visible(fn(Form $record): bool => !$record->is_template)
            ->columnSpanFull();
    }

    public static function opensAt(): TextEntry
    {
        return self::dateTime('opens_at');
    }

    public static function closesAt(): TextEntry
    {
        return self::dateTime('closes_at');
    }

    public static function blockers(): TextEntry
    {
        return TextEntry::make('blockers')
            ->label(__('resources/form/strings.fields.blockers'))
            ->icon('heroicon-o-exclamation-triangle')
            ->state(fn(Form $record): array => once(fn() => app(FieldCatalog::class)->errors($record->definition, $record->settings ?? [], $record->live?->definition, empty($record->settings['approver_ids']) && empty($record->settings['publish_approver_ids']) ? null : User::getCachedActiveOptions()->keys()->all())))
            ->placeholder(__('resources/form/strings.no_blockers'))
            ->listWithLineBreaks()
            ->bulleted()
            ->color('danger')
            ->visible(fn(Form $record): bool => !$record->is_template)
            ->columnSpanFull();
    }

    public static function outline(): TextEntry
    {
        return TextEntry::make('outline')
            ->label(__('resources/form/strings.sections.outline'))
            ->state(fn(Form $record): array => FormOutline::lines($record->definition['fields'] ?? []))
            ->icon('heroicon-o-queue-list')
            ->placeholder('-')
            ->listWithLineBreaks()
            ->columnSpanFull();
    }

    public static function rules(): TextEntry
    {
        return TextEntry::make('rules')
            ->label(__('resources/form/strings.fields.rules'))
            ->state(fn(Form $record): array => FormOutline::rules($record))
            ->icon('heroicon-o-adjustments-horizontal')
            ->listWithLineBreaks()
            ->columnSpanFull();
    }

    public static function audience(): TextEntry
    {
        return TextEntry::make('audience_list')
            ->label(__('resources/form/strings.fields.audience'))
            ->icon('heroicon-o-user-group')
            ->state(function (Form $record): array {
                if (!empty($record->audience['all'])) return [__('resources/form/strings.everyone')];

                $departments = $record->audience['departments'] ?? [];
                $users = $record->audience['users'] ?? [];

                return [
                    ...($departments ? Department::getCachedOptions()->only($departments)->values()->all() : []),
                    ...($users ? User::getCachedAllOptions()->only($users)->values()->all() : []),
                ];
            })
            ->placeholder(__('resources/form/strings.nobody'))
            ->badge()
            ->columnSpanFull();
    }

    public static function approvers(): TextEntry
    {
        return TextEntry::make('approvers')
            ->label(__('resources/form/strings.fields.approvers'))
            ->icon('heroicon-o-check-badge')
            ->state(fn(Form $record): array => ($ids = $record->settings['approver_ids'] ?? []) ? User::getCachedAllOptions()->only($ids)->values()->all() : [])
            ->placeholder('-')
            ->badge()
            ->columnSpanFull();
    }

    public static function publishApprovers(): TextEntry
    {
        return TextEntry::make('publish_approvers')
            ->label(__('resources/form/strings.fields.publish_approvers'))
            ->icon('heroicon-o-shield-check')
            ->state(fn(Form $record): array => ($ids = $record->settings['publish_approver_ids'] ?? []) ? User::getCachedAllOptions()->only($ids)->values()->all() : [])
            ->placeholder('-')
            ->badge()
            ->columnSpanFull();
    }

    public static function publishPending(): TextEntry
    {
        return TextEntry::make('publish_pending')
            ->label(__('resources/form/strings.fields.publish_pending'))
            ->icon('heroicon-o-clock')
            ->state(fn(Form $record): array => User::getCachedAllOptions()->only($record->awaiting['left'] ?? [])->values()->all())
            ->badge()
            ->color('warning')
            ->visible(fn(Form $record): bool => (bool) $record->awaiting)
            ->columnSpanFull();
    }

    public static function publishReturn(): TextEntry
    {
        return TextEntry::make('publish_return')
            ->label(__('resources/form/strings.fields.publish_return'))
            ->icon('heroicon-o-arrow-uturn-right')
            ->state(fn(Form $record): ?string => self::returned($record))
            ->color('warning')
            ->visible(fn(Form $record): bool => self::returned($record) !== null)
            ->columnSpanFull();
    }

    public static function completionText(): TextEntry
    {
        return TextEntry::make('completion_text')
            ->label(__('resources/form/strings.fields.completion_text'))
            ->icon('heroicon-o-chat-bubble-left-right')
            ->state(fn(Form $record): ?string => $record->settings['completion_text'] ?? null)
            ->placeholder('-')
            ->extraAttributes(['style' => 'white-space: pre-wrap;'])
            ->columnSpanFull();
    }

    public static function statusTotals(): TextEntry
    {
        return TextEntry::make('status_totals')
            ->label(__('resources/form/strings.fields.status_totals'))
            ->icon('heroicon-o-chart-bar')
            ->state(function (Form $record): array {
                $totals = $record->submittedTotals();

                return collect(FormSubmissionStatus::cases())
                    ->reject(fn(FormSubmissionStatus $status) => $status === FormSubmissionStatus::Draft)
                    ->map(fn(FormSubmissionStatus $status) => $status->getLabel() . ': ' . convertToPersian($totals[$status->value] ?? 0))
                    ->prepend(__('resources/form/strings.submitted_total', ['count' => convertToPersian($totals->sum())]))
                    ->values()
                    ->all();
            })
            ->listWithLineBreaks()
            ->columnSpanFull();
    }

    public static function creator(): TextEntry
    {
        return TextEntry::make('user.name')
            ->label(__('resources/form/strings.fields.creator'))
            ->icon('heroicon-o-user')
            ->placeholder('—');
    }

    public static function createdAt(): TextEntry
    {
        return self::timestamp('created_at', 'heroicon-o-clock');
    }

    public static function updatedAt(): TextEntry
    {
        return self::timestamp('updated_at', 'heroicon-o-arrow-path');
    }

    private static function returned(Form $record): ?string
    {
        $last = collect($record->history)->last(fn(array $entry) => str_starts_with($entry['action'], 'publish'));

        return ($last['action'] ?? null) === 'publish_returned'
            ? (User::getCachedAllOptions()[$last['by']] ?? FormPresenter::DEPARTED) . ': ' . $last['note']
            : null;
    }

    private static function timestamp(string $name, string $icon): TextEntry
    {
        return TextEntry::make($name)
            ->label(__("resources/form/strings.fields.{$name}"))
            ->formatStateUsing(fn(Form $record): string => $record->adminDateLabel($name))
            ->extraAttributes(['dir' => 'ltr', 'style' => 'unicode-bidi: isolate;'])
            ->alignRight()
            ->iconPosition(IconPosition::After)
            ->color('gray')
            ->icon($icon);
    }

    private static function dateTime(string $name): TextEntry
    {
        return TextEntry::make($name)
            ->label(__("resources/form/strings.fields.{$name}"))
            ->formatStateUsing(fn(Form $record): string => $record->adminDateLabel($name, '-'))
            ->extraAttributes(['dir' => 'ltr', 'style' => 'unicode-bidi: isolate;'])
            ->alignRight()
            ->iconPosition(IconPosition::After)
            ->icon('heroicon-o-clock')
            ->color('gray')
            ->placeholder('-');
    }
}
