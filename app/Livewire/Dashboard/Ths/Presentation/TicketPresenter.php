<?php

namespace App\Livewire\Dashboard\Ths\Presentation;

use App\Enums\TicketPriority;
use App\Livewire\Dashboard\Ths\Actions\AssignTicketAction;
use App\Livewire\Dashboard\Ths\Actions\ReleaseTicketAction;
use App\Livewire\Dashboard\Ths\Actions\RerouteTicketAction;
use App\Models\Department;
use App\Models\Reply;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Ticket\TicketInsightsService;
use App\Traits\Livewire\FormatsMeters;
use App\Traits\Livewire\RiskEscalationChip;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Arr;

class TicketPresenter
{
    use FormatsMeters;
    use RiskEscalationChip;

    private const STATUS_ORDER = ['open', 'in-progress', 'closed'];

    private const QUICK_REPLIES = ['در حال بررسی هستم', 'لطفاً اطلاعات بیشتری ارسال کنید', 'مشکل برطرف شد؛ لطفاً تأیید کنید'];

    private const BALL_TONES = [
        'mine' => ['bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]', 'bg-[var(--md-sys-color-primary)] text-[var(--md-sys-color-on-primary)]'],
        'wait' => ['bg-[var(--md-sys-color-surface-container-low)] text-[var(--md-sys-color-on-surface)]', 'bg-[var(--md-sys-color-surface-container-highest)] text-[var(--md-sys-color-on-surface-variant)]'],
        'rate' => ['bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]', 'bg-[var(--md-sys-color-tertiary)] text-[var(--md-sys-color-on-tertiary)]'],
        'closed' => ['bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]', 'bg-[var(--md-sys-color-secondary)] text-[var(--md-sys-color-on-secondary)]'],
        'error' => ['bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]', 'bg-[var(--md-sys-color-error)] text-[var(--md-sys-color-on-error)]'],
    ];

    private const SYSTEM_ENTRIES = [
        'assign' => ['person_add', 'bg-[color-mix(in_srgb,var(--md-sys-color-primary-container)_60%,transparent)] text-[var(--md-sys-color-on-primary-container)]'],
        'reroute' => ['alt_route', 'bg-[color-mix(in_srgb,var(--md-sys-color-tertiary-container)_70%,transparent)] text-[var(--md-sys-color-on-tertiary-container)]'],
        'release' => ['undo', 'bg-[color-mix(in_srgb,var(--md-sys-color-warning-container)_80%,transparent)] text-[var(--md-sys-color-on-warning-container)]'],
    ];

    private const SNAPSHOT_KEYS = [
        'id', 'request_type', 'request_area', 'request_subject', 'description', 'additional_notes', 'priority', 'status',
        'requester_id', 'assigned_to', 'completion_deadline', 'completion_date', 'satisfaction_score', 'action_result',
        'created_at', 'requester_files', 'assignee_files', 'requester', 'assignee', 'replies_count',
    ];

    public function snapshot(Ticket $ticket): array
    {
        $snapshot = Arr::only($ticket->attributesToArray(), self::SNAPSHOT_KEYS);
        $snapshot['extra'] = Arr::only($ticket->extra ?? [], ['target_department']);
        $snapshot['requester'] = $ticket->requester?->only(['id', 'name']);
        $snapshot['assignee'] = $ticket->assignee?->only(['id', 'name']);
        $snapshot['requester_files'] = $this->fileUrls($snapshot['requester_files'] ?? []);
        $snapshot['assignee_files'] = $this->fileUrls($snapshot['assignee_files'] ?? []);
        $snapshot['target_department_code'] = $ticket->targetDepartment?->code ?? $ticket->effectiveTargetDepartment();
        $snapshot['timeline'] = app(TicketInsightsService::class)->ticketTimeline($ticket);

        $ticket->loadMissing('assignee.profile', 'requester.profile');
        $snapshot['requester_avatar'] = $this->avatarUrl($ticket->requester);
        $snapshot['assignee_avatar'] = $this->avatarUrl($ticket->assignee);

        return $snapshot;
    }

