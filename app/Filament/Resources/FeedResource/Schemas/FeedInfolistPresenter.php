<?php

namespace App\Filament\Resources\FeedResource\Schemas;

use App\Enums\FeedCategory;
use App\Traits\Filament\FilamentFormDivider;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Enums\IconPosition;

class FeedInfolistPresenter
{
    use FilamentFormDivider;


    public static function category(): TextEntry
    {
        return TextEntry::make('category')
            ->label(__('resources/feed/strings.fields.category'))
            ->getStateUsing(fn($record) => FeedCategory::tryFrom($record->category))
            ->badge()
            ->placeholder('—');
    }

    public static function commentsCount(): TextEntry
    {
        return TextEntry::make('comments_count')
            ->label(__('resources/feed/strings.fields.comments_count'))
            ->getStateUsing(fn($record) => $record->comments_count ?? $record->comments()->count())
            ->badge()
            ->color('primary')
            ->icon('heroicon-o-chat-bubble-left');
    }

    public static function content(): TextEntry
    {
        return TextEntry::make('content')
            ->label(__('resources/feed/strings.fields.content'))
            ->html()
            ->extraAttributes(['dir' => 'auto', 'style' => 'unicode-bidi: isolate;'])
            ->columnSpanFull();
    }

    public static function createdAt(): TextEntry
    {
        return TextEntry::make('created_at')
            ->label(__('resources/feed/strings.fields.created_at'))
            ->formatStateUsing(fn($state) => $state ? toJalali($state, 'Y/m/d') : '—')
            ->extraAttributes(['dir' => 'ltr', 'style' => 'unicode-bidi: isolate;'])
            ->alignRight()
            ->iconPosition(IconPosition::After)
            ->color('gray')
            ->columnSpan(2)
            ->icon('heroicon-o-clock');
    }


    public static function lotteryWinners(): TextEntry
    {
        return TextEntry::make('lottery_winners')
            ->label(__('resources/feed/strings.lottery.winners'))
            ->getStateUsing(fn ($record): array => array_map(
                fn (array $winner): string => __('resources/feed/strings.lottery.winner_line', [
                    'name' => $winner['name'],
                    'at' => toJalali($winner['at'], 'Y/m/d H:i'),
                    'by' => $winner['by_name'],
                ]) . ($winner['absent_at'] ? ' ' . __('resources/feed/strings.lottery.absent') : ''),
                $record->lottery['winners'] ?? []
            ))
            ->listWithLineBreaks()
            ->placeholder('—')
            ->icon('heroicon-o-gift')
            ->columnSpanFull()
            ->visible(fn ($record) => (bool) $record->lotterySettings());
    }

    public static function mediaImages(): ImageEntry
    {
        return ImageEntry::make('media_images')
            ->label(__('resources/feed/strings.fields.media_images'))
            ->disk('public')
            ->imageHeight(120)
            ->extraAttributes(['class' => 'rounded-lg'])
            ->getStateUsing(fn($record) => $record->images)
            ->columnSpan(2);
    }

