<?php

namespace App\Models\Concerns;

use App\Services\Menu\StateService;
use Illuminate\Support\Facades\DB;
use Throwable;

trait HasMenuState
{
    public static function bootHasMenuState(): void
    {
        $events = defined('static::MENU_STATE_EVENTS') ? static::MENU_STATE_EVENTS : ['created', 'updated', 'deleted'];

        foreach ($events as $event) {
            static::{$event}(static function (self $model) use ($event): void {
                $ids = null;

                if (config('menu.targeted_state_flush') && method_exists($model, 'stateParticipants')) {
                    $ids = array_values(array_unique(array_filter(
                        array_map('intval', $model->stateParticipants($event)),
                        static fn (int $id): bool => $id > 0,
                    )));
                }

                DB::afterCommit(static function () use ($ids): void {
                    try {
                        if ($ids === null || $ids === []) {
                            StateService::flush();

                            return;
                        }

                        foreach ($ids as $id) {
                            StateService::refreshForSafely($id);
                        }
                    } catch (Throwable $e) {
                        static::reportSafely($e);
                    }
                });
            });
        }
    }

    private static function reportSafely(Throwable $e): void
    {
        try {
            report($e);
        } catch (Throwable) {
        }
    }
}
