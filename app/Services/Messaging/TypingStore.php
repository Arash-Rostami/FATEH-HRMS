<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Cache;

final class TypingStore
{
    public static function dmKey(int $from, int $to): string
    {
        return "typing:dm:{$from}:{$to}";
    }

    public static function channelKey(int $room): string
    {
        return "typing:ch:{$room}";
    }

    public static function clear(string $scope, int $userId, int $room): void
    {
        if ($scope === 'contact') {
            Cache::forget(self::dmKey($userId, $room));

            return;
        }

        $key = self::channelKey($room);
        $map = Cache::get($key, []);

        if (isset($map[$userId])) {
            unset($map[$userId]);
            Cache::put($key, $map, now()->addSeconds(60));
        }
    }
}
