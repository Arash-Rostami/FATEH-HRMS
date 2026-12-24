<?php

namespace App\Models;

use App\Enums\ReminderRecurrence;
use App\Jobs\ReconcileEdgeJob;
use App\Jobs\ReconcileNudgeJob;
use App\Jobs\ReconcileReminderDueJob;
use App\Jobs\SendReminderSmsJob;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\HasNotifyEvents;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasReminderHooks;
use App\Notifications\ReminderDueNotification;
use App\Services\Menu\StateService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class Reminder extends Model
{
    use HasFactory,
        HasMenuState,
        HasNotifyEvents,
        HasUser,
        HasReminderHooks;

    public const HOST_ROUTES = [
        Task::class => 'tasks',
        Ticket::class => 'ths',
        Project::class => 'projects',
        DMS::class => 'dms',
        Reservation::class => 'reservation',
        Media::class => 'knowledge',
        Suggestion::class => 'suggestion',
    ];

    protected $attributes = [
        'channels' => '["inapp:edge,badge,nudge"]',
    ];

    protected $fillable = [
        'user_id',
        'remindable_type',
        'remindable_id',
        'title',
        'notes',
        'due_at',
        'recurs',
        'snoozed_until',
        'completed_at',
        'notified_at',
        'channels',
    ];

    private static array $openByUser = [];

    public function queueDueReconcile(): void
    {
        if ($this->completed_at !== null) {
            return;
        }

        $at = $this->alertAt();

        $deliverable = $at->isFuture() || ($at->gte(now()->subDay()) && array_intersect(['email', 'sms'], (array) $this->channels) !== []);

        if ($at->lte(now()->addDay()) && $deliverable && Cache::add("reminder-due-queued:{$this->getKey()}:{$at->timestamp}", true, $at->isFuture() ? $at : now()->addMinute())) {
            dispatch(new ReconcileReminderDueJob($this->getKey()))->delay($at)->afterCommit();
        }
    }

    public function alertAt(): Carbon
    {
        return $this->snoozed_until !== null && $this->snoozed_until->gt($this->due_at) ? $this->snoozed_until : $this->due_at;
    }

    public function stateParticipants(): array
    {
        return [(int) $this->user_id, (int) $this->getOriginal('user_id')];
    }

    public function deliverDue(): void
    {
        $email = in_array('email', $this->channels, true) && !tenantOff('notify:mail');
        $sms = in_array('sms', $this->channels, true) && !tenantOff('notify:sms');

        if ((!$email && !$sms)
            || $this->notified_at !== null
            || $this->completed_at !== null
            || $this->due_at->isFuture()
            || $this->snoozed_until?->isFuture()
            || tenantOff('reminder')
            || !$this->user?->isActive()
            || $this->hostTrashed()) {
            return;
        }

        $stamped = static::whereKey($this->getKey())
            ->whereNull('notified_at')
            ->whereNull('completed_at')
            ->where(fn ($q) => $q->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', now()))
            ->update(['notified_at' => now()]);

        if ($stamped !== 1) {
            return;
        }

        if ($email) {
            Notification::send($this->user, new ReminderDueNotification($this));
        }

        if ($sms) {
            SendReminderSmsJob::dispatch($this->getKey());
        }
    }

    public function remindable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('completed_at')
            ->where(fn (Builder $q) => $q->whereNull('snoozed_until')->orWhere('snoozed_until', '<=', now()));
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->where('due_at', '<', now()->startOfDay());
    }

    public function scopeDueToday(Builder $query): Builder
    {
        return $query->active()->whereBetween('due_at', [
            now()->startOfDay(),
            now()->endOfDay(),
        ]);
    }

    public function scopeThisWeek(Builder $query): Builder
    {
        $weekStart = now()->startOfWeek(Carbon::SATURDAY);

        return $query->active()->whereBetween('due_at', [
            $weekStart,
            $weekStart->copy()->addDays(6)->endOfDay(),
        ]);
    }

    public static function suggestedTitles(int $userId, int $limit = 8): array
    {
        return static::forUser($userId)
            ->select('title')
            ->selectRaw('COUNT(*) as uses')
            ->groupBy('title')
            ->orderByDesc('uses')
            ->limit($limit)
            ->pluck('title')
            ->all();
    }

    public static function channelEnabled(array $channels, string $signal): bool
    {
        foreach ($channels as $channel) {
            if (str_starts_with($channel, 'inapp:')) {
                return in_array($signal, explode(',', substr($channel, 6)), true);
            }
        }

        return false;
    }

    public static function withoutChannel(array $channels, string $signal): array
    {
        $result = [];

        foreach ($channels as $channel) {
            if (! str_starts_with($channel, 'inapp:')) {
                $result[] = $channel;

                continue;
            }

            $kept = array_values(array_filter(explode(',', substr($channel, 6)), fn (string $s) => $s !== $signal));

            if ($kept !== []) {
                $result[] = 'inapp:' . implode(',', $kept);
            }
        }

        return $result;
    }

    public static function openForUser(int $userId): Collection
    {
        return static::$openByUser[$userId] ??= static::forUser($userId)
            ->whereNull('completed_at')
            ->orderBy('due_at')
            ->get(['id', 'user_id', 'channels', 'remindable_type', 'remindable_id', 'due_at', 'snoozed_until']);
    }

    public static function dueBadgeCount(int $userId, ?string $remindableType = null, mixed $remindableId = null): int
    {
        return static::openForUser($userId)
            ->filter(fn (Reminder $reminder) => ($remindableType === null || ($reminder->remindable_type === $remindableType && $reminder->remindable_id == $remindableId))
                && $reminder->isBadgeDue())
            ->count();
    }

    public function isBadgeDue(): bool
    {
        return ($this->snoozed_until === null || $this->snoozed_until->lte(now()))
            && $this->due_at->lte(now())
            && static::channelEnabled($this->channels, 'badge')
            && !$this->hostTrashed();
    }

    public static function hostToken(string $type, mixed $id): string
    {
        return "{$type}|{$id}|" . hash_hmac('sha256', "reminder-host|{$type}|{$id}", (string) config('app.key'));
    }

    public static function urlFor(?string $remindableType, mixed $remindableId): ?string
    {
        if ($remindableType === null || $remindableId === null) {
            return null;
        }

        $route = static::HOST_ROUTES[$remindableType] ?? null;

        $query = $remindableType === Media::class ? ['tab' => 'media', 'open' => $remindableId] : ['open' => $remindableId];

        return $route ? route($route, $query) : null;
    }

    public function hostUrl(): ?string
    {
        return static::urlFor($this->remindable_type, $this->remindable_id);
    }

    public function hostUrlIfAvailable(): ?string
    {
        $route = static::HOST_ROUTES[$this->remindable_type] ?? null;

        return $route === null || tenantOffName($route) ? null : $this->hostUrl();
    }

    public function hostTrashed(): bool
    {
        if ($this->remindable_type === null || $this->remindable_id === null) {
            return false;
        }

        if (!method_exists($this->remindable_type, 'trashed')) {
            return false;
        }

        return $this->remindable_type::onlyTrashed()->whereKey($this->remindable_id)->exists();
    }

    public function snooze(Carbon $until): void
    {
        $this->update([
            'snoozed_until' => $until,
            'notified_at' => null,
        ]);
    }

    public function complete(): bool
    {
        return DB::transaction(function () {
            $now = now();

            $affected = static::whereKey($this->getKey())
                ->whereNull('completed_at')
                ->update(['completed_at' => $now]);

            if ($affected === 0) {
                return false;
            }

            static::$openByUser = [];

            $this->completed_at = $now;

            DB::afterCommit(fn () => StateService::refreshUsersOrFlush([(int) $this->user_id]));

            dispatch(new ReconcileNudgeJob('reminders-controller:due-nudge', static::class, $this->getKey()))->afterCommit();
            dispatch(new ReconcileEdgeJob('reminders-controller:due-today-edge', static::class, $this->getKey()))->afterCommit();

            if ($this->recurs !== ReminderRecurrence::None) {
                static::create([
                    'user_id' => $this->user_id,
                    'remindable_type' => $this->remindable_type,
                    'remindable_id' => $this->remindable_id,
                    'title' => $this->title,
                    'notes' => $this->notes,
                    'recurs' => $this->recurs,
                    'channels' => $this->remindable_type === null
                        ? static::withoutChannel($this->channels, 'badge')
                        : $this->channels,
                    'due_at' => $this->recurs->advance($this->due_at),
                    'completed_at' => null,
                    'snoozed_until' => null,
                    'notified_at' => null,
                ]);
            }

            return true;
        });
    }

    public static function notifyFields(): array
    {
        return ['user_id' => 'user'];
    }

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'snoozed_until' => 'datetime',
            'completed_at' => 'datetime',
            'notified_at' => 'datetime',
            'recurs' => ReminderRecurrence::class,
            'channels' => 'array',
        ];
    }
}
