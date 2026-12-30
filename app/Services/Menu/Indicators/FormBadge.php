<?php

namespace App\Services\Menu\Indicators;

use App\Models\FormSubmission;
use App\Services\Menu\Contracts\MenuBadge;

class FormBadge implements MenuBadge
{
    public function getBody(): string
    {
        return 'گزارشی منتظر تأیید شماست یا گزارش شما برگشت خورده است. برای پیگیری، بخش فرم‌ساز را باز کنید.';
    }

    public function getKey(): string
    {
        return 'forms-controller';
    }

    public function getTitle(): string
    {
        return 'گزارشی منتظر اقدام شماست';
    }

    public function isActive(): bool
    {
        $user = auth()->user();

        return $user !== null && FormSubmission::query()->waitingFor($user)->exists();
    }

    public function rev(): ?string
    {
        $row = FormSubmission::query()->waitingFor(auth()->user())->toBase()->selectRaw('count(*) as c, max(updated_at) as m')->first();

        return "{$row->c}|{$row->m}";
    }
}
