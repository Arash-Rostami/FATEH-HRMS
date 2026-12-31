<?php

namespace App\Services\Menu\Indicators;

use App\Models\Photo;
use App\Services\Menu\Contracts\MenuBadge;

class UnreadPhotos implements MenuBadge
{
    public function getBody(): string
    {
        return 'تصویر تازه‌ای به گالری افزوده شده است؛ برای مشاهده به بخش گالری مراجعه کنید.';
    }

    public function getKey(): string
    {
        return 'gallery-controller';
    }

    public function getTitle(): string
    {
        return 'تصویر تازه';
    }

    public function isActive(): bool
    {
        $user = auth()->user();

        return $user !== null && Photo::hasUnreadFor($user->id);
    }
}
