<?php

namespace App\Models;

use App\Enums\FeedCategory;
use App\Models\Concerns\HasAudience;
use App\Models\Concerns\HasDailyQuota;
use App\Models\Concerns\HasLottery;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\HasModelCache;
use App\Models\Concerns\HasNotifyEvents;
use App\Models\Concerns\HasNudgeTracking;
use App\Models\Concerns\HasPublicAssetUrl;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasFeedHooks;
use App\Services\ContentSanitizerService;
use App\Traits\CleansAttachedFiles;
use BackedEnum;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feed extends Model
{
    use HasModelCache,
        HasFactory,
        HasMenuState,
        HasNudgeTracking,
        HasPublicAssetUrl,
        CleansAttachedFiles,
        HasAudience,
        HasDailyQuota,
        HasNotifyEvents,
        HasUser,
        HasLottery,
        HasFeedHooks;

    public const NUDGE_KEY = 'feeds:nudge';
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    public const VIDEO_EXTENSIONS = ['mp4', 'mov', 'webm', 'avi', 'mkv'];

    protected $fillable = [
        'user_id',
        'category',
        'content',
        'media_paths',
        'poll_options',
        'poll_secret',
        'lottery',
    ];

    private ?array $pollSettingsCache = null;

    protected static function quotaFeature(): string
    {
        return 'feed';
    }

    public static function notifyFields(): array
    {
        return [
            'category' => FeedCategory::class,
            'user_id' => 'user',
        ];
    }

    public static function extractPollSettings(array $options): array
    {
        $hasSettings = count($options) >= 3 && in_array($options[0], ['single', 'multiple'], true);

        return [
            'mode' => $hasSettings ? $options[0] : 'single',
            'comments' => !$hasSettings || in_array($options[1], ['1', 'true', true, 1], true),
            'reactions' => !$hasSettings || in_array($options[2], ['1', 'true', true, 1], true),
            'choices' => self::normalizePollChoices($hasSettings ? array_slice($options, 3) : $options),
        ];
    }

    public function comments(): HasMany
    {
        return $this->commentsRel()->latest();
    }

    public function commentsRel(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function pollChoices(): array
    {
        return $this->resolvedPollSettings()['choices'];
    }

    public function pollSettings(): array
    {
        return array_diff_key($this->resolvedPollSettings(), ['choices' => null]);
    }

    public function pollResults(): array
    {
        $this->loadMissing('polls');

        $counts = [];

        foreach ($this->polls as $vote) {
            $index = (int) $vote->option_index;
            $counts[$index] = ($counts[$index] ?? 0) + 1;
        }

        return [
            'total' => $this->polls->count(),
            'counts' => $counts,
        ];
    }

    protected function resolvedPollSettings(): array
    {
        return $this->pollSettingsCache ??= self::extractPollSettings($this->poll_options ?? []);
    }

    protected function casts(): array
    {
        return [
            'media_paths' => 'array',
            'poll_options' => 'array',
            'poll_secret' => 'array',
            'lottery' => 'array',
        ];
    }

    protected function category(): Attribute
    {
        return Attribute::make(
            set: static fn (mixed $value) => $value instanceof BackedEnum ? $value->value : $value,
        );
    }

    protected function content(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): ?string => ContentSanitizerService::clean($value),
        );
    }

    protected function images(): Attribute
    {
        return Attribute::make(
            get: fn (): array => $this->mediaPathsWithExtension(self::IMAGE_EXTENSIONS),
        );
    }

    protected function videos(): Attribute
    {
        return Attribute::make(
            get: fn (): array => $this->mediaPathsWithExtension(self::VIDEO_EXTENSIONS),
        );
    }

    protected function mediaUrls(): Attribute
    {
        return Attribute::make(
            get: fn (): array => array_map(
                static::resolvePublicAssetUrl(...),
                array_values(array_filter($this->media_paths ?? [])),
            ),
        )->shouldCache();
    }

    private function mediaPathsWithExtension(array $extensions): array
    {
        return array_values(array_filter(
            $this->media_paths ?? [],
            static fn ($path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true),
        ));
    }

    private static function normalizePollChoices(array $choices): array
    {
        return array_values(array_map(
            static fn ($choice) => is_array($choice) ? implode(', ', $choice) : $choice,
            $choices,
        ));
    }
}
