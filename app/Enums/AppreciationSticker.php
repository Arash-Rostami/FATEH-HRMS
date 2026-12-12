<?php

namespace App\Enums;

enum AppreciationSticker: string
{
    case Teamwork = 'teamwork';
    case Humor = 'humor';
    case Knowledge = 'knowledge';
    case Impact = 'impact';
    case Idea = 'idea';
    case Support = 'support';
    case Warmth = 'warmth';
    case Respect = 'respect';
    case Honesty = 'honesty';
    case Care = 'care';
    case Effort = 'effort';

    public static function cards(): array
    {
        return array_filter(self::cases(), fn (self $sticker) => $sticker !== self::Effort);
    }

    public function label(): string
    {
        return match ($this) {
            self::Teamwork => 'مرسی که انقدر آچار فرانسه اس',
            self::Humor => 'مرسی که انقدر شوخ و خوش اخلاقی',
            self::Knowledge => 'مرسی که انقدر با دانش و آموزنده ای',
            self::Effort, self::Impact => 'مرسی که انقدر پرانرژی و فعالی',
            self::Idea => 'مرسی که انقدر خلاق و ایده پردازی',
            self::Support => 'مرسی که انقدر شنونده و حمایتگری',
            self::Warmth => 'مرسی که انقدر خوش رو و خنده رویی',
            self::Respect => 'مرسی که انقدر محترمی',
            self::Honesty => 'مرسی که انقدر صادق و شفافی',
            self::Care => 'مرسی که انقدر کمک رسان و همراهی',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Teamwork => 'build',
            self::Humor => 'mood',
            self::Knowledge => 'school',
            self::Effort, self::Impact => 'bolt',
            self::Idea => 'lightbulb',
            self::Support => 'headphones',
            self::Warmth => 'celebration',
            self::Respect => 'workspace_premium',
            self::Honesty => 'verified',
            self::Care => 'volunteer_activism',
        };
    }
}
