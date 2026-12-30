<?php

namespace App\Models;

use App\Enums\PresenceStatus;
use BackedEnum;
use App\Enums\ReservationStatus;
use App\Enums\UserType;
use App\Jobs\ReconcileNudgeJob;
use App\Models\Concerns\HasAvatar as HasImage;
use App\Models\Concerns\HasBookingRows;
use App\Models\Concerns\HasExtraPreferences;
use App\Models\Concerns\HasProfileHierarchy;
use App\Models\Concerns\HasPresence;
use App\Models\Concerns\HasTodaysDesk;
use App\Models\Concerns\Hooks\HasUserHooks;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Cache\SkipsAutomaticCacheVersioning;
use App\Services\User\UserKeyGrouper;
use App\Support\FormAccessPolicy;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Throwable;

class User extends Authenticatable implements HasAvatar, FilamentUser, SkipsAutomaticCacheVersioning
{
    use HasFactory,
        Notifiable,
        HasProfileHierarchy,
        HasImage,
        HasBookingRows,
        HasExtraPreferences,
        HasPresence,
        HasTodaysDesk,
        HasApiTokens,
        HasUserHooks;

    public const ONLINE_MINUTES = 10;

    public const TOUCH_MINUTES = 3;

    public const PRESENCE_VERSION_KEY = 'presence';

    public const CURRENT_STAFF_SQL = "users.status = 'active' AND users.type != 'guest' AND profiles.employment_status != 'terminated'";

    public const INDEFINITE_FOCUS_MINUTES = 525600;

    public const MCP_EXPIRY_NOTICE_DAYS = 6;

