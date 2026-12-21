<?php

namespace App\Services\Menu\Indicators;

use App\Services\Menu\Contracts\MenuBadge;
use App\Services\Menu\StateService;
use App\Services\OrgFacts;

class SpecialDays implements MenuBadge
{
    public function getBody(): string
    {
        return 'امروز تولد یا سالگرد یکی از همکاران است؛ برای مشاهده به تقویم مراجعه کنید.';
    }

    public function getKey(): string
    {
        return 'special-days';
    }

    public function getTitle(): string
    {
        return 'مناسبت امروز';
    }

    public function isActive(): bool
    {
        if (StateService::viewedToday('calendar')) {
            return false;
        }

        return OrgFacts::hasSpecialDays();
    }
}