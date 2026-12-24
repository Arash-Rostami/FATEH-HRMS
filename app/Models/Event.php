<?php

namespace App\Models;

use App\Models\Concerns\HasUser;
use App\Models\Concerns\HasCountdown;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\Hooks\HasEventHooks;
use App\Services\Cache\ModelCacheVersion;
use App\Services\ProjectTask\EventSyncService as TaskEventSyncService;
use App\Services\Reservation\EventSyncService;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\HasNotifyEvents;

class Event extends Model
{
    use HasMenuState,
        HasUser,
        HasCountdown,
        HasFactory,
        HasNotifyEvents,
        HasEventHooks;

    public const MENU_STATE_EVENTS = ['created', 'updated', 'deleted'];

    public const PUBLIC_VERSION_KEY = 'events-public';

    public const REMIND_HOURS_OPTIONS = [1, 2, 3, 6, 12, 24];

    public const DURATION_MINUTES_OPTIONS = [15, 30, 45, 60, 90, 120, 180, 240, 480];

    public const DEFAULT_DURATION_MINUTES = 30;

    public const MIN_DURATION_MINUTES = 15;

    public const MAX_DURATION_MINUTES = 480;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'date',
        'duration_minutes',
        'private',
        'remind_hours',
        'countdown',
        'date_jalali',
        'date_time_part',
    ];

    protected $appends = [
        'date_jalali',
        'date_time_part',
    ];

    private static bool $taskSyncing = false;

    public static function syncingTask(Closure $callback): mixed
    {
        $previous = self::$taskSyncing;
        self::$taskSyncing = true;

        try {
            return $callback();
        } finally {
            self::$taskSyncing = $previous;
        }
    }

    public static function hasImminentSharedFor(User $user): bool
    {
        return static::query()
            ->where('user_id', $user->id)
            ->whereHas('shares')
            ->whereBetween('date', [now(), now()->addDay()])
            ->exists();
    }

    public function scopeVisibleTo(Builder $query, ?int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId) {
            $q->where('user_id', $userId)
                ->orWhere('private', false)
                ->orWhereHas('shares', fn (Builder $sq) => $sq->where('user_id', $userId));
        });
    }

    public function scopeWithoutOffModuleSyncs(Builder $query): Builder
    {
        foreach (['reservation' => EventSyncService::DESCRIPTION_PREFIX, 'taskboard' => TaskEventSyncService::descriptionPrefix()] as $module => $prefix) {
            $query->when(tenantOff($module), fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->whereNull('description')
                ->orWhere('description', 'not like', $prefix . '%')));
        }

        return $query;
    }

    public function scopePrivate($query)
    {
        return $query->where('private', true);
    }

    public function scopePublic($query)
    {
        return $query->where('private', false);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', now());
    }

    public function shares(): HasMany
    {
        return $this->hasMany(EventShare::class);
    }

    public function scopeReminderDueFor(Builder $query, User $user): Builder
    {
        return $query->whereNotNull('remind_hours')
            ->where('date', '>', now())
            ->whereRaw('DATE_SUB(date, INTERVAL remind_hours HOUR) <= ?', [now()])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('private', false)
                    ->orWhereHas('shares', fn($sq) => $sq->where('user_id', $user->id));
            });
    }

    public static function anyReminderWindowOpen(): bool
    {
        $opensAt = ModelCacheVersion::rememberGlobal(
            ModelCacheVersion::key(self::class, 'next_alert_at'),
            fn () => (string) static::whereNotNull('remind_hours')
                ->where('date', '>', now())
                ->selectRaw('MIN(DATE_SUB(date, INTERVAL remind_hours HOUR)) as opens_at')
                ->value('opens_at'),
        );

        return $opensAt !== '' && Carbon::parse($opensAt)->lte(now());
    }

    public static function nextReminderFor(User $user): ?array
    {
        $event = static::reminderDueFor($user)
            ->orderBy('date')
            ->first(['id', 'title', 'date']);

        if (!$event) {
            return null;
        }

        return [
            'id' => $event->id,
            'title' => $event->title,
            'event_at_iso' => $event->date->toIso8601String(),
        ];
    }

    public static function notifyFields(): array
    {
        return ['user_id' => 'user'];
    }

    public function stateParticipants(?string $event = null): array
    {
        if ($event === 'created') {
            return [$this->user_id];
        }

        if ($event === 'deleted' && ! $this->relationLoaded('shares')) {
            return [];
        }

        $shares = $event === 'deleted' ? $this->shares : $this->shares();

        return [$this->user_id, $this->getOriginal('user_id'), ...$shares->pluck('user_id')->all()];
    }

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'duration_minutes' => 'integer',
            'private' => 'boolean',
            'remind_hours' => 'integer',
            'countdown' => 'array',
        ];
    }

    protected function dateJalali(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes) => isset($attributes['date'])
                ? Carbon::parse($attributes['date'])->format('Y-m-d') : null,
            set: function (?string $value, array $attributes) {
                if (blank($value)) return [];

                $existing = isset($attributes['date']) ? Carbon::parse($attributes['date']) : now();
                $newDate = Carbon::parse($value);

                return [
                    'date' => $newDate->setTime(
                        $existing->hour, $existing->minute, $existing->second
                    )->format('Y-m-d H:i:s'),
                ];
            }
        );
    }

    protected function dateTimePart(): Attribute
    {
        return Attribute::make(
            get: fn(mixed $value, array $attributes) => isset($attributes['date'])
                ? Carbon::parse($attributes['date'])->format('H:i') : '08:00',
            set: function (?string $value, array $attributes) {
                if (blank($value)) return [];

                $existing = isset($attributes['date']) ? Carbon::parse($attributes['date']) : now();
                $newTime = Carbon::parse($value);

                return [
                    'date' => $existing->setTime(
                        $newTime->hour, $newTime->minute, $newTime->second
                    )->format('Y-m-d H:i:s'),
                ];
            }
        );
    }
}