    private function avatarUrl(?User $user): ?string
    {
        return $user ? ($user->getProfileImageUrl() ?? $user->getInitialsAvatarUrl()) : null;
    }

    private function fileUrls(array $files): array
    {
        return array_map(
            fn ($file) => [...(array) $file, 'file_url' => Ticket::resolvePublicAssetUrl($file['file'] ?? null)],
            $files,
        );
    }

    public function formatId(?array $ticket): string
    {
        if (!$ticket) return '';

        $prefix = $ticket['extra']['target_department'] ?? 'T';

        return sprintf('%s-%s-%04d', strtoupper($prefix), Carbon::parse($ticket['created_at'])->format('ym'), (int) $ticket['id']);
    }

    public function isImagePath(?string $path): bool
    {
        return in_array(strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'], true);
    }

    public function priorityMeta(string $priority): ?array
    {
        return match ($priority) {
            'low'    => ['color' => 'text-[var(--md-sys-color-primary)]', 'bg' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]', 'icon' => 'low_priority', 'title' => TicketPriority::Low->getLabel()],
            'medium' => ['color' => 'text-[var(--md-sys-color-secondary)]', 'bg' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]', 'icon' => 'drag_handle', 'title' => TicketPriority::Medium->getLabel()],
            'high'   => ['color' => 'text-[var(--md-sys-color-error)]', 'bg' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]', 'icon' => 'priority_high', 'title' => TicketPriority::High->getLabel()],
            default  => null,
        };
    }

    public function statusMeta(string $status): ?array
    {
        return match ($status) {
            'open'        => ['icon' => 'pending', 'textColor' => 'text-[var(--md-sys-color-primary)]', 'bg' => 'bg-[var(--md-sys-color-primary-container)]', 'title' => 'باز', 'pulse' => true, 'spin' => false],
            'in-progress' => ['icon' => 'sync', 'textColor' => 'text-[var(--md-sys-color-tertiary)]', 'bg' => 'bg-[var(--md-sys-color-tertiary-container)]', 'title' => 'در حال بررسی', 'pulse' => false, 'spin' => true],
            'closed'      => ['icon' => 'check_circle', 'textColor' => 'text-[var(--md-sys-color-secondary)]', 'bg' => 'bg-[var(--md-sys-color-secondary-container)]', 'title' => 'بسته‌شده', 'pulse' => false, 'spin' => false],
            default       => null,
        };
    }

    public function formatTimestamp(?array $ticket, string $col): string
    {
        if (!$ticket || !isset($ticket[$col])) return 'نامشخص';
        $at = Carbon::parse($ticket[$col]);

        return $at->diffInDays(Carbon::now()) >= 30 ? toJalali($at, 'j F Y') : toJalaliRelative($at);
    }

    public function replyTime(?CarbonInterface $at): string
    {
        $at = $at?->copy()->setTimezone(config('app.timezone'));

        return $at ? toJalali($at, $at->isToday() ? 'H:i' : 'Y/m/d H:i') : '';
    }

    public function requestAreaLabel(?string $requestType, ?string $requestArea, ?string $department = null): string
    {
        return Ticket::getCustomRequestAreaLabel($requestType, $requestArea, $department) ?: '—';
    }

    public function requestTypeLabel(?string $requestType, ?string $department = null): string
    {
        return Ticket::getCustomRequestTypeLabel($requestType, $department) ?: '—';
    }

    public function typicalHint(array $map, ?string $type, ?string $area): ?string
    {
        $days = filled($area) ? app(TicketInsightsService::class)->typicalCloseDays($map, $type, $area) : null;

        return $days ? __('resources/ths/strings.insight.typical_create', ['days' => convertToPersian($days)]) : null;
    }

    public function requestAreaIcon(?string $area, ?string $department = null, string $fallback = 'location_on'): string
    {
        return $area ? Ticket::getCustomMaterialIconForArea($area, $department) : $fallback;
    }

    public function deadlineChip(DateTimeInterface|string|null $deadline, DateTimeInterface|string|null $completionDate, string $status): ?array
    {
        if (!$deadline) {
            return null;
        }

        $deadlineAt = Carbon::parse($deadline);
        $reference = $completionDate ? Carbon::parse($completionDate) : now();
        $diff = $reference->diff($deadlineAt);
        $duration = convertToPersian($diff->days) . ' روز و ' . convertToPersian($diff->h) . ' ساعت';
        $isLate = $reference->gt($deadlineAt);

        if ($completionDate) {
            return [
                'icon' => $isLate ? 'event_busy' : 'check_circle',
                'text' => $isLate ? "با تأخیر: {$duration}" : "پیش از موعد: {$duration}",
                'classes' => $this->riskToneClasses($isLate ? 'error' : 'success'),
            ];
        }

        if ($status === 'closed') {
            return null;
        }

        return [
            'icon' => $isLate ? 'event_busy' : 'schedule',
            'text' => $isLate ? "سررسید گذشته: {$duration}" : "تا سررسید: {$duration}",
            'classes' => $this->riskToneClasses($isLate ? 'error' : ($diff->days < 1 ? 'warning' : 'success')),
        ];
    }

    public function statusSteps(string $currentStatus, array $ticket = []): array
    {
        $currentIndex = array_search($currentStatus, self::STATUS_ORDER, true);
        $currentIndex = $currentIndex === false ? 0 : $currentIndex;
        $withdrawn = $this->isWithdrawn($ticket);

        $steps = [];

        foreach (self::STATUS_ORDER as $index => $status) {
            $meta = $this->statusMeta($status);
            $state = match (true) {
                $index < $currentIndex => 'done',
                $index === $currentIndex => $withdrawn ? 'error' : 'active',
                default => 'upcoming',
            };

            $steps[] = [
                'icon' => $withdrawn && $status === 'closed' ? 'cancel' : ($meta['icon'] ?? 'circle'),
                'label' => $withdrawn && $status === 'closed' ? 'لغو شده' : ($meta['title'] ?? $status),
                'state' => $state,
                'meta' => $this->stepMeta($status, $ticket),
            ];
        }

        return $steps;
    }

    public function statusTone(string $status): string
    {
        return match ($status) {
            'open' => 'primary',
            'in-progress' => 'tertiary',
            'closed' => 'secondary',
            default => 'neutral',
        };
    }

    public function aiLimits(): array
    {
        $max = (int) config('ai.ticket.input_max');

        return [
            'subject' => min($max, (int) config('ai.ticket.subject_max')),
            'description' => min($max, (int) config('ai.ticket.description_max')),
        ];
    }

    public function quickReplies(): array
    {
        return self::QUICK_REPLIES;
    }

    public function departmentLabel(?string $code): string
    {
        return ($code ? Department::getCachedModels()->get($code)?->displayLabel() : null)
            ?? __('resources/ths/strings.fields.target_department_default');
    }

    public function replyKind(Reply|array $reply): string
    {
        $body = (string) (is_array($reply) ? ($reply['body'] ?? '') : $reply->body);

        return match (true) {
            str_starts_with($body, AssignTicketAction::REPLY_PREFIX) => 'assign',
            str_starts_with($body, RerouteTicketAction::REPLY_PREFIX) => 'reroute',
            str_starts_with($body, ReleaseTicketAction::REPLY_PREFIX) => 'release',
            default => 'reply',
        };
    }

    public function systemEntryMeta(string $kind): ?array
    {
        return isset(self::SYSTEM_ENTRIES[$kind])
            ? ['icon' => self::SYSTEM_ENTRIES[$kind][0], 'classes' => self::SYSTEM_ENTRIES[$kind][1]]
            : null;
    }

    private const EFFECTIVENESS = ['5' => 'بسیار مؤثر', '4' => 'مؤثر', '3' => 'خنثی', '2' => 'کم‌اثر', '1' => 'بی‌اثر'];

    public function closingState(Ticket $ticket, bool $canSetEffectiveness): array
    {
        $effectiveness = $ticket->effectiveness;
        $score = (int) $ticket->satisfaction_score;
        $isRequester = $ticket->requester_id === auth()->id();
        $level = (int) $effectiveness;

        return [
            'effectiveness' => $effectiveness,
            'score' => $score,
            'isRequester' => $isRequester,
            'comment' => $ticket->extra['satisfaction_comment'] ?? null,
            'effectLabels' => self::EFFECTIVENESS,
            'effectSummary' => isset(self::EFFECTIVENESS[$effectiveness])
                ? str_repeat('★', $level) . str_repeat('☆', 5 - $level) . ' — ' . self::EFFECTIVENESS[$effectiveness]
                : '—',
            'showEffectiveness' => $canSetEffectiveness || $effectiveness,
            'showRating' => $score > 0 || ($ticket->status === 'closed' && $isRequester),
        ];
    }

    public function dayLabel(?CarbonInterface $date): string
    {
        return match (true) {
            $date === null => '—',
            $date->isToday() => 'امروز',
            $date->isYesterday() => 'دیروز',
            default => toJalali($date, 'j F Y'),
        };
    }

    public function requesterLabel(array $ticket): string
    {
        return ($ticket['requester_id'] ?? null) === auth()->id() ? 'شما' : ($ticket['requester']['name'] ?? '—');
    }

    public function fileName(array $file): string
    {
        return $file['name'] ?? basename((string) ($file['file'] ?? ''));
    }

    public function infoState(array $ticket): array
    {
        return [
            'sm' => $this->statusMeta($ticket['status']),
            'pm' => $this->priorityMeta($ticket['priority']),
            'deptCode' => $ticket['target_department_code'] ?? null,
            'deadlineChip' => $this->deadlineChip($ticket['completion_deadline'] ?? null, $ticket['completion_date'] ?? null, $ticket['status']),
            'ring' => $this->deadlineRing($ticket),
            'timeline' => $ticket['timeline'] ?? [],
            'isRequester' => ($ticket['requester_id'] ?? null) === auth()->id(),
            'files' => [
                ...array_map(fn ($f) => [...$f, 'by' => 'درخواست‌دهنده', 'group' => 'requester'], $ticket['requester_files'] ?? []),
                ...array_map(fn ($f) => [...$f, 'by' => 'مسئول رسیدگی', 'group' => 'assignee'], $ticket['assignee_files'] ?? []),
            ],
            'score' => (int) ($ticket['satisfaction_score'] ?? 0),
        ];
    }

    public function deadlineRing(array $ticket): ?array
    {
        if (empty($ticket['completion_deadline']) || empty($ticket['created_at'])) {
            return null;
        }

        $created = Carbon::parse($ticket['created_at']);
        $deadline = Carbon::parse($ticket['completion_deadline']);
        $closed = ($ticket['status'] ?? null) === 'closed';
        $reference = !empty($ticket['completion_date']) ? Carbon::parse($ticket['completion_date']) : ($closed ? null : now());
        $late = $reference !== null && $reference->gt($deadline);
        $total = max(1, (int) $created->diffInSeconds($deadline, false));
        $percent = $closed || $reference === null
            ? 100
            : (int) round(min(100, max(0, (int) $created->diffInSeconds($reference, false) / $total * 100)));

        return [
            'percent' => $percent,
            'late' => $late,
            'label' => $closed ? ($late ? '!' : '✓') : convertToPersian($percent) . '٪',
            'color' => match (true) {
                $late => 'var(--md-sys-color-error)',
                $closed => 'var(--md-sys-color-success)',
                $percent >= 75 => 'var(--md-sys-color-warning)',
                default => 'var(--md-sys-color-primary)',
            },
        ];
    }

    public function ballState(array $ticket, ?User $user): array
    {
        $status = $ticket['status'] ?? 'open';
        $timeline = $ticket['timeline'] ?? [];
        $isRequester = $user !== null && (int) ($ticket['requester_id'] ?? 0) === $user->id;
        $isAssignee = $user !== null && (int) ($ticket['assigned_to'] ?? 0) === $user->id;
        $dept = $ticket['target_department_code'] ?? null;
        $freeQueue = $status === 'open' && $dept && Department::freeAssignment($dept)
            && $user !== null && $user->isVisibleOnBoard();
        $isHead = $user !== null && $dept && $user->isHeadOfDepartment($dept);
        $canAssign = $user !== null && ($isRequester ? $isHead : (
            $isHead
            || $user->hasElevatedRole()
            || ($freeQueue && (string) ($user->profile?->department_id ?? '') === $dept)
        ));

        return match (true) {
            $this->isWithdrawn($ticket) => $this->ball('error', 'cancel', 'لغو شد', 'درخواست‌دهنده این تیکت را لغو کرده است.'),
            $status === 'closed' && $isRequester && !($ticket['satisfaction_score'] ?? 0) => $this->ball('rate', 'star', 'لطفاً ارزیابی کنید', 'نظر شما کیفیت پشتیبانی را بهتر می‌کند.', ['ثبت ارزیابی', 'rate']),
            $status === 'closed' => $this->ball('closed', 'check_circle', 'بسته شد', implode(' · ', array_filter([
                !empty($ticket['completion_date']) ? 'در ' . toJalali($ticket['completion_date'], 'j F Y') : null,
                $this->deadlineChip($ticket['completion_deadline'] ?? null, $ticket['completion_date'] ?? null, $status)['text'] ?? null,
            ]))),
            $status === 'in-progress' && $isAssignee => $this->ball('mine', 'sports_score', 'نوبت شماست — پاسخ دهید یا ببندید', $timeline['response'] ?? null, ['پاسخ', 'response']),
            $status === 'in-progress' => $this->ball('wait', 'person', 'در حال رسیدگی توسط ' . ($ticket['assignee']['name'] ?? '—'), $timeline['response'] ?? null),
            $canAssign => $this->ball('mine', 'person_add', 'مسئول رسیدگی را انتخاب کنید', 'تا تعیین مسئول، تیکت در صف این واحد می‌ماند.', ['تعیین مسئول', 'response']),
            $freeQueue => $this->ball('wait', 'hourglass_top', 'در صف واحد؛ اعضای این واحد می‌توانند رسیدگی را به عهده بگیرند', $timeline['typical'] ?? null),
            default => $this->ball('wait', 'hourglass_top', 'در انتظار تعیین مسئول توسط مدیر واحد', $timeline['typical'] ?? null),
        };
    }

    private function ball(string $tone, string $icon, string $title, ?string $sub, ?array $cta = null): array
    {
        return [
            'tone' => $tone,
            'icon' => $icon,
            'title' => $title,
            'sub' => $sub ?: null,
            'cta' => $cta,
            'classes' => self::BALL_TONES[$tone][0],
            'iconClasses' => self::BALL_TONES[$tone][1],
        ];
    }

    private function isWithdrawn(array $ticket): bool
    {
        return ($ticket['status'] ?? null) === 'closed' && ($ticket['action_result'] ?? null) === Ticket::WITHDRAWN_RESULT;
    }

    private function stepMeta(string $status, array $ticket): ?string
    {
        return match ($status) {
            'open' => !empty($ticket['created_at']) ? toJalali($ticket['created_at'], 'j F Y') : null,
            'in-progress' => !empty($ticket['completion_deadline']) ? 'مهلت: ' . toJalali($ticket['completion_deadline'], 'j F Y') : null,
            default => !empty($ticket['completion_date']) ? toJalali($ticket['completion_date'], 'j F Y') : null,
        };
    }
}
