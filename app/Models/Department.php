<?php

namespace App\Models;

use App\Jobs\ReconcileNudgeJob;
use App\Models\Concerns\HasDepartmentLabel;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Menu\StateService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use App\Models\Concerns\HasNotifyEvents;
use App\Models\Concerns\Hooks\HasDepartmentHooks;

class Department extends Model
{
    use HasFactory,
        HasDepartmentLabel,
        HasNotifyEvents,
        HasDepartmentHooks;

    protected $fillable = [
        'code',
        'name',
        'description',
        'ticket_options',
        'units',
        'sections',
        'level',
        'subordinate_to',
        'free_assignment',
    ];
    protected $primaryKey = 'code';
    protected $keyType = 'string';
    public $incrementing = false;

    public static function afterFreeAssignmentChange(string $code): void
    {
        StateService::flush();

        Ticket::query()->targetedAt($code)->where('status', '!=', 'closed')
            ->pluck('id')
            ->each(fn ($id) => ReconcileNudgeJob::dispatch('ths-controller:nudge', Ticket::class, $id));
    }

    public static function freeAssignment(?string $code): bool
    {
        return (bool) static::getCachedModels()->get($code)?->free_assignment;
    }

    public static function flipOffBlocked(string $code): bool
    {
        return User::headsOfDepartment($code)->isEmpty()
            && Ticket::query()->targetedAt($code)->where('status', '!=', 'closed')->exists();
    }

    public static function isTicketable(string $code): bool
    {
        return User::headsOfDepartment($code)->isNotEmpty() || static::freeAssignment($code);
    }

    public static function wouldCreateCycle(?string $code, ?string $subordinateTo): bool
    {
        if ($code === null || $subordinateTo === null) {
            return false;
        }

        if ($subordinateTo === $code) {
            return true;
        }

        $models = static::getCachedModels();
        $visited = [];
        $current = $subordinateTo;

        while ($current !== null) {
            if ($current === $code || isset($visited[$current])) {
                return true;
            }

            $visited[$current] = true;
            $current = $models->get($current)?->subordinate_to;
        }

        return false;
    }

    public static function anyHasCustomTicketOptions(): bool
    {
        return Cache::remember(
            ModelCacheVersion::key(self::class, 'department_any_has_ticket_options'),
            now()->addYear(),
            fn() => self::excludingEmptyTicketOptions()->exists()
        );
    }

    public function authorities(): HasMany
    {
        return $this->hasMany(Authority::class, 'department_id', 'code');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(FAQ::class, 'department_id', 'code');
    }

    public static function getCachedModels(): Collection
    {
        return Cache::memo()->remember(ModelCacheVersion::key(self::class, 'department_models'),
            now()->addYear(),
            fn() => self::all()->keyBy('code')
        );
    }

    public static function getCachedOptions(): Collection
    {
        return Cache::remember(ModelCacheVersion::key(self::class, 'department_options_v2'),
            now()->addYear(),
            fn() => self::orderBy('name')->get()->mapWithKeys(fn($d) => [$d->code => $d->displayLabel()])
        );
    }

    public static function getCachedOptionsExcludingEmptyTickets(): Collection
    {
        return Cache::remember(
            ModelCacheVersion::key(self::class, 'department_options_with_tickets_v2'),
            now()->addYear(),
            fn() => self::excludingEmptyTicketOptions()->orderBy('name')->get()->mapWithKeys(fn($d) => [$d->code => $d->displayLabel()])
        );
    }

    public static function withHeads(Collection $options): Collection
    {
        return $options->filter(fn($label, $code) => static::isTicketable($code));
    }

    public static function getOfferedTicketOptions(): Collection
    {
        return static::withHeads(static::getCachedOptionsExcludingEmptyTickets());
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class, 'department_id', 'code');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class, 'department_id', 'code');
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class, 'department_id', 'code');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'department_id', 'code');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'department_id', 'code');
    }

    public function scopeExcludingEmptyTicketOptions(Builder $query): Builder
    {
        return $query->whereNotNull('ticket_options')
            ->whereJsonLength('ticket_options', '>', 0);
    }

    public function scopeIncludingEmptyTicketOptions(Builder $query): Builder
    {
        return $query->where(fn(Builder $q) => $q
            ->whereNull('ticket_options')
            ->orWhereJsonLength('ticket_options', 0));
    }

    public function sectionsOptions(): array
    {
        $sections = $this->sections ?? [];
        return array_combine($sections, $sections);
    }

    public function unitsOptions(): array
    {
        $units = $this->units ?? [];
        return array_combine($units, $units);
    }

    public function users(): HasManyThrough
    {
        return $this->hasManyThrough(User::class, Profile::class, 'department_id', 'id', 'code', 'user_id');
    }

    public function currentUsers(): HasManyThrough
    {
        return $this->users()->visibleOnBoard();
    }

    public static function notifyFields(): array
    {
        return ['units' => 'list', 'sections' => 'list', 'subordinate_to' => 'department'];
    }

    protected function casts(): array
    {
        return [
            'ticket_options' => 'array',
            'level' => 'integer',
            'free_assignment' => 'boolean',
        ];
    }

    protected function sections(): Attribute
    {
        return Attribute::make(
            get: fn(?string $value) => $value ? array_values(json_decode($value, true)) : [],
            set: fn(?array $value) => ['sections' => json_encode(array_values(array_unique(array_filter($value ?? []))))],
        );
    }

    protected function units(): Attribute
    {
        return Attribute::make(
            get: fn(?string $value) => $value ? array_values(json_decode($value, true)) : [],
            set: fn(?array $value) => ['units' => json_encode(array_values(array_unique(array_filter($value ?? []))))],
        );
    }
}
