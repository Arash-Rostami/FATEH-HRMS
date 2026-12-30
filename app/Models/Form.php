<?php

namespace App\Models;

use App\Models\Concerns\HasJalaliAdminLabels;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasFormHooks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

class Form extends Model
{
    use HasUser,
        HasJalaliAdminLabels,
        HasFormHooks;

    protected $fillable = [
        'root_id',
        'version',
        'live_id',
        'user_id',
        'title',
        'definition',
        'audience',
        'settings',
        'is_template',
        'opens_at',
        'closes_at',
        'closed_at',
        'history',
        'lock_version',
    ];

    protected $attributes = [
        'root_id' => null,
        'live_id' => null,
    ];

    public function live(): BelongsTo
    {
        return $this->belongsTo(self::class, 'live_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'root_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function hasUnpublishedChanges(): bool
    {
        return !$this->live_id
            || $this->title !== $this->live->title
            || self::canonical($this->publishable($this)) !== self::canonical($this->publishable($this->live));
    }

    public function scopeListedFor(Builder $query, User $user): void
    {
        $query->whereNull('root_id')
            ->where(fn(Builder $q) => $q->where('is_template', false)->orWhere('user_id', $user->id));
    }

    public function scopeAvailableTo(Builder $query, User $user): void
    {
        $department = $user->profile?->department_id;

        if (tenantOff('forms') || !$user->isVisibleOnBoard()) {
            $query->whereKey([]);

            return;
        }

        $now = now();

        $query->whereNull('root_id')
            ->where('is_template', false)
            ->whereNull('closed_at')
            ->where(fn(Builder $q) => $q->whereNull('opens_at')->orWhere('opens_at', '<=', $now))
            ->where(fn(Builder $q) => $q->whereNull('closes_at')->orWhere('closes_at', '>=', $now))
            ->whereHas('live', fn(Builder $live) => $live->where(fn(Builder $q) => $q
                ->where('audience->all', true)
                ->orWhereJsonContains('audience->users', $user->id)
                ->when($department, fn(Builder $q) => $q->orWhereJsonContains('audience->departments', $department))));
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'definition' => 'array',
            'audience' => 'array',
            'settings' => 'array',
            'is_template' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'closed_at' => 'datetime',
            'history' => 'array',
            'lock_version' => 'integer',
        ];
    }

    private function publishable(self $form): array
    {
        return [
            'audience' => $form->audience,
            'settings' => $form->settings ?? [],
            'definition' => Arr::except($form->definition ?? [], 'retired'),
        ];
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) return $value;
        if (!array_is_list($value)) ksort($value);

        return array_map(self::canonical(...), $value);
    }
}
