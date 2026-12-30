<?php

namespace App\Models\Concerns\Hooks;

use Illuminate\Validation\ValidationException;

trait HasFormSubmissionHooks
{
    protected static function bootHasFormSubmissionHooks(): void
    {
        static::deleting(self::rejectDeleteOnDeleting(...));
    }

    private static function rejectDeleteOnDeleting(): void
    {
        throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.submission_delete')]);
    }
}
