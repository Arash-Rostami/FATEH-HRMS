<?php

namespace App\Livewire\Dashboard\Profile\Actions;

use App\Models\User;
use App\Services\McpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateAgentTokenAction
{
    public const DAYS = [7, 30, 90];

    public const MAX_LIVE_TOKENS = 5;

    public const ABILITIES_REQUIRED = 'برای ساخت کلید، دست‌کم یک بخش را انتخاب کنید.';

    public const DAYS_INVALID = 'مدت اعتبار را از فهرست انتخاب کنید.';

    public function execute(User $user, string $name, array $abilities, int $days): string
    {
        abort_if(tenantOff('mcp'), 403);

        $abilities = array_values(array_intersect($abilities, McpService::abilities()));

        if ($abilities === []) {
            throw ValidationException::withMessages(['agentForm.abilities' => self::ABILITIES_REQUIRED]);
        }

        if (!in_array($days, self::DAYS, true)) {
            throw ValidationException::withMessages(['agentForm.days' => self::DAYS_INVALID]);
        }

        return DB::transaction(function () use ($user, $name, $abilities, $days): string {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->first();

            abort_unless($locked?->isActive(), 403);

            if (!$locked->hasTrustedEmail()) {
                throw ValidationException::withMessages(['agentForm.name' => 'برای ساخت کلید، ایمیل شما باید توسط مدیر سامانه تأیید شده باشد.']);
            }

            $live = $locked->liveMcpTokens()->count();

            if ($live >= self::MAX_LIVE_TOKENS) {
                throw ValidationException::withMessages(['agentForm.name' => 'به سقف کلیدهای فعال رسیده‌اید. برای ساخت کلید تازه، ابتدا یکی از کلیدهای فعال را لغو کنید.']);
            }

            return $locked->createToken($name, $abilities, now()->addDays($days))->plainTextToken;
        });
    }
}
