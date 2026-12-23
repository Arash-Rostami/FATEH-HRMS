<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Concerns\HasDailyQuota;
use App\Models\Concerns\HasMenuState;
use App\Models\Concerns\HasPublicAssetUrl;
use App\Models\Concerns\HasReminders;
use App\Models\Concerns\HasReplies;
use App\Models\Concerns\HasTicketCountHelpers;
use App\Models\Concerns\HasTicketOptions;
use App\Models\Concerns\HasTicketRouting;
use App\Models\Concerns\HasUrgencyState;
use App\Traits\CleansAttachedFiles;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Concerns\HasNotifyEvents;
use App\Models\Concerns\Hooks\HasTicketHooks;

class Ticket extends Model
{
    use HasFactory,
        HasMenuState,
        HasPublicAssetUrl,
        HasReplies,
        HasTicketCountHelpers,
        HasTicketOptions,
        HasTicketRouting,
        CleansAttachedFiles,
        HasReminders,
        HasNotifyEvents,
        HasUrgencyState,
        HasDailyQuota,
        HasTicketHooks;

    public const MENU_STATE_EVENTS = ['created', 'updated', 'deleted'];

    public const WITHDRAWN_RESULT = 'لغو توسط درخواست‌کننده';

    protected $fillable = [
        'requester_id',
        'request_type',
        'request_area',
        'request_subject',
        'description',
        'priority',
        'attachment',
        'additional_notes',
        'assigned_to',
        'completion_deadline',
        'completion_date',
        'action_result',
        'status',
        'effectiveness',
        'satisfaction_score',
        'requester_files',
        'assignee_files',
        'extra',
    ];

    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }

    protected static function quotaFeature(): string
    {
        return 'ticket';
    }

    public static function notifyExcept(): array
    {
        return ['requester_files', 'assignee_files', 'attachment'];
    }

    public static function notifyFields(): array
    {
        return [
            'extra.target_department' => 'department',
            'extra.department' => 'department',
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'requester_id' => 'user',
            'assigned_to' => 'user',
            'effectiveness' => [
                '5' => '★★★★★ — بسیار مؤثر',
                '4' => '★★★★☆ — مؤثر',
                '3' => '★★★☆☆ — خنثی',
                '2' => '★★☆☆☆ — کم‌اثر',
                '1' => '★☆☆☆☆ — بی‌اثر',
            ],
        ];
    }

    public function composeActionResultFromReplies(): string
    {
        return $this->replies()
            ->with('user:id,name')
            ->get()
            ->map(fn(Reply $reply) => sprintf(
                '%s (%s): %s',
                $reply->user?->name ?? '—',
                toJalali($reply->created_at, 'Y/m/d H:i'),
                $reply->body,
            ))
            ->implode("\n");
    }

    protected function department(): Attribute
    {
        return Attribute::make(get: fn(): ?Department => $this->departmentId ? Department::getCachedModels()->get($this->departmentId) : null);
    }

    public static function isClosingStatus(mixed $status): bool
    {
        return ($status instanceof BackedEnum ? $status->value : $status) === 'closed';
    }

    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requester_id'); }

    public function scopeSearchTerm(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), fn(Builder $q) => $q->where(function (Builder $sub) use ($term) {
            $like = '%' . addcslashes($term, '\\%_') . '%';
            $sub->where('request_subject', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereRaw("CONCAT(UPPER(COALESCE(NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(extra, '$.target_department')), ''), 'null'), 'T')), '-', DATE_FORMAT(created_at, '%y%m'), '-', LPAD(id, GREATEST(4, LENGTH(id)), '0')) LIKE ?", [$like]);
        }));
    }

    protected function targetDepartment(): Attribute
    {
        return Attribute::make(get: fn(): ?Department => $this->targetDepartmentId ? Department::getCachedModels()->get($this->targetDepartmentId) : null);
    }

    protected function casts(): array
    {
        return [
            'extra' => 'array',
            'completion_deadline' => 'datetime',
            'completion_date' => 'datetime',
            'satisfaction_score' => 'float',
            'requester_files' => 'array',
            'assignee_files' => 'array',
        ];
    }

    protected function departmentId(): Attribute
    {
        return Attribute::make(get: fn(): ?string => $this->extra['department'] ?? null)->shouldCache();
    }

    protected function priority(): Attribute
    {
        return Attribute::make(
            set: function (mixed $value): string {
                $v = strtolower($value instanceof BackedEnum ? $value->value : (is_scalar($value) ? (string)$value : ''));
                return in_array($v, ['low', 'medium', 'high'], true) ? $v : 'low';
            }
        );
    }

    protected function requestType(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value): string => $value instanceof BackedEnum ? (string)$value->value : (is_scalar($value) ? (string)$value : '')
        );
    }

    protected function satisfactionScore(): Attribute
    {
        return Attribute::make(
            set: fn(mixed $value): ?float => is_numeric($value) && $value >= 0 && $value <= 5 ? (float)$value : null
        );
    }

    protected function status(): Attribute
    {
        return Attribute::make(
            set: function (mixed $value): string {
                $v = strtolower($value instanceof BackedEnum ? $value->value : (is_scalar($value) ? (string)$value : ''));
                return in_array($v, ['open', 'closed', 'in-progress'], true) ? $v : 'open';
            }
        );
    }

    protected function targetDepartmentId(): Attribute
    {
        return Attribute::make(get: fn(): ?string => $this->extra['target_department'] ?? null);
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::make(get: fn(): string => static::getCustomRequestTypeLabel($this->request_type, $this->effectiveTargetDepartment()));
    }

    protected function areaLabel(): Attribute
    {
        return Attribute::make(get: fn(): string => static::getCustomRequestAreaLabel($this->request_type, $this->request_area, $this->effectiveTargetDepartment()));
    }

    protected function urgencyExemptState(): ?array
    {
        return $this->status === 'closed'
            ? ['score' => 0.0, 'kind' => null, 'label' => null]
            : null;
    }

    protected function urgencyDeadline(): ?CarbonInterface
    {
        return $this->completion_deadline;
    }

    protected function urgencyPriorityFloor(): float
    {
        return match ($this->priority) {
            'high' => 0.55,
            default => 0.0,
        };
    }
}
