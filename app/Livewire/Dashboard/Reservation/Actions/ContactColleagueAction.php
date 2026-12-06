<?php

namespace App\Livewire\Dashboard\Reservation\Actions;

use App\Enums\ReservationStatus;
use App\Models\Message;
use App\Models\NotifyLog;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Notify\Channels\SmsChannel;
use Exception;
use Illuminate\Support\Facades\RateLimiter;

class ContactColleagueAction
{

    public const PRESETS = [
        'contact' => [
            'icon' => 'call',
            'label' => 'تماس با من',
            'body' => 'سلام. دربارهٔ رزرو «:resource» در تاریخ :date می‌خواهم هماهنگ کنم. لطفاً هر وقت فرصت داشتید با من تماس بگیرید.',
        ],

        'move' => [
            'icon' => 'sync_alt',
            'label' => 'جابه‌جایی رزرو',
            'body' => 'سلام. در تاریخ :date به «:resource» نیاز دارم. اگر امکان دارد، زمان یا محل رزروتان را تغییر دهید. ممنون از همکاری شما.',
        ],

        'need' => [
            'icon' => 'front_hand',
            'label' => 'درخواست لغو رزرو',
            'body' => 'سلام. در تاریخ :date به «:resource» نیاز دارم. اگر دیگر از آن استفاده نمی‌کنید، لطفاً رزروتان را لغو کنید تا دیگران بتوانند آن را رزرو کنند. ممنونم.',
        ],
    ];


    public bool $smsDelivered = true;

    public function execute(Reservation $reservation, User $sender, string $preset, ?SmsChannel $sms = null): Message
    {
        $this->assertSenderActive($sender);

        if (! isset(self::PRESETS[$preset])) {
            throw new Exception('یکی از پیام‌های آماده را دوباره انتخاب کنید.');
        }

        $recipient = $this->recipientFor($reservation, $sender);

        $this->throttle($sender);

        if ($sms !== null) {
            $this->assertSmsReachable($recipient, $sms, $sender);
        }

        $message = Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'body' => strtr(self::PRESETS[$preset]['body'], [
                ':resource' => $reservation->resource?->name ?? '—',
                ':date' => convertToPersian(toJalali($reservation->start_time, 'j F')),
            ]),
        ]);

        if ($sms !== null) {
            $this->smsDelivered = $sms->text($recipient->sms_number, $sender->name . ': ' . $message->body);
            NotifyLog::audit(NotifyLog::SOURCE_RESERVATION, $sender->id, $recipient->id, $recipient->sms_number, $this->smsDelivered);
        }

        return $message;
    }

    private function assertSenderActive(User $sender): void
    {
        if (! $sender->isActive()) {
            throw new Exception('حساب شما غیرفعال است. برای پیگیری با مدیر سامانه تماس بگیرید.');
        }
    }

    private function recipientFor(Reservation $reservation, User $sender): User
    {
        if ($reservation->user_id === $sender->id) {
            throw new Exception('ارسال درخواست فقط برای رزرو همکاران ممکن است.');
        }

        if (! in_array($reservation->status, [ReservationStatus::Active->value, ReservationStatus::Released->value], true)) {
            throw new Exception('این رزرو دیگر برای هماهنگی در دسترس نیست. فهرست رزروهای همکاران را بررسی کنید.');
        }

        return User::visibleOnBoard()->findOrFail($reservation->user_id);
    }

    private function assertSmsReachable(User $recipient, SmsChannel $sms, User $sender): void
    {
        if (tenantOff('notify:sms') || ! $sms->isConfigured()) {
            throw new Exception('سرویس پیامک در دسترس نیست. می‌توانید پیام را از طریق پیام‌رسان بفرستید.');
        }

        if (presence($recipient->presence)->isObscured() || blank($recipient->sms_number)) {
            throw new Exception('ارسال پیامک به این همکار ممکن نیست. می‌توانید از پیام‌رسان استفاده کنید.');
        }

        if (! RateLimiter::attempt("sms-to:{$recipient->id}:{$sender->id}", 3, fn() => true, 3600)) {
            throw new Exception('به حد مجاز ارسال پیامک برای این همکار رسیده‌اید. بعداً دوباره تلاش کنید یا از پیام‌رسان استفاده کنید.');
        }
    }

    private function throttle(User $sender): void
    {
        if (! RateLimiter::attempt("reservation-contact:{$sender->id}", 5, fn() => true, 60)) {
            throw new Exception('به حد مجاز ارسال درخواست هماهنگی رسیده‌اید. کمی بعد دوباره تلاش کنید.');
        }
    }
}
