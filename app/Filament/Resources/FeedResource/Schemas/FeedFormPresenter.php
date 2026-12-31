<?php

namespace App\Filament\Resources\FeedResource\Schemas;

use App\Enums\FeedCategory;
use App\Models\Feed;
use App\Models\User;
use App\Rules\LotteryPoolKeepsPollSecret;
use App\Rules\LotteryRunnersInAudience;
use App\Support\FileNamer;
use App\Support\LotteryAccessPolicy;
use App\Traits\Filament\FilamentFormDivider;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\TextColor;
use Filament\Forms\Components\RichEditor\ToolbarButtonGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class FeedFormPresenter
{
    use FilamentFormDivider;

    public static function category(): Select
    {
        return Select::make('category')
            ->label(__('resources/feed/strings.fields.category'))
            ->options(FeedCategory::class)
            ->disabled(self::pollLocked(...))
            ->required()
            ->helperText(__('resources/feed/strings.hints.category'));
    }

    public static function content(): RichEditor
    {
        return RichEditor::make('content')
            ->label(__('resources/feed/strings.fields.content'))
            ->required()
            ->maxLength(10000)
            ->columnSpanFull()
            ->placeholder(__('resources/feed/strings.placeholders.content'))
            ->helperText(__('resources/feed/strings.helper_text.content'))
            ->textColors([
                'primary' => TextColor::make('Primary', '#1D4ED8', darkColor: '#60a5fa'),
                'success' => TextColor::make('Success', '#15803D', darkColor: '#4ade80'),
                'warning' => TextColor::make('Warning', '#B45309', darkColor: '#fbbf24'),
                'danger' => TextColor::make('Danger', '#B91C1C', darkColor: '#f87171'),
                ...TextColor::getDefaults(),
            ])
            ->extraInputAttributes(['class' => 'fi-prose', 'style' => 'min-height: 240px;'])
            ->customTextColors()
            ->toolbarButtons([
                ['textColor', 'bold', 'italic', 'underline', 'strike', 'code', 'clearFormatting'],
                [ToolbarButtonGroup::make('Headings', ['paragraph', 'h2', 'h3', 'h4'])
                    ->icon('fi-o-heading')
                    ->textualButtons()],
                [ToolbarButtonGroup::make('Alignment', ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'])],
                ['blockquote', 'bulletList', 'orderedList'],
                ['highlight', 'link'],
                ['undo', 'redo'],
            ])
            ->floatingToolbars([
                'paragraph' => ['textColor', 'bold', 'italic', 'underline', 'strike', 'link', 'highlight'],
                'heading' => ['h2', 'h3', 'alignStart', 'alignCenter', 'alignEnd'],
            ]);
    }

    public static function pollLocked(?Feed $record): bool
    {
        return $record && !LotteryAccessPolicy::canEditSettings($record);
    }

    public static function lottery(): Grid
    {
        $frozen = fn (?Feed $record): bool => $record && !LotteryAccessPolicy::canEditSettings($record);
        $on = fn (Get $get): bool => $get('lottery_enabled') && ($get('category')?->value ?? $get('category')) === FeedCategory::Poll->value;

        return Grid::make(2)
            ->schema([
                self::divider()->key('lotteryDivider'),
                Toggle::make('lottery_enabled')
                    ->label(__('resources/feed/strings.lottery.enabled'))
                    ->helperText(__('resources/feed/strings.lottery.enabled_hint'))
                    ->disabled($frozen)
                    ->live(),
                Toggle::make('lottery_calendar')
                    ->label(__('resources/feed/strings.lottery.calendar'))
                    ->helperText(__('resources/feed/strings.lottery.calendar_hint'))
                    ->visible($on),
                Select::make('lottery_pool')
                    ->label(__('resources/feed/strings.lottery.pool'))
                    ->hintIcon('heroicon-o-question-mark-circle', __('resources/feed/strings.lottery.pool_hint'))
                    ->multiple()
                    ->options(fn (Get $get): array => ['all' => __('resources/feed/strings.lottery.pool_all')] + collect($get('poll_options'))->pluck('option')->filter()->values()->all())
                    ->default(['all'])
                    ->required($on)
                    ->rule(fn (Get $get) => new LotteryPoolKeepsPollSecret((bool) $get('poll_secret_enabled'), $get('poll_secret_until'), $get('lottery_closes_at')))
                    ->disabled($frozen)
                    ->visible($on),
                Select::make('lottery_runners')
                    ->label(__('resources/feed/strings.lottery.runners'))
                    ->hintIcon('heroicon-o-question-mark-circle', __('resources/feed/strings.lottery.runners_hint'))
                    ->multiple()
                    ->options(fn (Get $get): array => User::query()->visibleOnBoardOr($get('lottery_runners'))->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required($on)
                    ->rule(fn (Get $get) => new LotteryRunnersInAudience(Arr::wrap($get('departments'))))
                    ->visible($on),
                DateTimePicker::make('lottery_closes_at')
                    ->label(__('resources/feed/strings.lottery.closes_at'))
                    ->hintIcon('heroicon-o-question-mark-circle', __('resources/feed/strings.lottery.closes_at_hint'))
                    ->when(auth()->user()?->getPreference('persian_dates', true) ?? true, fn (DateTimePicker $picker) => $picker->jalali(), fn (DateTimePicker $picker) => $picker->native(false))
                    ->seconds(false)
                    ->required($on)
                    ->after('now')
                    ->disabled($frozen)
                    ->validatedWhenNotDehydrated(false)
                    ->visible($on),
                TextInput::make('lottery_planned')
                    ->label(__('resources/feed/strings.lottery.planned'))
                    ->hintIcon('heroicon-o-question-mark-circle', __('resources/feed/strings.lottery.planned_hint'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(100)
                    ->disabled($frozen)
                    ->visible($on),
                TextInput::make('lottery_prize')
                    ->label(__('resources/feed/strings.lottery.prize'))
                    ->maxLength(150)
                    ->visible($on)
                    ->columnSpanFull(),
            ])
            ->visibleJs('$get(\'category\') === \'Poll\'')
            ->visible(fn (): bool => !tenantOff('feed:lottery'))
            ->columnSpanFull();
    }

    public static function packLottery(array $data, ?Feed $record = null): array
    {
        $keys = ['lottery_enabled', 'lottery_pool', 'lottery_closes_at', 'lottery_planned', 'lottery_prize', 'lottery_runners', 'lottery_calendar'];
        $input = Arr::only($data, $keys);
        $data = Arr::except($data, $keys);

        $locked = self::pollLocked($record);

        if ($locked) {
            $data['category'] = $record->category;
            $data['poll_options'] = $record->poll_options;
            $data['poll_secret'] = $record->poll_secret;
        }

        if (tenantOff('feed:lottery')) return $data;

        $runners = array_map('intval', Arr::wrap($input['lottery_runners'] ?? []));
        $prize = $input['lottery_prize'] ?? null;

        if ($locked) {
            $data['lottery'] = [...$record->lottery, 'prize' => array_key_exists('lottery_prize', $input) ? $prize : ($record->lottery['prize'] ?? null), 'runners' => $runners ?: $record->lottery['runners'], 'calendar' => (bool) ($input['lottery_calendar'] ?? $record->lottery['calendar'] ?? false)];

            return $data;
        }

        $category = $data['category'] ?? null;
        $selected = Arr::wrap($input['lottery_pool'] ?? []);
        $pool = in_array('all', $selected, true) ? [] : array_map('intval', $selected);

        $data['lottery'] = empty($input['lottery_enabled']) || ($category instanceof FeedCategory ? $category->value : $category) !== FeedCategory::Poll->value
            ? null
            : [
                ...($record?->lottery ?? []),
                'pool' => $pool ?: null,
                'closes_at' => Carbon::parse($input['lottery_closes_at'])->toDateTimeString(),
                'planned' => ($input['lottery_planned'] ?? null) ? (int) $input['lottery_planned'] : null,
                'prize' => $prize,
                'runners' => $runners,
                'calendar' => !empty($input['lottery_calendar']),
            ];

        return $data;
    }

    public static function unpackLottery(array $data): array
    {
        $lottery = $data['lottery'] ?? null;

        return [
            ...Arr::except($data, 'lottery'),
            'lottery_enabled' => (bool) $lottery,
            'lottery_pool' => ($lottery['pool'] ?? null) ?: ['all'],
            'lottery_closes_at' => $lottery['closes_at'] ?? null,
            'lottery_planned' => $lottery['planned'] ?? null,
            'lottery_prize' => $lottery['prize'] ?? null,
            'lottery_runners' => $lottery['runners'] ?? [],
            'lottery_calendar' => (bool) ($lottery['calendar'] ?? false),
        ];
    }

    public static function mediaImages(): FileUpload
    {
        return FileUpload::make('media_images')
            ->label(__('resources/feed/strings.fields.media_images'))
            ->multiple()
            ->disk('public')
            ->directory('feed/image')
            ->maxSize(config('uploads.image'))
            ->maxFiles(config('uploads.max_files.feed_images'))
            ->previewable()
            ->downloadable()
            ->openable()
            ->acceptedFileTypes(['image/*'])
            ->imageEditor()
            ->getUploadedFileNameForStorageUsing(
                fn(TemporaryUploadedFile $file): string => FileNamer::stored('feed', $file)
            )
            ->image()
            ->imagePreviewHeight('80')
            ->panelLayout('grid')
            ->reorderable()
            ->columnSpanFull()
            ->helperText(__('resources/feed/strings.hints.media_images', [
                'img' => convertToPersian((string) config('uploads.max_files.feed_images')),
                'mb' => convertToPersian((string) intdiv((int) config('uploads.image'), 1024)),
            ]));
    }

    public static function mediaVideos(): FileUpload
    {
        return FileUpload::make('media_videos')
            ->label(__('resources/feed/strings.fields.media_videos'))
            ->disk('public')
            ->directory('feed/video')
            ->previewable()
            ->downloadable()
            ->openable()
            ->maxSize(config('uploads.video'))
            ->maxFiles(config('uploads.max_files.feed_videos'))
            ->acceptedFileTypes([
                'video/mp4',
                'video/mpeg',
                'video/ogg',
                'video/webm',
                'video/quicktime',
                'video/x-msvideo',
                'video/x-flv',
            ])
            ->getUploadedFileNameForStorageUsing(
                fn(TemporaryUploadedFile $file): string => FileNamer::stored('feed', $file)
            )
            ->columnSpanFull()
            ->reorderable()
            ->helperText(__('resources/feed/strings.hints.media_videos', ['mb' => convertToPersian((string) intdiv((int) config('uploads.video'), 1024))]));
    }

    public static function mergeMediaPaths(array $data): array
    {
        $images = Arr::wrap($data['media_images'] ?? []);
        $videos = Arr::wrap($data['media_videos'] ?? []);

        $data['media_paths'] = array_values(array_merge($images, $videos));

        unset($data['media_images'], $data['media_videos']);

        return $data;
    }

    public static function packPollSettings(array $data): array
    {
        $category = $data['category'] ?? null;
        $categoryValue = $category instanceof FeedCategory ? $category->value : $category;

        if ($categoryValue !== FeedCategory::Poll->value) {
            $data['poll_options'] = null;
            $data['poll_secret'] = null;

            unset($data['poll_mode'], $data['poll_comments_enabled'], $data['poll_reactions_enabled'], $data['poll_secret_enabled'], $data['poll_secret_until']);

            return $data;
        }

        $mode = ($data['poll_mode'] ?? 'single') === 'multiple' ? 'multiple' : 'single';
        $comments = !empty($data['poll_comments_enabled']) ? '1' : '0';
        $reactions = !empty($data['poll_reactions_enabled']) ? '1' : '0';
        $choices = array_values(Arr::wrap($data['poll_options'] ?? []));

        $data['poll_options'] = array_merge([$mode, $comments, $reactions], $choices);
        $data['poll_secret'] = !empty($data['poll_secret_enabled'])
            ? ['until' => !empty($data['poll_secret_until']) ? Carbon::parse($data['poll_secret_until'])->toDateTimeString() : null]
            : null;

        unset($data['poll_mode'], $data['poll_comments_enabled'], $data['poll_reactions_enabled'], $data['poll_secret_enabled'], $data['poll_secret_until']);

        return $data;
    }

    public static function unpackPollSettings(array $data): array
    {
        $options = $data['poll_options'] ?? [];

        $extracted = Feed::extractPollSettings(is_array($options) ? $options : []);

        $data['poll_mode'] = $extracted['mode'];
        $data['poll_comments_enabled'] = $extracted['comments'];
        $data['poll_reactions_enabled'] = $extracted['reactions'];
        $data['poll_options'] = $extracted['choices'];

        $secret = $data['poll_secret'] ?? null;
        $data['poll_secret_enabled'] = $secret !== null;
        $data['poll_secret_until'] = is_array($secret) ? ($secret['until'] ?? null) : null;
        unset($data['poll_secret']);

        return $data;
    }

    public static function pollSettings(): Grid
    {
        return Grid::make(3)
            ->schema([
                Select::make('poll_mode')
                    ->label(__('resources/feed/strings.fields.poll_mode'))
                    ->options([
                        'single'   => __('resources/feed/strings.poll.mode_single'),
                        'multiple' => __('resources/feed/strings.poll.mode_multiple'),
                    ])
                    ->default('single')
                    ->required(fn (Get $get) => ($get('category')?->value ?? $get('category')) === FeedCategory::Poll->value)
                    ->selectablePlaceholder(false)
                    ->helperText(__('resources/feed/strings.hints.poll_mode')),

                Toggle::make('poll_comments_enabled')
                    ->label(__('resources/feed/strings.fields.poll_comments_enabled'))
                    ->default(true)
                    ->helperText(__('resources/feed/strings.hints.poll_comments_enabled')),

                Toggle::make('poll_reactions_enabled')
                    ->label(__('resources/feed/strings.fields.poll_reactions_enabled'))
                    ->default(true)
                    ->helperText(__('resources/feed/strings.hints.poll_reactions_enabled')),

                Toggle::make('poll_secret_enabled')
                    ->label(__('resources/feed/strings.fields.poll_secret_enabled'))
                    ->helperText(__('resources/feed/strings.hints.poll_secret_enabled'))
                    ->default(false)
                    ->live()
                    ->disabled(self::pollLocked(...))
                    ->columnSpanFull(),

                DateTimePicker::make('poll_secret_until')
                    ->label(__('resources/feed/strings.fields.poll_secret_until'))
                    ->hintIcon('heroicon-o-question-mark-circle', __('resources/feed/strings.hints.poll_secret_until'))
                    ->when(auth()->user()?->getPreference('persian_dates', true) ?? true, fn (DateTimePicker $picker) => $picker->jalali(), fn (DateTimePicker $picker) => $picker->native(false))
                    ->seconds(false)
                    ->nullable()
                    ->visible(fn (Get $get): bool => (bool) $get('poll_secret_enabled'))
                    ->disabled(self::pollLocked(...))
                    ->validatedWhenNotDehydrated(false)
                    ->columnSpanFull(),
            ])
            ->visibleJs('$get(\'category\') === \'Poll\'')
            ->dehydrated(fn($get) => ($get('category')?->value ?? $get('category')) === FeedCategory::Poll->value)
            ->validatedWhenNotDehydrated(false)
            ->disabled(self::pollLocked(...))
            ->columnSpanFull();
    }

    public static function pollOptions(): Repeater
    {
        return Repeater::make('poll_options')
            ->label(__('resources/feed/strings.fields.poll_options'))
            ->schema([
                TextInput::make('option')
                    ->label(__('resources/feed/strings.fields.poll_option'))
                    ->placeholder('✎')
                    ->required(fn (Get $get) => ($get('../../category')?->value ?? $get('../../category')) === FeedCategory::Poll->value)
                    ->live(onBlur: true, condition: fn (Get $get): bool => (bool) $get('../../lottery_enabled'))
                    ->maxLength(200),
            ])
            ->afterStateHydrated(function (Repeater $component, $state) {
                if (blank($state) || !is_array($state)) return $component->state([]);

                $firstItem = reset($state);
                if (is_string($firstItem)) {
                    $mapped = collect($state)
                        ->filter()
                        ->map(fn($value) => ['option' => $value])
                        ->values()
                        ->all();

                    return $component->state($mapped);
                }

                return $component->state($state);
            })
            ->dehydrateStateUsing(fn($state) => collect($state)->pluck('option')->filter()->values()->all())
            ->itemLabel(fn(array $state): ?string => $state['option'] ?? null)
            ->minItems(fn($get) => ($get('category')?->value ?? $get('category')) === FeedCategory::Poll->value ? 2 : 0)
            ->maxItems(10)
            ->deleteAction(fn (Action $action): Action => $action->after(self::forgetPoolSelection(...)))
            ->reorderAction(fn (Action $action): Action => $action->after(self::forgetPoolSelection(...)))
            ->disabled(self::pollLocked(...))
            ->addActionLabel(__('resources/feed/strings.actions.add_poll_option'))
            ->visibleJs('$get(\'category\') === \'Poll\'')
            ->dehydrated(fn($get) => ($get('category')?->value ?? $get('category')) === FeedCategory::Poll->value)
            ->validatedWhenNotDehydrated(false)
            ->columnSpanFull()
            ->helperText(__('resources/feed/strings.hints.poll_options'));
    }

    private static function forgetPoolSelection(Get $get, Set $set): void
    {
        $selected = Arr::wrap($get('lottery_pool'));

        if (!$get('lottery_enabled') || !$selected || in_array('all', $selected, true)) return;

        $set('lottery_pool', []);

        Notification::make()
            ->title(__('resources/feed/strings.lottery.pool_cleared'))
            ->warning()
            ->send();
    }

    public static function splitMediaPaths(array $data): array
    {
        $paths = $data['media_paths'] ?? [];

        [$images, $videos] = collect($paths)->partition(function ($p) {
            return in_array(strtolower(pathinfo($p, PATHINFO_EXTENSION)), Feed::IMAGE_EXTENSIONS);
        });

        $data['media_images'] = $images->values()->all();
        $data['media_videos'] = $videos->first();

        return $data;
    }

    public static function userId(): Select
    {
        return Select::make('user_id')
            ->label(__('resources/feed/strings.fields.creator'))
            ->relationship('user', 'name', fn($query, $get) => $query->visibleOnBoardOr($get('user_id')))
            ->default(auth()->id())
            ->disabledOn('edit')
            ->searchable()
            ->preload()
            ->required()
            ->helperText(__('resources/feed/strings.hints.user_id'));
    }
}
