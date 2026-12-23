<?php

namespace App\Models;

use App\Models\Concerns\HasDepartment;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasReviewHooks;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Review extends Model
{
    use HasDepartment,
        HasUser,
        HasFactory,
        HasReviewHooks;

    public const FEEDBACKS = [
        'agree' => 'موافق',
        'neutral' => 'بدون نظر قطعی',
        'disagree' => 'مخالف',
        'incomplete' => 'ناقص',
        'unknown' => 'نامشخص',
    ];

    public const FEEDBACK_ICONS = [
        'agree' => '👍',
        'neutral' => '🖖',
        'disagree' => '👎',
        'incomplete' => '⚠️',
        'unknown' => '❓',
    ];

    public const AUTO_RESOLVE_COMMENT = 'نیمه موافق خودکار به دلیل عدم پاسخ در بازه ۴۸ ساعته';

    protected $fillable = [
        'comments',
        'actions',
        'feedback',
        'department_id',
        'complete',
        'referral',
        'user_id',
        'suggestion_id',
    ];

    protected function casts(): array
    {
        return [
            'complete' => 'boolean',
            'referral' => 'array',
        ];
    }

    public function referralDepartments(): Collection
    {
        $codes = $this->referral ?? [];

        return Department::getCachedModels()
            ->filter(fn($model, $code) => in_array($code, $codes, true))
            ->values();
    }

    public function suggestion(): BelongsTo
    {
        return $this->belongsTo(Suggestion::class);
    }

    public function isComplete(): bool
    {
        return (bool)$this->complete;
    }
}
