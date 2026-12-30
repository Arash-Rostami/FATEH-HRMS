<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FormSubmissionStatus: string implements HasLabel
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'پیش‌نویس',
            self::Submitted => 'در انتظار تأیید',
            self::Returned => 'برگشت‌خورده',
            self::Approved => 'تأییدشده',
            self::Cancelled => 'لغوشده',
        };
    }
}
