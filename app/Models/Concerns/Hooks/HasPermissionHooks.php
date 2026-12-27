<?php

namespace App\Models\Concerns\Hooks;

use App\Services\Cache\ModelCacheVersion;
use Illuminate\Support\Facades\DB;
use RuntimeException;

trait HasPermissionHooks
{
    protected static function bootHasPermissionHooks(): void
    {
        static::saving(self::normalizeScopeOnSaving(...));
        static::creating(self::rejectDuplicateOnCreating(...));
        static::saved(self::bumpCacheAfterCommit(...));
        static::deleted(self::bumpCacheAfterCommit(...));
    }

    private static function bumpCacheAfterCommit(): void
    {
        DB::afterCommit(fn () => ModelCacheVersion::bump(self::class));
    }

    private static function normalizeScopeOnSaving(self $m)
    {
        if ($m->is_super_admin) {
            $m->abilities = null;
        } else {
            $m->excluded_modules = null;
        }
    }

    private static function rejectDuplicateOnCreating(self $permission)
    {
        if (static::where('user_id', $permission->user_id)->exists()) {
            throw new RuntimeException(__('resources/permission/strings.validation.duplicate'));
        }
    }
}
