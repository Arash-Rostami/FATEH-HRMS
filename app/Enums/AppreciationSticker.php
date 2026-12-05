<?php

namespace App\Enums;

enum AppreciationSticker: string
{
    case Teamwork = 'teamwork';
    case Support = 'support';
    case Idea = 'idea';
    case Effort = 'effort';
    case Impact = 'impact';
    case Care = 'care';

    public function label(): string
    {
        return match ($this) {
            self::Teamwork => 'همکاری',
            self::Support => 'حمایت',
            self::Idea => 'ایده خوب',
            self::Effort => 'تلاش ارزشمند',
            self::Impact => 'اثرگذاری',
            self::Care => 'توجه و همراهی',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Teamwork => '🤝',
            self::Support => '💝',
            self::Idea => '💡',
            self::Effort => '🏆',
            self::Impact => '🚀',
            self::Care => '💐',
        };
    }
}
