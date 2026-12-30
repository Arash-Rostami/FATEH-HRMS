<?php

namespace App\Filament\Resources\FormSubmissionResource\Schemas;

use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Department;
use App\Models\FormSubmission;
use App\Services\Form\AnswerEngine;
use App\Support\FormAccessPolicy;
use App\Traits\Filament\FilamentFormDivider;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;
use Illuminate\Support\Facades\Auth;

class FormSubmissionInfolistPresenter
{
    use FilamentFormDivider;

    public static function title(): TextEntry
    {
        return TextEntry::make('revision.title')
            ->label(__('resources/form_submission/strings.fields.form'))
            ->icon('heroicon-o-clipboard-document-list')
            ->columnSpanFull();
    }

    public static function reference(): TextEntry
    {
        return TextEntry::make('id')
            ->label(__('resources/form_submission/strings.fields.reference'))
            ->icon('heroicon-o-hashtag')
            ->formatStateUsing(fn($state) => convertToPersian($state))
            ->copyable();
    }

    public static function status(): TextEntry
    {
        return TextEntry::make('status')
            ->label(__('resources/form_submission/strings.fields.status'))
            ->icon('heroicon-o-signal')
            ->badge();
    }

    public static function reporter(): TextEntry
    {
        return TextEntry::make('user.name')
            ->label(__('resources/form_submission/strings.fields.reporter'))
            ->icon('heroicon-o-user')
            ->placeholder('-');
    }

    public static function department(): TextEntry
    {
        return TextEntry::make('department_id')
            ->label(__('resources/form_submission/strings.fields.department'))
            ->icon('heroicon-o-building-office-2')
            ->formatStateUsing(fn(string $state): string => Department::getCachedOptions()[$state] ?? $state)
            ->placeholder('-');
    }

    public static function reportDate(): TextEntry
    {
        return TextEntry::make('report_date')
            ->label(__('resources/form_submission/strings.fields.report_date'))
            ->icon('heroicon-o-calendar')
            ->formatStateUsing(fn(FormSubmission $record): string => toJalali($record->report_date, 'j F Y'))
            ->placeholder('-');
    }

    public static function submittedAt(): TextEntry
    {
        return self::dateTime('submitted_at');
    }

    public static function decidedAt(): TextEntry
    {
        return self::dateTime('decided_at');
    }

    public static function waiting(): TextEntry
    {
        return TextEntry::make('waiting')
            ->label(__('resources/form_submission/strings.fields.waiting'))
            ->icon('heroicon-o-clock')
            ->state(fn(FormSubmission $record): array => FormSubmissionTablePresenter::names($record->awaiting ?? []))
            ->badge()
            ->placeholder('-');
    }

    public static function vacant(): TextEntry
    {
        return TextEntry::make('vacant')
            ->label(__('resources/form_submission/strings.fields.vacant'))
            ->icon('heroicon-o-exclamation-triangle')
            ->state(fn(FormSubmission $record): array => FormSubmissionTablePresenter::names(FormAccessPolicy::vacantSeats($record)))
            ->badge()
            ->color('danger')
            ->visible(fn(FormSubmission $record): bool => FormAccessPolicy::vacantSeats($record) !== []);
    }

    public static function answers(): Grid
    {
        return Grid::make(2)
            ->schema(fn(FormSubmission $record): array => self::entries(self::items($record)))
            ->columnSpanFull();
    }

    public static function history(): TextEntry
    {
        return TextEntry::make('history_lines')
            ->label(__('resources/form_submission/strings.fields.history'))
            ->icon('heroicon-o-queue-list')
            ->state(fn(FormSubmission $record): array => array_map(
                fn(array $entry) => implode(' · ', array_filter([$entry['label'], $entry['name'], $entry['date'], $entry['note']])),
                FormPresenter::history($record->history ?? [], Auth::user()),
            ))
            ->listWithLineBreaks()
            ->bulleted()
            ->formatStateUsing(fn(string $state): string => nl2br(e($state)))
            ->html()
            ->placeholder('-')
            ->columnSpanFull();
    }

    private static function items(FormSubmission $record): array
    {
        $definition = $record->revision->definition;
        $answers = $record->answers ?? [];

        return FormPresenter::answers(
            $definition['fields'],
            $answers,
            app(AnswerEngine::class)->visibility($definition, $answers),
            FormPresenter::files($answers, $record->id),
        );
    }

    private static function entries(array $items): array
    {
        return array_map(self::entry(...), $items);
    }

    private static function entry(array $item): Component
    {
        $entry = TextEntry::make('answer_' . str_replace('.', '_', $item['spot']))
            ->label($item['label'])
            ->columnSpan($item['wide'] ? 'full' : 1);

        return match (true) {
            $item['type'] === 'heading' => $entry->hiddenLabel()->state($item['label'])->weight(FontWeight::Bold),
            $item['type'] === 'rows' => Grid::make(1)->columnSpanFull()->schema([
                $entry->state($item['rows'] ? null : '—')->placeholder(''),
                ...array_map(fn(array $row) => Grid::make(2)->schema(self::entries($row)), $item['rows']),
            ]),
            (bool) $item['files'] => $entry
                ->state(array_column($item['files'], 'url'))
                ->formatStateUsing(fn(string $state): string => array_column($item['files'], 'name', 'url')[$state] ?? $state)
                ->url(fn(string $state): string => $state)
                ->openUrlInNewTab()
                ->color('primary')
                ->listWithLineBreaks(),
            default => $entry->state($item['text'] ?? '—')->extraAttributes(['style' => 'white-space: pre-wrap;']),
        };
    }

    private static function dateTime(string $name): TextEntry
    {
        return TextEntry::make($name)
            ->label(__("resources/form_submission/strings.fields.{$name}"))
            ->icon('heroicon-o-clock')
            ->formatStateUsing(fn(FormSubmission $record): string => $record->adminDateLabel($name, '-'))
            ->extraAttributes(['dir' => 'ltr', 'style' => 'unicode-bidi: isolate;'])
            ->alignRight()
            ->iconPosition(IconPosition::After)
            ->color('gray')
            ->placeholder('-');
    }
}
