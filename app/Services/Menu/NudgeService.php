<?php

namespace App\Services\Menu;

use App\Jobs\ReconcileNudgeJob;
use App\Models\User;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Menu\Contracts\MenuNudge;
use Filament\Actions\Action;
use Filament\Notifications\DatabaseNotification as FilamentDatabaseNotification;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Livewire;

class NudgeService
{
    private static array $rules = [];

    private static array $registered = [];

    private static array $wired = [];

    private static function purge(Builder $query): void
    {
        $keys = $query->pluck('id');

        if ($keys->isNotEmpty()) {
            DatabaseNotification::whereKey($keys->all())->delete();
        }
    }

    public static function reconcile(string $ruleKey, string $subjectClass, int|string $subjectId): void
    {
        $rule = self::$rules[$ruleKey] ?? null;

        if ($rule === null) {
            return;
        }

        $itemId = (string)$subjectId;

        try {
            Cache::lock("nudge:k{$ruleKey}:i{$itemId}", 10)->block(3, function () use ($rule, $ruleKey, $itemId, $subjectClass, $subjectId): void {
                $query = DatabaseNotification::query()
                    ->where('type', FilamentDatabaseNotification::class)
                    ->where('notifiable_type', User::class)
                    ->where('data->menu_key', $ruleKey)
                    ->where('data->item_id', $itemId);

                $subject = $subjectClass::find($subjectId);

                if ($subject === null) {
                    self::purge($query);
                    return;
                }

                $recipients = ($rule['for'])($subject);
                $ids = [];

                foreach ($recipients as $user) {
                    $ids[] = $user->id;
                }

                if (empty($ids)) {
                    self::purge($query);
                    return;
                }

                $stage = $rule['stage'] ? $rule['stage']($subject) : null;
                [$held, $outdated] = (clone $query)->whereIn('notifiable_id', $ids)->get()
                    ->partition(fn(DatabaseNotification $row) => $stage === null || ($row->data['stage'] ?? null) === $stage);
                $existingNotifications = $held->keyBy('notifiable_id');

                self::purge($query->whereNotIn('notifiable_id', $ids));

                $suppressedIds = [];
                if ($rule['badge_suppress']) {
                    $suppressedIds = DatabaseNotification::query()
                        ->where('type', FilamentDatabaseNotification::class)
                        ->where('notifiable_type', User::class)
                        ->whereIn('notifiable_id', $ids)
                        ->where('data->menu_key', Str::beforeLast($ruleKey, ':nudge'))
                        ->whereNull('read_at')
                        ->pluck('notifiable_id')
                        ->flip()
                        ->toArray();
                }

                $show = $rule['show'];
                $title = $rule['title'];
                $body = $rule['body'];
                $newRows = [];
                $staleIds = $outdated->modelKeys();
                $now = now();
                $built = [];
                $build = function (User $user) use (&$built, $subject, $title, $body, $ruleKey, $itemId, $rule, $stage): array {
                    $resolvedTitle = $title($subject, $user);
                    $resolvedBody = is_string($body) ? $body : $body($subject, $user);

                    return $built["{$resolvedTitle}\0{$resolvedBody}"] ??= self::buildData($subject, $resolvedTitle, $resolvedBody, $ruleKey, $itemId, $rule['url'], $stage);
                };

                foreach ($recipients as $user) {
                    if (!$show($subject, $user)) {
                        if ($existingNotifications->has($user->id)) {
                            $staleIds[] = $existingNotifications->get($user->id)->getKey();
                        }
                        continue;
                    }

                    $existing = $existingNotifications->get($user->id);

                    if ($existing !== null) {
                        if (($rule['refresh'] ?? false) && $existing->read_at === null) {
                            $data = $build($user);
                            if ($existing->data != $data) {
                                $existing->update(['data' => $data]);
                            }
                        }
                        continue;
                    }

                    if ($rule['badge_suppress'] && isset($suppressedIds[$user->id])) {
                        continue;
                    }

                    $newRows[] = [
                        'id' => (string)Str::uuid(),
                        'type' => FilamentDatabaseNotification::class,
                        'notifiable_type' => User::class,
                        'notifiable_id' => $user->id,
                        'data' => json_encode($build($user)),
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($staleIds !== []) {
                    DatabaseNotification::whereKey($staleIds)->delete();
                    ModelCacheVersion::bump(DatabaseNotification::class);
                }

                if ($newRows !== []) {
                    foreach (array_chunk($newRows, 500) as $chunk) {
                        DatabaseNotification::insert($chunk);
                    }
                    ModelCacheVersion::bump(DatabaseNotification::class);
                }
            });
        } catch (LockTimeoutException) {
        }
    }

    public static function register(MenuNudge $nudge): void
    {
        $key = $nudge->getKey();

        if (tenantOffName(Str::before($key, ':')) || isset(self::$registered[$key])) {
            return;
        }

        self::$registered[$key] = true;
        self::$rules[$key] = [
            'key' => $key,
            'refresh' => $nudge->refresh(),
            'show' => fn($subject, $user) => $nudge->show($subject, $user),
            'for' => fn($subject) => $nudge->for($subject),
            'title' => fn($subject, $user) => $nudge->title($subject, $user),
            'body' => fn($subject, $user) => $nudge->body($subject, $user),
            'badge_suppress' => method_exists($nudge, 'badgeSuppressesCreate') ? $nudge->badgeSuppressesCreate() : true,
            'url' => method_exists($nudge, 'url') ? fn($subject) => $nudge->url($subject) : null,
            'stage' => method_exists($nudge, 'stage') ? fn($subject) => $nudge->stage($subject) : null,
        ];

        foreach ($nudge->triggers() as $trigger) {
            $triggerClass = $trigger['class'];
            $subjectResolver = $trigger['subject'] ?? fn(Model $m) => $m;

            foreach ($trigger['on'] as $event) {
                $wireKey = "{$triggerClass}@{$event}:{$key}";

                if (isset(self::$wired[$wireKey])) {
                    continue;
                }

                self::$wired[$wireKey] = true;

                $triggerClass::{$event}(function (Model $model) use ($key, $subjectResolver) {
                    $subject = $subjectResolver($model);

                    if ($subject === null) {
                        return;
                    }

                    dispatch(new ReconcileNudgeJob($key, get_class($subject), $subject->getKey()))
                        ->afterCommit();
                });
            }
        }
    }

    public static function refreshBell(): void
    {
        if ($component = Livewire::current()) {
            $component->dispatch('databaseNotificationsSent');
        }
    }

    public static function reset(): void
    {
        self::$rules = [];
        self::$registered = [];
    }

    private static function buildData(
        Model     $subject,
        string    $title,
        string    $body,
        string    $ruleKey,
        string    $itemId,
        ?callable $url = null,
        ?int      $stage = null,
    ): array
    {
        $actions = [];

        if ($url && ($href = $url($subject))) {
            $actions[] = Action::make('view')->label('مشاهده')->url($href);
        }

        $actions[] = Action::make('read')
            ->label('حذف اعلان')
            ->color('primary')
            ->markAsRead()
            ->button();

        return [
            ...Notification::make()
                ->title($title)
                ->body($body)
                ->warning()
                ->persistent()
                ->actions($actions)
                ->getDatabaseMessage(),
            'menu_key' => $ruleKey,
            'item_id' => $itemId,
            ...($stage === null ? [] : ['stage' => $stage]),
        ];
    }
}
