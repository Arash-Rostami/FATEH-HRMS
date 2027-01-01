<?php

namespace App\Services\Menu\Indicators;

use App\Models\Form;
use App\Models\FormSubmission;
use App\Services\Menu\Contracts\MenuBadge;
use Illuminate\Database\Eloquent\Builder;

class FormBadge implements MenuBadge
{
    public function getBody(): string
    {
        return 'گزارش یا فرمی منتظر تأیید شماست یا گزارش شما برگشت خورده است. برای پیگیری، بخش فرم‌ساز را باز کنید.';
    }

    public function getKey(): string
    {
        return 'forms-controller';
    }

    public function getTitle(): string
    {
        return 'موردی در فرم‌ساز منتظر اقدام شماست';
    }

    public function isActive(): bool
    {
        $user = auth()->user();

        return $user !== null
            && (FormSubmission::query()->waitingFor($user)->exists() || Form::query()->waitingForPublishApproval($user)->exists());
    }

    public function rev(): ?string
    {
        $stamp = function (Builder $query): string {
            $row = $query->toBase()->selectRaw('count(*) as c, max(updated_at) as m')->first();

            return "{$row->c}|{$row->m}";
        };

        return $stamp(FormSubmission::query()->waitingFor(auth()->user())) . '|' . $stamp(Form::query()->waitingForPublishApproval(auth()->user()));
    }
}
