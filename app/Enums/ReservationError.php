<?php

namespace App\Enums;

use App\Services\Reservation\ReservationRefusedException;

enum ReservationError: string
{
    case UserInactive = 'ERR-001';
    case NoPermission = 'ERR-002';
    case WindowExceeded = 'ERR-003';
    case EarlyBooking = 'ERR-004';
    case DayNotAllowed = 'ERR-005';
    case FullDayForbidden = 'ERR-006';
    case TooShort = 'ERR-007';
    case TooLong = 'ERR-008';
    case HourNotAllowed = 'ERR-009';
    case RecurForbidden = 'ERR-010';
    case CancelLimitBooking = 'ERR-011';
    case ActiveLimitReached = 'ERR-012';
    case ResourceTaken = 'ERR-013';
    case TimeConflict = 'ERR-014';
    case NotActive = 'ERR-015';
    case CancelForbidden = 'ERR-016';
    case CancelLimitReached = 'ERR-017';
    case InvalidTimeRange   = 'ERR-018';
    case PastBooking        = 'ERR-019';
    case ResourceInactive   = 'ERR-020';
    case DataCorruption     = 'ERR-021';
    case TypeInactive       = 'ERR-022';
    case ResourceDayNotAllowed  = 'ERR-023';
    case ResourceHourNotAllowed = 'ERR-024';
    case RangeTooLong           = 'ERR-025';

    public static function legend(): array
    {
        return [
            'ERR-001' => ['policy' => '—', 'hint' => 'وضعیت حساب را در «کاربران» بررسی کنید'],
            'ERR-002' => ['policy' => '—', 'hint' => 'مجوز رزرو کاربر را از پنل کاربران تنظیم کنید'],
            'ERR-003' => ['policy' => __('resources/policy/strings.fields.window_days'), 'hint' => 'مقدار را افزایش داده یا فیلد را خالی بگذارید'],
            'ERR-004' => ['policy' => __('resources/policy/strings.fields.window_hours'), 'hint' => 'مقدار را کاهش داده یا روی ۰ تنظیم کنید'],
            'ERR-005' => ['policy' => __('resources/policy/strings.fields.allowed_days'), 'hint' => 'روز موردنظر را به روزهای مجاز اضافه کنید. برای رزرو در همهٔ روزها، فهرست را خالی بگذارید'],
            'ERR-006' => ['policy' => __('resources/policy/strings.fields.allow_full_day'), 'hint' => 'این گزینه را در قوانین همین نوع منبع روشن کنید'],
            'ERR-007' => ['policy' => __('resources/policy/strings.fields.min_duration_minutes'), 'hint' => 'مقدار را کاهش داده یا فیلد را خالی بگذارید'],
            'ERR-008' => ['policy' => __('resources/policy/strings.fields.max_duration_minutes'), 'hint' => 'مقدار را افزایش داده یا فیلد را خالی بگذارید'],
            'ERR-009' => ['policy' => __('resources/policy/strings.fields.allowed_hours_start') . ' / ' . __('resources/policy/strings.fields.allowed_hours_end'), 'hint' => 'بازه ساعتی فعالیت را گسترش دهید'],
            'ERR-010' => ['policy' => __('resources/policy/strings.fields.allow_repeat'), 'hint' => 'این گزینه را در قوانین همین نوع منبع روشن کنید'],
            'ERR-011' => ['policy' => __('resources/policy/strings.fields.max_cancel_count'), 'hint' => 'مقدار را افزایش داده یا فیلد را خالی بگذارید'],
            'ERR-012' => ['policy' => __('resources/policy/strings.fields.max_per_user'), 'hint' => 'سقف رزرو ماهانه یا تنظیم «رزرو لحظه‌آخری» را برای این نوع بررسی کنید. اگر مشکل فقط برای یک کاربر است، در «کاربران» به «مجوزهای رزرو» بروید و سقف شخصی او را بررسی کنید'],
            'ERR-013' => ['policy' => __('resources/policy/strings.fields.allow_overlap_release'), 'hint' => 'زمان را در فهرست رزروها بررسی کنید. برای رزرو روی زمان «آزادشده»، گزینهٔ مربوط را در قوانین روشن کنید'],
            'ERR-014' => ['policy' => '—', 'hint' => 'در فهرست رزروها بررسی کنید کاربر در همان زمان چه رزروی دارد'],
            'ERR-015' => ['policy' => '—', 'hint' => 'وضعیت و زمان رزرو را بررسی کنید. ممکن است لغو شده باشد یا مهلت لغو گذشته باشد'],
            'ERR-016' => ['policy' => '—', 'hint' => 'صاحب رزرو و دسترسی فرد درخواست‌کننده را بررسی کنید'],
            'ERR-017' => ['policy' => __('resources/policy/strings.fields.max_cancel_count'), 'hint' => 'مقدار را افزایش داده یا فیلد را خالی بگذارید'],
            'ERR-018' => ['policy' => '—', 'hint' => 'زمان شروع و پایان را بررسی کنید'],
            'ERR-019' => ['policy' => '—', 'hint' => 'تاریخ و ساعت انتخابی را بررسی کنید و زمانی قابل رزرو انتخاب کنید'],
            'ERR-020' => ['policy' => '—', 'hint' => 'وضعیت منبع را از پنل مدیریت بررسی کنید'],
            'ERR-021' => ['policy' => '—', 'hint' => 'شناسهٔ رزرو را به پشتیبانی بدهید تا ارتباط آن با نوبت اول بررسی شود'],
            'ERR-022' => ['policy' => __('resources/policy/strings.fields.window_days') . ' / ' . __('resources/policy/strings.fields.window_hours'), 'hint' => 'این نوع منبع غیرفعال است؛ برای فعال‌سازی حداقل یکی از این دو مقدار را بزرگ‌تر از صفر تنظیم کنید'],
            'ERR-023' => ['policy' => '—', 'hint' => 'روزهای در دسترسِ این منبع مشخص را از پنل مدیریت بررسی یا گسترش دهید'],
            'ERR-024' => ['policy' => '—', 'hint' => 'بازهٔ ساعتی در دسترسِ این منبع مشخص را از پنل مدیریت بررسی یا گسترش دهید'],
            'ERR-025' => ['policy' => __('resources/policy/strings.fields.max_range_days'), 'hint' => 'مقدار را افزایش داده یا فیلد را خالی بگذارید'],
        ];
    }

