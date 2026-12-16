<?php

namespace App\Services\Menu\Indicators;

use App\Services\Menu\Contracts\MenuBadge;

class AgentBadge implements MenuBadge
{
    public function getBody(): string
    {
        return 'در «پروفایل من ← دستیار»، کلیدهای نزدیک به پایان اعتبار را ببینید. برای ادامهٔ اتصال، کلید تازه بسازید و آن را در برنامهٔ دستیار وارد کنید.';
    }

    public function getKey(): string
    {
        return 'profile-controller';
    }

    public function getTitle(): string
    {
        return 'اعتبار کلید دسترسی رو به پایان است';
    }

    public function isActive(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->expiringMcpTokenCount() > 0;
    }

    public function rev(): ?string
    {
        return (string) auth()->user()->expiringMcpTokenCount();
    }
}
