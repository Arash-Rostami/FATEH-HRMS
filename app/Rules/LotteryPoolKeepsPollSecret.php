<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class LotteryPoolKeepsPollSecret implements ValidationRule
{
    public function __construct(
        private readonly bool $secret,
        private readonly ?string $until,
        private readonly ?string $closesAt,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->secret || in_array('all', Arr::wrap($value), true)) {
            return;
        }

        if (!$this->until || !$this->closesAt || Carbon::parse($this->until)->isAfter(Carbon::parse($this->closesAt))) {
            $fail(__('resources/feed/strings.lottery.pool_secret'));
        }
    }
}
