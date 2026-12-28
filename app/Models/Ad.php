<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use App\Models\Concerns\HasMenuState;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\HasNotifyEvents;

class Ad extends Model
{
    use HasActive,
        HasMenuState,
        HasFactory,
        HasNotifyEvents;

    protected $table = 'ads';

    protected $fillable = [
        'position',
        'certificate',
        'skill',
        'experience',
        'gender',
        'link',
        'active',
        'extra'
    ];

    public static function getActiveCounts(): array
    {
        $counts = self::query()->selectRaw('active, count(*) as aggregate')->groupBy('active')->pluck('aggregate', 'active');

        return [
            'active' => (int)($counts[1] ?? 0),
            'inactive' => (int)($counts[0] ?? 0),
        ];
    }

    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn() => match ($this->gender) {
                'Male' => ['icon' => 'manage_accounts', 'color' => 'blue', 'title' => 'آقایان'],
                'Female' => ['icon' => 'badge', 'color' => 'pink', 'title' => 'خانم‌ها'],
                default => ['icon' => 'group', 'color' => 'green', 'title' => 'همه'],
            }
        );
    }

    public static function notifyFields(): array
    {
        return ['gender' => \App\Enums\AdGender::class];
    }

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'extra' => 'array',
        ];
    }
}
