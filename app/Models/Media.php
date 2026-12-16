<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use App\Models\Concerns\HasDepartment;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\HasModelCache;
use App\Models\Concerns\HasPublicAssetUrl;
use App\Models\Concerns\HasReminders;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasMediaHooks;
use App\Services\Cache\ModelCacheVersion;
use App\Services\ContentSanitizerService;
use App\Traits\CleansAttachedFiles;
use Closure;
use getID3;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

class Media extends Model
{
    use HasFactory,
        HasPublicAssetUrl,
        CleansAttachedFiles,
        HasAudience,
        HasDepartment,
        HasUser,
        HasModelCache,
        HasMenuState,
        HasReminders,
        HasMediaHooks;

    public const MAX_SECONDS = 172800;

    public const KIND_SERIES = 'series';

    public const KIND_AUDIO = 'audio';

    public const KIND_VIDEO = 'video';

    protected $table = 'media';

    protected $fillable = [
        'user_id',
        'parent_id',
        'kind',
        'title',
        'topic',
        'module',
        'description',
        'cover_image',
        'file_path',
        'transcript_path',
        'chapters_path',
        'icon',
        'duration_seconds',
        'position',
        'pinned',
        'department_id',
        'report_date',
        'expires_at',
        'report_ids',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(KnowledgeProgress::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(MediaNote::class);
    }

    public function scopeReleased(Builder $query): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->whereNull('report_date')->orWhere('report_date', '<=', now()->toDateString()));
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeLibrary(Builder $query, ?User $user = null): Builder
    {
        return $query->forViewer($user)->notExpired()->released()->whereNull('parent_id');
    }

    public static function playableFor(User $user, array $ids): Collection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return new Collection();
        }

        $candidates = static::query()
            ->whereIn('id', $ids)
            ->whereIn('kind', [self::KIND_AUDIO, self::KIND_VIDEO])
            ->active()
            ->notExpired()
            ->released()
            ->get(['id', 'parent_id', 'duration_seconds']);

        if ($candidates->isEmpty()) {
            return $candidates;
        }

        $visible = static::library($user)
            ->whereIn('media.id', $candidates->map(fn (self $media) => $media->parent_id ?? $media->id)->unique()->all())
            ->pluck('media.id')
            ->all();

        return $candidates->filter(fn (self $media) => in_array($media->parent_id ?? $media->id, $visible, true))->values();
    }

    public function scopePlayable(Builder $query): Builder
    {
        return $query->where(fn (Builder $playable) => $playable->where(fn (Builder $own) => $own->where('media.kind', '!=', self::KIND_SERIES)->whereNotNull('media.file_path'))
            ->orWhereExists(fn ($sub) => $sub->from('media as playable')->selectRaw('1')
                ->whereColumn('playable.parent_id', 'media.id')
                ->where('playable.active', true)
                ->whereNotNull('playable.file_path')
                ->where(fn ($expires) => $expires->whereNull('playable.expires_at')->orWhere('playable.expires_at', '>', now()))
                ->where(fn ($date) => $date->whereNull('playable.report_date')->orWhere('playable.report_date', '<=', today()->toDateString()))));
    }

    public function scopeWithinNewWindow(Builder $query): Builder
    {
        $since = now()->subDays((int) config('media.new_days', 30));

        return $query->where(fn (Builder $inner) => $inner->where('media.report_date', '>=', $since->toDateString())
            ->orWhere(fn (Builder $created) => $created->whereNull('media.report_date')->where('media.created_at', '>=', $since)));
    }

    public function scopeNewFor(Builder $query, int $userId): Builder
    {
        $user = (int) auth()->id() === $userId ? auth()->user() : User::query()->find($userId);
        $played = fn ($sub) => $sub->from('knowledge_progress')->selectRaw('1')->where('knowledge_progress.user_id', $userId);

        return $query->library($user)
            ->where('media.user_id', '!=', $userId)
            ->playable()
            ->withinNewWindow()
            ->whereNotExists(fn ($sub) => $played($sub)->whereColumn('knowledge_progress.media_id', 'media.id'))
            ->whereNotExists(fn ($sub) => $played($sub)
                ->join('media as episodes', 'episodes.id', '=', 'knowledge_progress.media_id')
                ->whereColumn('episodes.parent_id', 'media.id'));
    }

    public static function cachedCatalog(?string $departmentCode, Closure $build): array
    {
        return static::cached(
            'catalog:'.($departmentCode ?? 'all').':'.today()->toDateString().':r'.ModelCacheVersion::version(Report::class).':u'.ModelCacheVersion::version(User::class),
            $build,
            now()->addHour()
        );
    }

    public static function guideMap(?string $departmentCode): array
    {
        return static::cached(
            'guides:'.($departmentCode ?? 'all').':'.today()->toDateString(),
            fn (): array => static::query()
                ->active()
                ->visibleTo($departmentCode)
                ->notExpired()
                ->released()
                ->whereNull('parent_id')
                ->playable()
                ->whereNotNull('module')
                ->whereIn('kind', [self::KIND_VIDEO, self::KIND_SERIES])
                ->orderByDesc('pinned')
                ->orderBy('position')
                ->orderBy('id')
                ->get(['id', 'module'])
                ->unique('module')
                ->pluck('id', 'module')
                ->all(),
            now()->addHour()
        );
    }

    public static function guideFor(?string $module, ?User $user): ?int
    {
        $id = $module ? (static::guideMap($user?->profile?->department_id)[$module] ?? null) : null;

        return $id ? (int) $id : null;
    }

    public static function probeDuration(mixed $path): ?int
    {
        if (!is_string($path) || $path === '' || !is_file($path)) {
            return null;
        }

        try {
            $seconds = (new getID3())->analyze($path)['playtime_seconds'] ?? null;

            if (!is_numeric($seconds) || (float) $seconds <= 0) {
                return null;
            }

            return (int) round((float) $seconds);
        } catch (Throwable) {
            return null;
        }
    }

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'report_date' => 'date',
            'expires_at' => 'date',
            'report_ids' => 'array',
            'duration_seconds' => 'integer',
            'position' => 'integer',
        ];
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value,
            set: fn (?string $value): ?string => ContentSanitizerService::clean($value),
        );
    }

    protected function fileUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->publicUrl($this->file_path),
        );
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->publicUrl($this->cover_image),
        );
    }

    protected function kindLabel(): Attribute
    {
        return Attribute::make(
            get: fn (): string => match ($this->kind) {
                self::KIND_SERIES => 'سری',
                self::KIND_AUDIO => 'صوتی',
                self::KIND_VIDEO => 'ویدیو',
                default => '',
            },
        );
    }

    protected function isLocked(): Attribute
    {
        return Attribute::make(
            get: fn (): bool => $this->report_date !== null && $this->report_date->isFuture(),
        );
    }

    private function publicUrl(?string $path): ?string
    {
        if (!filled($path)) {
            return null;
        }

        $url = self::resolvePublicAssetUrl($path);

        return $url === '' ? null : $url;
    }
}
