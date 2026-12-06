<?php

namespace App\Services\Reservation\Validators;

use App\Enums\ReservationError;
use App\Services\Reservation\Contracts\BookingContext;
use App\Services\Reservation\Contracts\BookingRule;

class BookingPermission implements BookingRule
{
    public function validate(BookingContext $context): void
    {
        if (!static::allows($context->user->booking, $context->resource->type)) {
            ReservationError::NoPermission->throw();
        }
    }

    public static function allows(?array $permissions, string $type): bool
    {
        return ($permissions['all'] ?? null) === true || ($permissions[$type] ?? null) === true;
    }
}