    public function message(mixed ...$args): string
    {
        $text = match ($this) {
            self::UserInactive => 'حساب شما غیرفعال است. برای پیگیری با مدیر سامانه تماس بگیرید.',
            self::NoPermission => 'رزرو این نوع برای حساب شما فعال نیست. برای پیگیری با مدیر سامانه تماس بگیرید.',
            self::WindowExceeded => "تاریخی را انتخاب کنید که حداکثر {$args[0]} روز با امروز فاصله داشته باشد.",
            self::EarlyBooking => "زمان شروع باید دست‌کم {$args[0]} ساعت دیگر باشد. زمان دورتری انتخاب کنید.",
            self::DayNotAllowed => "این نوع منبع در روز {$args[0]} قابل رزرو نیست. روز دیگری انتخاب کنید.",
            self::FullDayForbidden => 'رزرو تمام‌روز برای این نوع منبع غیرفعال است. اگر رزرو ساعتی در دسترس است، ساعت شروع و پایان را انتخاب کنید.',
            self::TooShort => "مدت رزرو را به {$args[0]} دقیقه یا بیشتر تغییر دهید.",
            self::TooLong => "مدت رزرو را به {$args[0]} دقیقه یا کمتر تغییر دهید.",
            self::HourNotAllowed => "ساعت شروع و پایان را در بازهٔ {$args[0]} تا {$args[1]} انتخاب کنید.",
            self::RecurForbidden => 'برای این نوع منبع، رزرو را بدون تکرار ثبت کنید.',
            self::CancelLimitBooking => 'به سقف لغو رسیده‌اید. وقتی تعداد لغوهای اخیر از سقف کمتر شود، می‌توانید دوباره از این نوع رزرو کنید.',
            self::ActiveLimitReached => 'سهمیهٔ این نوع رزرو در ماه انتخابی پر شده است. اگر امکان دارد، تاریخی در ماه دیگری انتخاب کنید.',
            self::ResourceTaken => 'این منبع در زمان انتخابی در دسترس نیست. زمان یا منبع دیگری انتخاب کنید.',
            self::TimeConflict => 'در بخشی از این زمان، رزرو دیگری از همین نوع دارید. زمان دیگری انتخاب کنید. رزروهای آزادشده هم بررسی می‌شوند.',
            self::NotActive => 'این رزرو دیگر قابل لغو نیست. وضعیت و زمان آن را در فهرست رزروها بررسی کنید.',
            self::CancelForbidden => 'لغو این رزرو با صاحب رزرو یا مدیر سامانه است.',
            self::CancelLimitReached => ($args[0] ?? null) === 0
                ? 'لغو رزرو برای این نوع منبع مجاز نیست.'
                : 'به سقف لغو در ' . ($args[0] ?? convertToPersian('30')) . ' روز اخیر رسیده‌اید. وقتی تعداد لغوهای اخیر از سقف کمتر شود، می‌توانید دوباره رزروتان را لغو کنید.',
            self::InvalidTimeRange   => 'زمان پایان را بعد از زمان شروع انتخاب کنید.',
            self::PastBooking        => 'زمان انتخابی گذشته است. تاریخ یا ساعت دیگری انتخاب کنید.',
            self::ResourceInactive   => 'این منبع فعلاً قابل رزرو نیست. منبع دیگری انتخاب کنید.',
            self::DataCorruption     => 'در اطلاعات این رزرو مشکلی وجود دارد. برای پیگیری با پشتیبانی تماس بگیرید.',
            self::TypeInactive       => 'رزرو برای این نوع منبع فعلاً غیرفعال است. در صورت نیاز با مدیر سامانه تماس بگیرید.',
            self::ResourceDayNotAllowed  => "این منبع در روز {$args[0]} قابل رزرو نیست. روز یا منبع دیگری انتخاب کنید.",
            self::ResourceHourNotAllowed => "این منبع از ساعت {$args[0]} تا {$args[1]} قابل رزرو است. ساعت یا منبع دیگری انتخاب کنید.",
            self::RangeTooLong => "مدت رزرو بلندمدت را به {$args[0]} روز یا کمتر تغییر دهید.",
        };

        return "[{$this->value}] {$text}";
    }

    public function throw(mixed ...$args): never
    {
        throw new ReservationRefusedException($this->message(...$args));
    }
}
