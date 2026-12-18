<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class PollDigestService
{
    private static array $signal = [];

    private static array $rooms = [];

    private static array $scopes = [];

    public static function bump(string $key): void
    {
        Cache::put($key, microtime(true), now()->addDay());

        if (config('chat.socket.contact') && preg_match('/^dm:(?:sv:(\d+)|rv:(\d+):(\d+))$/', $key, $m) && chatSocketOn('contact')) {
            foreach (array_filter([$m[1], $m[2] ?? null, $m[3] ?? null]) as $id) {
                self::$signal[(int) $id] = true;
            }

            self::$scopes['contact'] = true;
        } elseif (config('chat.socket.channel') && preg_match('/^ch:tv:(\d+)$/', $key, $m) && chatSocketOn('channel')) {
            self::$rooms[(int) $m[1]] = true;
            self::$scopes['channel'] = true;
        } else {
            return;
        }

        defer(fn () => self::signal(), 'chat-signal', always: true);
    }

    private static function signal(): void
    {
        $users = array_keys(self::$signal);
        $rooms = array_keys(self::$rooms);
        $scopes = array_keys(self::$scopes);
        self::$signal = [];
        self::$rooms = [];
        self::$scopes = [];

        if ((!$users && !$rooms) || Cache::has('chat-signal:down')) {
            return;
        }

        try {
            if ($rooms) {
                $users = array_unique([...$users, ...DB::table('channel_members')->whereIn('channel_id', $rooms)->pluck('user_id')->map(fn ($id) => (int) $id)->all()]);
            }

            if (!$users) {
                return;
            }

            $channels = array_map(fn (int $id) => "private-chat.{$id}", $users);
            $payload = ['v' => microtime(true)] + (count($scopes) === 1 ? ['s' => $scopes[0]] : []);

            Broadcast::connection()->broadcast($channels, 'chat.signal', $payload);
        } catch (Throwable $e) {
            Cache::put('chat-signal:down', 1, now()->addSeconds(30));
            report($e);
        }
    }

    public static function version(string $key): string
    {
        return (string) Cache::get($key, '0');
    }

    public static function versions(array $keys): array
    {
        if (!$keys) {
            return [];
        }

        $cached = Cache::many($keys);

        return array_map(fn($v) => (string) ($v ?? '0'), $cached);
    }
}
