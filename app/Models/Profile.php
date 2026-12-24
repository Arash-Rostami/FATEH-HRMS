<?php

namespace App\Models;

use App\Enums\ProfileDetailGroup;
use App\Enums\Position;
use App\Models\Concerns\HasAvatar as HasImage;
use App\Models\Concerns\HasDateHelpers;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\HasModelCache;
use App\Models\Concerns\HasDepartment;
use App\Models\Concerns\HasOccasions;
use App\Models\Concerns\HasUser;
use App\Services\Cache\ModelCacheVersion;
use App\Services\ProfileDetailCatalog;
use App\Traits\CleansAttachedFiles;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use App\Models\Concerns\HasNotifyEvents;
use App\Models\Concerns\Hooks\HasProfileHooks;

class Profile extends Model
{
    use HasFactory,
        HasDateHelpers,
        HasImage,
        HasMenuState,
        HasModelCache,
        HasOccasions,
        CleansAttachedFiles,
        HasNotifyEvents,
        HasDepartment,
        HasUser,
        HasProfileHooks;

    protected $fillable = [
        'personnel_id',
        'image',
        'attachments',
        'gender',
        'employment_type',
        'marital_status',
        'number_of_children',
        'employment_status',
        'id_card_number',
        'id_booklet_number',
        'degree',
        'field',
        'birthdate',
        'landline',
        'cellphone',
        'license_plate',
        'zip_code',
        'address',
        'accessibility',
        'department_id',
        'position',
        'insurance',
        'emergency_phone',
        'emergency_relationship',
        'start_date',
        'end_date',
        'work_experience',
        'interests',
        'favorite_colors',
        'about_me',
        'user_id',
    ];

    public static function notifyExcept(): array
    {
        return [
            'image', 'attachments', 'id_card_number', 'id_booklet_number', 'landline', 'cellphone', 'license_plate',
            'zip_code', 'address', 'insurance', 'emergency_phone', 'emergency_relationship',
            'birthdate', 'marital_status', 'number_of_children', 'about_me', 'accessibility', 'favorite_colors',
        ];
    }

    public static function notifyFields(): array
    {
        return [
            'department_id' => 'department',
            'employment_type' => \App\Enums\EmploymentType::class,
            'employment_status' => \App\Enums\EmploymentStatus::class,
            'degree' => \App\Enums\Degree::class,
        ];
    }

    public function stateParticipants(?string $event = null): array
    {
        return $event === 'updated' && ! $this->wasChanged(['birthdate', 'start_date', 'department_id', 'position', 'employment_status', 'user_id'])
            ? [$this->user_id]
            : [];
    }

    public function age(): ?int
    {
        return $this->birthdate?->age;
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProfileDetail::class);
    }

    public function detailsMap(): Collection
    {
        return $this->details->pluck('value', 'key');
    }


    public function syncDetails(array $values): void
    {
        $keysToDelete = [];
        $recordsToUpsert = [];

        foreach ($values as $key => $value) {
            if (blank($value)) {
                $keysToDelete[] = $key;
                continue;
            }
            $recordsToUpsert[] = [
                'profile_id' => $this->id,
                'key'        => $key,
                'section'    => ProfileDetailCatalog::definition($key)['section'] ?? ProfileDetailGroup::Other->value,
                'value'      => (string) $value,
            ];
        }

        if (!empty($keysToDelete))   $this->details()->whereIn('key', $keysToDelete)->delete();
        if (!empty($recordsToUpsert)) $this->details()->upsert($recordsToUpsert, ['profile_id', 'key'], ['section', 'value']);
    }

    public function getImageUrl(): ?string
    {
        return $this->resolveImageUrl($this->image);
    }

    public function getDocsPathToken(): string
    {
        return hash_hmac('sha256', (string) $this->id, config('app.key'));
    }

    public function getInitialsAvatarUrl(): string
    {
        return $this->generateInitialsAvatar($this->user?->name);
    }

    public function isProbational(): bool
    {
        return $this->employment_status === 'probational';
    }

    public function isTerminated(): bool
    {
        return $this->employment_status === 'terminated';
    }

    public function isWorking(): bool
    {
        return $this->employment_status === 'working';
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereHas('user', fn($q) => $q->visibleOnBoard());
    }

    public function getPositionLabelAttribute(): string
    {
        return Position::tryFrom($this->position)?->getLabel()
            ?? ($this->position ?: 'کارشناس');
    }

    public function getDisplayPositionAttribute(): string
    {
        $displayTitle = $this->detailsMap()->get('display_title');

        return filled($displayTitle) ? (string) $displayTitle : $this->position_label;
    }

    public function getHasDisplayPositionAttribute(): bool
    {
        return filled($this->position) || filled($this->detailsMap()->get('display_title'));
    }

    public static function cachedWithDates(): Collection
    {
        return static::cached(
            'with_dates:u' . ModelCacheVersion::version(User::class) . ':p' . ModelCacheVersion::version(User::PRESENCE_VERSION_KEY),
            fn() => static::query()
                ->current()
                ->select('id', 'user_id', 'birthdate', 'start_date', 'image', 'cellphone')
                ->with('user:id,name,status,type,presence')
                ->where(fn($q) => $q->whereNotNull('birthdate')->orWhereNotNull('start_date'))
                ->get()
        );
    }

    protected function position(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value) => $value instanceof BackedEnum ? $value->value : $value,
        );
    }

    protected function employmentStatus(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value) => $value instanceof BackedEnum ? $value->value : $value,
        );
    }

    protected function casts(): array
    {
        return [
            'attachments' => 'array',
            'favorite_colors' => 'array',
            'birthdate' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'number_of_children' => 'integer',
            'about_me' => 'array',
        ];
    }
}