    public const PROTECTED_ADMIN_KEYS = ['signature', 'sign_code_hash', 'correspondence_registry'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'maximum',
        'type',
        'role',
        'status',
        'presence',
        'focus_until',
        'booking',
        'last_seen',
        'extra',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'maximum' => 12,
        'type' => 'employee',
        'role' => 'user',
        'status' => 'active',
        'presence' => PresenceStatus::Onsite->value,
    ];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\PasswordResetNotification($token));
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function authorities(): HasMany
    {
        return $this->hasMany(Authority::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($this->role) {
            'developer' => true,
            'admin' => $this->hasActiveAdminPermissions(),
            default => false,
        };
    }

    private function hasActiveAdminPermissions(): bool
    {
        $permission = Permission::forUser($this->id);

        return $permission && ($permission->is_super_admin || !empty($permission->abilities));
    }

    public function cancelledReservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'cancelled_by_id');
    }

    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class, 'channel_members')
            ->withPivot(['joined_at', 'last_read_message_id', 'created_at', 'updated_at']);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(Credential::class);
    }

    public function energyTests(): HasMany
    {
        return $this->hasMany(EnergyTest::class, 'user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(FAQ::class);
    }

    public function feeds(): HasMany
    {
        return $this->hasMany(Feed::class);
    }

    public static function getCachedActiveOptions(): Collection
    {
        return Cache::remember(ModelCacheVersion::key(self::class, 'user_active_options'),
            now()->addHour(),
            fn() => self::visibleOnBoard()->orderBy('name')->pluck('name', 'id')
        );
    }

    public static function getCachedActiveDeptMap(): Collection
    {
        return Cache::remember(ModelCacheVersion::key(self::class, 'user_active_dept_map'),
            now()->addHour(),
            fn() => self::visibleOnBoard()->with('profile:user_id,department_id')->get(['id'])
                ->mapWithKeys(fn (self $user) => [(int) $user->id => $user->profile?->department_id])
        );
    }

    public static function getCachedAdminOptions(): Collection
    {
        return Cache::remember(ModelCacheVersion::key(self::class, 'user_admin_options'),
            now()->addHours(6),
            fn() => self::where('role', 'admin')->orderBy('name')->pluck('name', 'id')
        );
    }

    public static function getCachedAllOptions(): Collection
    {
        return Cache::memo()->remember(ModelCacheVersion::key(self::class, 'user_all_options'),
            now()->addHours(6),
            fn() => self::orderBy('name')->pluck('name', 'id')
        );
    }

    public static function getCachedDepartmentOptions(string $dept): Collection
    {
        return Cache::remember(ModelCacheVersion::key(self::class, "user_dept_options:{$dept}"),
            now()->addHours(6),
            fn() => self::visibleOnBoard()->whereHas('profile', fn($q) => $q->where('department_id', $dept))->orderBy('name')->pluck('name', 'id')
        );
    }

    public static function forgetDynamicGroupCache(): void
    {
        Cache::forget(UserKeyGrouper::CACHE_KEY);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->getProfileImageUrl();
    }

    public function getInitialsAvatarUrl(): string
    {
        return $this->generateInitialsAvatar($this->name);
    }

    public function getProfileImageUrl(): ?string
    {
        return $this->profile?->getImageUrl();
    }

    public function hasElevatedRole(): bool
    {
        return $this->isAdmin() || $this->isDeveloper();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isGuest(): bool
    {
        return $this->type === UserType::Guest->value;
    }

    public function isVisibleOnBoard(): bool
    {
        return $this->isActive()
            && !$this->isGuest()
            && !($this->relationLoaded('profile') && $this->profile?->isTerminated());
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDeveloper(): bool
    {
        return $this->role === 'developer';
    }

    public function isFocusing(): bool
    {
        return $this->presence === PresenceStatus::Busy && ($this->focus_until?->isFuture() ?? false);
    }

    public function focusLabel(): ?string
    {
        if (!$this->isFocusing()) {
            return null;
        }

        return $this->focus_until->gt(now()->addDay())
            ? 'حالت تمرکز فعال'
            : 'متمرکز تا ' . toJalali($this->focus_until, 'H:i');
    }

    public function latestEnergyTest(): HasOne
    {
        return $this->hasOne(EnergyTest::class)->latestOfMany('completed_at');
    }

    public function hasTrustedEmail(): bool
    {
        return filled($this->email) && $this->email_verified_at !== null;
    }

    public function mcpTokens(): MorphMany
    {
        return $this->tokens()
            ->whereNotNull('expires_at')
            ->where('abilities', 'not like', '%"*"%')
            ->where('abilities', 'not like', '%"' . FormAccessPolicy::FEED_ABILITY . '%');
    }

    public function liveMcpTokens(): MorphMany
    {
        return $this->mcpTokens()->where('expires_at', '>', now());
    }

    public function expiringMcpTokenCount(): int
    {
        if (tenantOff('mcp')) {
            return 0;
        }

        return $this->liveMcpTokens()
            ->where('expires_at', '<=', now()->addDays(self::MCP_EXPIRY_NOTICE_DAYS))
            ->count();
    }

    public function onboardings(): HasMany
    {
        return $this->hasMany(Onboarding::class);
    }

    public function permissions(): HasOne
    {
        return $this->hasOne(Permission::class);
    }

    protected ?Permission $permissionRow = null;

    public function permits(string $module, string $action): bool
    {
        if ($this->isDeveloper()) {
            return true;
        }

        return (bool)($this->permissionRow ??= Permission::forUser($this->id))?->can($module, $action);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function getCasualNameAttribute(): string
    {
        $displayName = $this->profile?->detailsMap()->get('display_name');

        return filled($displayName) ? (string) $displayName : $this->name;
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(Reaction::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(Read::class);
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function skillUsers(): HasMany
    {
        return $this->hasMany(SkillUser::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('users.status', 'active');
    }

    public function scopeVisibleOnBoard(Builder $query): Builder
    {
        return $query->active()
            ->whereNot('users.type', UserType::Guest->value)
            ->whereDoesntHave('profile', fn(Builder $profile) => $profile->where('employment_status', 'terminated'));
    }

    public function scopeVisibleOnBoardOr(Builder $query, mixed $keep): Builder
    {
        return $query->where(fn(Builder $q) => $q->visibleOnBoard()->orWhereIn('users.id', array_filter((array) $keep)));
    }

    public static function currentStaff(Builder|QueryBuilder $query): Builder|QueryBuilder
    {
        return $query->whereRaw(self::CURRENT_STAFF_SQL);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeSearch(Builder $query, string $term): void
    {
        $query->when($term !== '', fn($q) => $q->where(fn($q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhereHas('profile', fn($p) => $p
                ->where('position', 'like', "%{$term}%")
                ->orWhereHas('department', fn($d) => $d->whereAny(['name', 'code', 'description'], 'like', "%{$term}%"))
            )
        ));
    }

    public function scopeWithRole(Builder $query, string $role): Builder
    {
        return $query->where('role', $role);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function suggestions(): HasMany
    {
        return $this->hasMany(Suggestion::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'requester_id');
    }

    public function workflows(): HasMany
    {
        return $this->hasMany(Workflow::class, 'owner_id');
    }

    protected function releaseFromProjectWork(): void
    {
        try {
            DB::transaction(function () {
                Task::where('assigned_to', $this->id)
                    ->where('status', '!=', 'done')
                    ->whereNull('archived_at')
                    ->whereNull('ticket_id')
                    ->get()
                    ->each->update(['assigned_to' => null]);

                Ticket::where('assigned_to', $this->id)
                    ->where('status', 'in-progress')
                    ->get()
                    ->each->update(['assigned_to' => null]);

                Project::stripTaskPeople(Task::query(), [$this->id]);

                Project::stripWorkflowAssignees(
                    Workflow::where('steps', 'like', '%' . $this->id . '%'),
                    [$this->id]
                );

                Project::where('owner_id', $this->id)->get()->each->ensureActiveOwner();
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function cancelFutureReservations(): void
    {
        try {
            Reservation::where('user_id', $this->id)
                ->where('status', ReservationStatus::Active->value)
                ->where('start_time', '>', now())
                ->get()
                ->each->update(['status' => ReservationStatus::CancelledAdmin->value]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function reconcileDepartmentTickets(): void
    {
        $code = $this->profile()->value('department_id');

        if (!$code) {
            return;
        }

        Ticket::where('status', 'open')
            ->targetedAt($code)
            ->pluck('id')
            ->each(fn($id) => ReconcileNudgeJob::dispatch('ths-controller:nudge', Ticket::class, $id));
    }

    protected static function bumpCacheVersion(): void
    {
        ModelCacheVersion::bump(self::class);
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value) => $value instanceof BackedEnum ? $value->value : $value,
        );
    }

    protected function role(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value) => $value instanceof BackedEnum ? $value->value : $value,
        );
    }

    protected function type(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value) => $value instanceof BackedEnum ? $value->value : $value,
        );
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'last_seen' => 'datetime',
            'password' => 'hashed',
            'maximum' => 'integer',
            'presence' => PresenceStatus::class,
            'focus_until' => 'datetime',
        ];
    }

    protected function smsNumber(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->profile?->cellphone
        )->shouldCache();
    }
}
