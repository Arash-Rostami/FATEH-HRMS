<?php

namespace App\Models;

use App\Enums\SuggestionStage;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\HasModelCache;
use App\Models\Concerns\HasReminders;
use App\Models\Concerns\HasStageHelpers;
use App\Models\Concerns\HasSuggestionAlert;
use App\Models\Concerns\HasUser;
use App\Models\Concerns\Hooks\HasSuggestionHooks;
use App\Services\ContentSanitizerService;
use App\Traits\CleansAttachedFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\HasNotifyEvents;


class Suggestion extends Model
{
    use HasMenuState,
        HasFactory,
        HasModelCache,
        HasReminders,
        HasStageHelpers,
        HasSuggestionAlert,
        CleansAttachedFiles,
        HasNotifyEvents,
        HasUser,
        HasSuggestionHooks;


    public const PURPOSES = [
        'cost' => 'کاهش هزینه',
        'time' => 'کاهش زمان',
        'workload' => 'کاهش بار کاری',
        'sales' => 'افزایش فروش',
        'profit' => 'افزایش سود',
    ];

    public const PRIORITIES = [
        'low' => 'کم',
        'medium' => 'متوسط',
        'high' => 'زیاد',
    ];
    public const RULES = [
        'simplify' => 'سادگی فرآیند',
        'prioritize' => 'اولویت‌بندی',
        'collaborate' => 'همکاری تیمی',
        'boost' => 'افزایش انگیزه',
    ];
    public const STAGES = [
        'pending' => 'ارسال شده',
        'team_remarks' => 'منتظر نظر واحد پیشنهاددهنده',
        'dept_remarks' => 'منتظر نظر واحدهای مرتبط',
        'awaiting_decision' => 'منتظر تصمیم نهایی',
        'accepted' => 'پذیرفته‌شده',
        'rejected' => 'ردشده',
        'under_review' => 'نیازمند تکمیل',
        'closed' => 'پایان‌یافته',
    ];
    public const STAGE_ICONS = [
        'pending' => '🕒',
        'team_remarks' => '💬',
        'dept_remarks' => '📝',
        'awaiting_decision' => '🤔',
        'accepted' => '😊',
        'rejected' => '😔',
        'under_review' => '🔍',
        'closed' => '🔒',
    ];

    protected $fillable = [
        'title',
        'description',
        'departments',
        'purpose',
        'rule',
        'attachment',
        'stage',
        'self_fill',
        'abort',
        'priority',
        'comments',
        'user_id'
    ];

    public static function countAborted(): int
    {
        return self::where('abort', true)->count();
    }

    public static function countAttachment()
    {
        return self::whereNotNull('attachment')->count();
    }

    public static function countClosed()
    {
        return self::where('stage', 'closed')->count();
    }

    public static function countPending()
    {
        return self::whereNotIn('stage', ['accepted', 'rejected', 'closed'])->count();
    }

    public static function countSelfFilled()
    {
        return self::where('self_fill', true)->count();
    }

    public static function countStage($stage)
    {
        return self::where('stage', $stage)->count();
    }

    public function inProcessReviews()
    {
        return $this->hasMany(Review::class)
            ->where('department_id', 'MA')
            ->whereNotNull('referral');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'suggestion_id', 'id');
    }

    public function scopeForDepartment(Builder $query, string $code): Builder
    {
        return $query->whereJsonContains('departments', $code);
    }

    public function scopeVisibleTo(Builder $query, ?User $user = null): Builder
    {
        $user ??= auth()->user();

        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isSeniorDecisionMaker()) {
            return $query;
        }

        $deptId = $user->profile?->department_id;

        return $query->where(function (Builder $q) use ($user, $deptId) {
            $q->where($this->qualifyColumn('user_id'), $user->id);

            if ($deptId) {
                $q->orWhereJsonContains('departments', $deptId)
                    ->orWhereHas('reviews', fn ($r) => $r
                        ->where('department_id', 'MA')
                        ->whereJsonContains('referral', $deptId)
                    );
            }
        });
    }

    public function scopeWithReviewCounts(Builder $query): Builder
    {
        return $query->withCount([
            'reviews as agree_count' => fn($q) => $q->where('feedback', 'agree'),
            'reviews as neutral_count' => fn($q) => $q->where('feedback', 'neutral'),
            'reviews as disagree_count' => fn($q) => $q->where('feedback', 'disagree'),
        ]);
    }

    public static function notifyFields(): array
    {
        return [
            'stage' => SuggestionStage::class,
            'priority' => ['low' => 'کم', 'medium' => 'متوسط', 'high' => 'زیاد'],
        ];
    }

    public static function cachedAttention(User $user): array
    {
        return static::cachedForUser((int) $user->id, 'attention', static function () use ($user): array {
            $row = static::attentionRequired($user)
                ->selectRaw('count(*) as c, max(updated_at) as m')
                ->first();

            return ['active' => (int) $row->c > 0, 'rev' => "{$row->c}|{$row->m}"];
        });
    }

    protected function casts(): array
    {
        return [
            'self_fill' => 'boolean',
            'abort' => 'boolean',
            'departments' => 'array',
            'purpose' => 'array',
            'rule' => 'array',
        ];
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            set: fn(?string $value): ?string => ContentSanitizerService::clean($value),
        );
    }
}
