<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;

class LotteryRunnersInAudience implements ValidationRule
{
    public function __construct(private readonly array $departments) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->departments) {
            return;
        }

        $inside = User::query()
            ->visibleOnBoard()
            ->whereKey(Arr::wrap($value))
            ->whereHas('profile', fn ($query) => $query->whereIn('department_id', $this->departments))
            ->exists();

        if (!$inside) {
            $fail(__('resources/feed/strings.lottery.runners_outside'));
        }
    }
}
