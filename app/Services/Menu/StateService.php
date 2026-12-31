<?php

namespace App\Services\Menu;

use App\Services\Menu\Indicators\ActiveAds;
use App\Services\Menu\Indicators\AgentBadge;
use App\Services\Menu\Indicators\EnergyTestBadge;
use App\Services\Menu\Indicators\FormBadge;
use App\Services\Menu\Indicators\PendingSuggestions;
use App\Services\Menu\Indicators\ReminderBadge;
use App\Services\Menu\Indicators\SharedEvents;
use App\Services\Menu\Indicators\SpecialDays;
use App\Services\Menu\Indicators\TasksImminent;
use App\Services\Menu\Indicators\TasksPendingApproval;
use App\Services\Menu\Indicators\TasksTodo;
use App\Services\Menu\Indicators\ThsBadge;
use App\Services\Menu\Indicators\UnreadFeeds;
use App\Services\Menu\Indicators\UnreadPhotos;
use App\Services\Menu\Indicators\UnreadPosts;

use App\Services\Menu\Indicators\DmsBadge;
use App\Services\Menu\Indicators\UnreadMessages;
use App\Services\Menu\Indicators\CorrespondenceBadge;
use App\Services\Menu\Indicators\UnseenAiReports;
use App\Services\Menu\Indicators\UnseenLaunchpads;
use App\Services\Menu\Indicators\UnseenMedia;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

class StateService
{
    private const VERSION_KEY = 'menu_state:version';
    private const TTL_HOURS = 2;

    private array $indicators = [
        ActiveAds::class,
        PendingSuggestions::class,
        SharedEvents::class,
        UnreadPosts::class,
        UnreadFeeds::class,
        UnreadPhotos::class,
        SpecialDays::class,
        TasksTodo::class,
        TasksImminent::class,
        TasksPendingApproval::class,
        UnreadMessages::class,
        EnergyTestBadge::class,
        ThsBadge::class,
        DmsBadge::class,
        ReminderBadge::class,
        UnseenAiReports::class,
        CorrespondenceBadge::class,
        UnseenLaunchpads::class,
        UnseenMedia::class,
        AgentBadge::class,
        FormBadge::class,
    ];

    public function __construct(
        private readonly BadgeSyncService $syncService
    )
    {
    }

    public static function flush(): void
    {
        if (! Cache::forever(self::VERSION_KEY, random_int(1, PHP_INT_MAX))) {
            throw new RuntimeException('Failed to write the global menu state version.');
        }
    }

    public static function refreshFor(int $userId): void
    {
        self::writeFreshUserGeneration($userId);
    }

    public static function refreshForSafely(int $userId): void
    {
        try {
            self::refreshFor($userId);
        } catch (Throwable $e) {
            try {
                report($e);
            } catch (Throwable) {
            }
        }
    }

    public static function refreshUsersOrFlush(array $userIds): void
    {
        try {
            if (config('menu.targeted_state_flush')) {
                foreach ($userIds as $id) {
                    self::refreshForSafely((int) $id);
                }

                return;
            }

            self::flush();
        } catch (Throwable $e) {
            try {
                report($e);
            } catch (Throwable) {
            }
        }
    }

    public static function generation(int $userId): string
    {
        return (string) Cache::get("menu_state:ugen:{$userId}", '0');
    }

    private static function userGeneration(int $userId): string
    {
        $generation = self::generation($userId);

        return $generation === '0'
            ? self::writeFreshUserGeneration($userId)
            : $generation;
    }

    private static function writeFreshUserGeneration(int $userId): string
    {
        $token = bin2hex(random_bytes(16));

        if (! Cache::forever("menu_state:ugen:{$userId}", $token)) {
            throw new RuntimeException(
                "Failed to write menu state generation for user {$userId}."
            );
        }

        return $token;
    }

    public static function lit(int $userId, string $key): bool
    {
        $version = Cache::get(self::VERSION_KEY);
        $generation = self::generation($userId);

        if ($version === null || $generation === '0') {
            return true;
        }

        $stored = Cache::get('menu_state:v'.(int) $version.':g'.$generation.":u{$userId}");
        $map = is_array($stored) ? ($stored['map'] ?? null) : null;

        return ($map[$key] ?? true) !== false;
    }

    public static function markViewed(string $tab): void
    {
        $user = auth()->user();
        if ($user === null || self::viewedToday($tab)) {
            return;
        }

        Cache::put(self::viewedKey($tab, $user->id), now()->toDateString(), now()->endOfDay());

        self::refreshUsersOrFlush([(int) $user->id]);
    }

    public static function viewedToday(string $tab): bool
    {
        $user = auth()->user();

        return $user !== null && Cache::get(self::viewedKey($tab, $user->id)) === now()->toDateString();
    }

    private static function viewedKey(string $tab, int $userId): string
    {
        return "tab_viewed:{$tab}:{$userId}";
    }

    public function get(): array
    {
        return $this->state()['map'];
    }

    public function revs(): array
    {
        return auth()->user() === null ? [] : $this->state()['revs'];
    }

    public function snapshot(): array
    {
        $state = $this->state();

        return ['map' => $state['map'], 'revs' => auth()->user() === null ? [] : $state['revs']];
    }

    private function state(): array
    {
        $user = auth()->user();
        $cacheKey = 'menu_state:v' . self::version() . ($user ? ':g' . self::userGeneration((int) $user->id) . ':u' . $user->id : ':guest');

        $state = Cache::remember(
            $cacheKey,
            config('menu.targeted_state_flush') ? now()->addMinutes((($backstop = (int) config('menu.state_backstop_minutes', 10)) > 0 ? $backstop : 10)) : now()->addHours(self::TTL_HOURS),
            function () use ($user) {
            $instances = array_filter(
                array_map(static fn (string $class) => app($class), $this->indicators),
                static fn ($indicator) => !tenantOffName($indicator->getKey())
            );

            $resolved = [];
            $revs = [];
            foreach ($instances as $indicator) {
                $key = $indicator->getKey();
                $resolved[$key] = $indicator->isActive();

                if (!$resolved[$key] || !method_exists($indicator, 'rev')) {
                    continue;
                }

                try {
                    $rev = $indicator->rev();
                } catch (Throwable $e) {
                    report($e);
                    continue;
                }

                if ($rev !== null) {
                    $revs[$key] = (string) $rev;
                }
            }

            if ($user) {
                try {
                    $this->syncService->syncBatch($user, $instances, $resolved);
                } catch (Throwable $e) {
                    report($e);
                }
            }

            return ['map' => $resolved, 'revs' => $revs];
        });

        if (isset($state['map'], $state['revs'])) {
            return $state;
        }

        Cache::forget($cacheKey);

        return $this->state();
    }

    public static function version(): int
    {
        return Cache::rememberForever(self::VERSION_KEY, fn (): int => random_int(1, PHP_INT_MAX));
    }
}