    public static function mediaVideosCount(): TextEntry
    {
        return TextEntry::make('media_videos_count')
            ->label(__('resources/feed/strings.fields.media_videos'))
            ->getStateUsing(fn($record): string => count($record->videos) > 0 ? __('resources/feed/strings.fields.video_count', ['count' => count($record->videos)]) : '—')
            ->icon(fn($state) => $state === '—' ? 'heroicon-o-video-camera-slash' : 'heroicon-o-film')
            ->color(fn($state) => $state === '—' ? 'gray' : 'primary')
            ->columnSpan(2)
            ->prefixAction(
                Action::make('preview')
                    ->tooltip('مشاهدهٔ ویدیو')
                    ->icon('heroicon-o-play-circle')
                    ->color('primary')
                    ->modalHeading('مشاهدهٔ ویدیو')
                    ->modalContent(fn($record) => view('filament.resources.feed.video-preview', ['videos' => $record->videos]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن')
                    ->visible(fn($record) => count($record->videos) > 0)
            );
    }

    public static function pollOptions(): RepeatableEntry
    {
        return RepeatableEntry::make('poll_options')
            ->label(__('resources/feed/strings.fields.poll_options'))
            ->getStateUsing(function ($record) {
                $results = $record->pollResults();
                $total = $results['total'];
                $counts = $results['counts'];

                return collect($record->pollChoices())->map(fn($v, $i) => [
                    'option' => sprintf(
                        '%s<span style="font-size:11px;font-weight:600;opacity:.6;margin-inline-start:.5rem">%d %s · %d%%</span>',
                        e($v),
                        $counts[$i] ?? 0,
                        __('resources/feed/strings.poll.vote_unit'),
                        $total > 0 ? (int) round(($counts[$i] ?? 0) / $total * 100) : 0
                    ),
                ])->values()->all();
            })
            ->schema([TextEntry::make('option')->hiddenLabel()->html()->extraAttributes(['dir' => 'auto', 'style' => 'unicode-bidi: isolate;'])->columnSpanFull()])
            ->visible(fn($record) => ($record->category?->value ?? $record->category) === FeedCategory::Poll->value)
            ->columnSpanFull();
    }

    public static function pollSettings(): TextEntry
    {
        return TextEntry::make('poll_settings')
            ->label(__('resources/feed/strings.fields.poll_settings'))
            ->badge()
            ->getStateUsing(function ($record) {
                $s = $record->pollSettings();

                return collect([
                    $s['mode'] === 'multiple'
                        ? __('resources/feed/strings.poll.mode_multiple')
                        : __('resources/feed/strings.poll.mode_single'),
                    $s['comments']
                        ? __('resources/feed/strings.poll.comments_on')
                        : __('resources/feed/strings.poll.comments_off'),
                    $s['reactions']
                        ? __('resources/feed/strings.poll.reactions_on')
                        : __('resources/feed/strings.poll.reactions_off'),
                ])->join(' · ');
            })
            ->icon('heroicon-o-adjustments-horizontal')
            ->color('info')
            ->columnSpanFull()
            ->visible(fn($record) => ($record->category?->value ?? $record->category) === FeedCategory::Poll->value);
    }

    public static function pollsTotal(): TextEntry
    {
        return TextEntry::make('polls_total')
            ->label(__('resources/feed/strings.poll.total_votes'))
            ->getStateUsing(fn($record) => $record->pollResults()['total'])
            ->badge()
            ->color('success')
            ->icon('heroicon-o-chart-bar')
            ->columnSpanFull()
            ->visible(fn($record) => ($record->category?->value ?? $record->category) === FeedCategory::Poll->value);
    }

    public static function reactionsCount(): TextEntry
    {
        return TextEntry::make('reactions_count')
            ->label(__('resources/feed/strings.fields.reactions_count'))
            ->getStateUsing(fn($record) => $record->reactions_count ?? $record->reactions()->count())
            ->badge()
            ->color('warning')
            ->icon('heroicon-o-face-smile');
    }

    public static function updatedAt(): TextEntry
    {
        return TextEntry::make('updated_at')
            ->label(__('resources/feed/strings.fields.updated_at'))
            ->formatStateUsing(fn($state) => $state ? toJalali($state, 'Y/m/d') : '—')
            ->extraAttributes(['dir' => 'ltr', 'style' => 'unicode-bidi: isolate;'])
            ->alignRight()
            ->iconPosition(IconPosition::After)
            ->color('gray')
            ->columnSpan(2)
            ->icon('heroicon-o-arrow-path');
    }

    public static function user(): TextEntry
    {
        return TextEntry::make('user.name')
            ->label(__('resources/feed/strings.fields.creator'))
            ->placeholder('—')
            ->icon('heroicon-o-user');
    }
}
