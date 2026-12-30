<?php

namespace App\Models;

use App\Models\Concerns\HasFormIntake;
use App\Models\Concerns\HasFormPublishing;
use App\Models\Concerns\HasJalaliAdminLabels;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasFormHooks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    use HasUser,
        HasJalaliAdminLabels,
        HasFormIntake,
        HasFormPublishing,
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
}
