<?php

namespace App\Rules;

use App\Services\Notify\NotifyRegistry;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotifyContactAccepted implements ValidationRule
{
    public function __construct(private readonly array $channels = []) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $registry = NotifyRegistry::channels();
        $selected = array_intersect_key($registry, array_flip($this->channels)) ?: $registry;

        $accepted = collect($selected)->contains(fn ($channel) => $channel->accepts((string) $value));

        if (!$accepted || mb_strlen((string) $value) > 191) {
            $fail(__('resources/notify_rule/strings.validation.contact', ['contact' => $value]));
        }
    }
}
