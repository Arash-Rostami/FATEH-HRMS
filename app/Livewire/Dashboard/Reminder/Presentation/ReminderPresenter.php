<?php

namespace App\Livewire\Dashboard\Reminder\Presentation;

use App\Models\DMS;
use App\Models\Media;
use App\Models\Project;
use App\Models\Reminder;
use App\Models\Reservation;
use App\Models\Suggestion;
use App\Models\Task;
use App\Models\Ticket;
use App\Traits\Livewire\RiskEscalationChip;
use Illuminate\Database\Eloquent\Model;

class ReminderPresenter
{
    use RiskEscalationChip;

    public function __construct(
        protected Reminder $reminder
    ) {
    }

    public static function triggerFor(Model $for, string $variant): array
    {
        $looks = [
            'corner' => [
                'base' => 'relative z-20 flex h-6 w-6 items-center justify-center rounded-lg transition-all duration-200 active:scale-95',
                'on' => 'opacity-100 text-[var(--md-sys-color-primary)]',
                'off' => 'row-reveal text-[var(--md-sys-color-on-surface-variant)]',
                'dot' => '-top-1 -right-1 w-2 h-2',
            ],
            'inline' => [
                'base' => 'relative w-6 h-6 p-0 rounded-lg flex items-center justify-center transition-all duration-200 active:scale-95',
                'on' => 'opacity-100 pointer-events-auto text-[var(--md-sys-color-primary)]',
                'off' => 'row-reveal text-[var(--md-sys-color-on-surface-variant)] hover:bg-[var(--md-sys-color-surface-container-high)] hover:text-[var(--md-sys-color-on-surface)]',
                'dot' => '-top-0.5 -right-0.5 w-1.5 h-1.5',
            ],
        ];
        $type = $for->getMorphClass();
        $id = $for->getKey();
        $mine = Reminder::openForUser((int) auth()->id())
            ->filter(fn (Reminder $reminder) => $reminder->remindable_type === $type && $reminder->remindable_id == $id);

        return [
            'key' => class_basename($type) . '-' . $id,
            'token' => Reminder::hostToken($type, $id),
            'due' => $mine->isEmpty() ? null : $mine->filter->isBadgeDue()->count(),
            'look' => $looks[$variant] ?? null,
        ];
    }

    public static function filterOptions(): array
    {
        return [
            'active' => 'همهٔ فعال‌ها',
            'today' => 'امروز',
            'overdue' => 'دیرکرد',
            'week' => 'این هفته',
            'snoozed' => 'اعلان خاموش',
            'completed' => 'انجام‌شده',
        ];
    }

    public static function columns(): array
    {
        return [
            ['label' => 'عنوان', 'align' => 'text-right'],
            ['label' => 'سررسید', 'align' => 'text-center'],
            ['label' => 'تکرار', 'align' => 'text-center'],
            ['label' => 'روش اطلاع‌رسانی', 'align' => 'text-center'],
            ['label' => 'اقدامات', 'align' => 'text-center'],
        ];
    }

    public static function snoozePresets(): array
    {
        return [
            '1h' => '۱ ساعت دیگر',
            'tonight' => 'امشب',
            'tomorrow' => 'فردا',
            'nextweek' => 'هفته بعد',
        ];
    }

    private static function smsToggle(): array
    {
        $missing = blank(auth()->user()?->sms_number);

        return [
            'name' => 'form.smsEnabled',
            'label' => $missing ? 'پیامک (شمارهٔ موبایل ثبت نشده)' : 'پیامک',
            'disabled' => $missing,
        ];
    }

    public static function channelToggles(bool $scoped = true): array
    {
        return array_values(array_filter([
            tenantOff('notify:mail') ? null : ['name' => 'form.emailEnabled', 'label' => 'ایمیل'],
            tenantOff('notify:sms') ? null : static::smsToggle(),
            ['name' => 'form.inAppBadge', 'label' => $scoped ? 'نشانگر منو' : 'نشانگر منو (فقط مورد مرتبط)', 'disabled' => ! $scoped],
            ['name' => 'form.inAppNudge', 'label' => 'پیام اعلانات'],
            ['name' => 'form.inAppEdge', 'label' => 'پیام ثابت صفحه'],
        ]));
    }

    public function channelBadges(): array
    {
        $channels = $this->reminder->channels ?? [];
        $badges = [];

        if (in_array('email', $channels, true) && ! tenantOff('notify:mail')) {
            $badges[] = ['icon' => 'mail', 'label' => 'ایمیل'];
        }

        if (in_array('sms', $channels, true) && ! tenantOff('notify:sms')) {
            $badges[] = ['icon' => 'sms', 'label' => 'پیامک'];
        }

        foreach ([
                     'badge' => ['badge', 'نشانگر منو'],
                     'nudge' => ['campaign', 'پیام اعلانات'],
                     'edge' => ['push_pin', 'پیام ثابت صفحه'],
                 ] as $signal => [$icon, $label]) {
            if (Reminder::channelEnabled($channels, $signal)) {
                $badges[] = ['icon' => $icon, 'label' => $label];
            }
        }

        return $badges;
    }

    public function hostIcon(): string
    {
        return static::hostIconFor($this->reminder->remindable_type);
    }

    public static function hostIconFor(?string $remindableType): string
    {
        return match ($remindableType) {
            Task::class => 'dashboard',
            Ticket::class => 'support_agent',
            Project::class => 'workspaces',
            DMS::class => 'description',
            Reservation::class => 'event',
            Media::class => 'video_library',
            Suggestion::class => 'lightbulb',
            default => 'public',
        };
    }

    public function hostLabel(): string
    {
        $type = $this->reminder->remindable_type;

        if ($type === null) {
            return 'عمومی';
        }

        $label = match ($type) {
            Task::class => 'وظیفه',
            Ticket::class => 'تیکت',
            Project::class => 'پروژه',
            DMS::class => 'سند',
            Reservation::class => 'رزرو',
            Media::class => 'رسانه',
            Suggestion::class => 'پیشنهاد',
            default => 'مورد',
        };

        return $label . ' #' . convertToPersian((string) $this->reminder->remindable_id);
    }

    public function statusTimingLabel(): ?string
    {
        if ($completedAt = $this->reminder->completed_at) {
            return 'در ' . toJalali($completedAt, 'Y/m/d H:i');
        }

        $snoozedUntil = $this->reminder->snoozed_until;

        if ($snoozedUntil && $snoozedUntil->isFuture()) {
            return 'اعلان خاموش تا ' . toJalali($snoozedUntil, 'Y/m/d H:i');
        }

        return null;
    }

    public function dueLabel(): string
    {
        if ($this->reminder->completed_at) {
            return 'انجام شد';
        }

        $due = $this->reminder->due_at;

        if ($due->isPast()) {
            return $due->isToday()
                ? 'دیرکرد امروز، ' . toJalali($due, 'H:i')
                : 'دیرکرد ' . convertToPersian((int) $due->copy()->startOfDay()->diffInDays(today())) . ' روز';
        }

        if ($due->isToday()) {
            return 'امروز، ' . toJalali($due, 'H:i');
        }

        if ($due->isTomorrow()) {
            return 'فردا، ' . toJalali($due, 'H:i');
        }

        if ($due->lte(now()->addDays(7))) {
            return toJalali($due, 'l j F');
        }

        return toJalali($due, 'j F Y');
    }

    public function toneClasses(): string
    {
        return $this->riskToneClasses($this->tone());
    }

    public function statusIcon(): string
    {
        if ($this->reminder->completed_at) {
            return 'check_circle';
        }

        $due = $this->reminder->due_at;

        if ($due->isPast()) {
            return 'error';
        }

        if ($due->isToday()) {
            return 'today';
        }

        return 'event';
    }

    public function recurLabel(): string
    {
        return $this->reminder->recurs->label();
    }

    private function tone(): string
    {
        if ($this->reminder->completed_at) {
            return 'success';
        }

        $due = $this->reminder->due_at;

        if ($due->isPast()) {
            return 'error';
        }

        if ($due->isToday()) {
            return 'warning';
        }

        return 'success';
    }
}
