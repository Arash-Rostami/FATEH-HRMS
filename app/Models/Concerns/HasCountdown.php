<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

trait HasCountdown
{
    public static function activeCountdownEvent(int $userId): array
    {
        $upcoming = Cache::remember('countdown:upcoming', 60, fn (): array => static::query()
            ->where('date', '>=', now())
            ->where('countdown->enabled', true)
            ->with('shares:id,event_id,user_id')
            ->orderBy('date')
            ->get(['id', 'user_id', 'private', 'title', 'date', 'countdown'])
            ->map(static fn (self $event): array => [
                'viewers' => $event->private ? array_map('intval', [$event->user_id, ...$event->shares->pluck('user_id')->all()]) : null,
                'payload' => self::countdownPayload($event),
            ])
            ->all());

        foreach ($upcoming as ['viewers' => $viewers, 'payload' => $payload]) {
            if ($viewers === null || in_array($userId, $viewers, true)) {
                return $payload;
            }
        }

        return [];
    }

    private static function countdownPayload(self $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'date_iso' => $event->date->toIso8601String(),
            'mood' => ($event->countdown['mood'] ?? 'happy') === 'mourning' ? 'mourning' : 'happy',
            'confetti' => (bool) ($event->countdown['confetti'] ?? true),
            'messages' => array_values(array_filter(
                $event->countdown['messages'] ?? [],
                static fn (mixed $m): bool => is_string($m) && trim($m) !== ''
            )),
        ];
    }

    public static function packCountdown(array $data): array
    {
        $messages = array_values(array_filter(
            array_map(fn(mixed $item): ?string => static::extractCountdownMessage($item), $data['messages'] ?? [])
        ));

        $data['countdown'] = [
            'enabled' => (bool)($data['enabled'] ?? false),
            'mood' => ($data['mood'] ?? 'happy') === 'mourning' ? 'mourning' : 'happy',
            'confetti' => (bool)($data['confetti'] ?? true),
            'messages' => $messages,
        ];

        unset($data['enabled'], $data['mood'], $data['confetti'], $data['messages']);

        return $data;
    }

    public static function unpackCountdown(array $data): array
    {
        $countdown = is_array($data['countdown'] ?? null) ? $data['countdown'] : [];

        $messages = array_values(array_filter(
            array_map(fn(mixed $item): ?string => static::extractCountdownMessage($item), $countdown['messages'] ?? [])
        ));

        $data['enabled'] = (bool)($countdown['enabled'] ?? false);
        $data['mood'] = ($countdown['mood'] ?? 'happy') === 'mourning' ? 'mourning' : 'happy';
        $data['confetti'] = (bool)($countdown['confetti'] ?? true);
        $data['messages'] = array_map(fn(string $m): array => ['message' => $m], $messages);

        unset($data['countdown']);

        return $data;
    }

    protected static function bootHasCountdown(): void
    {
        $clearCache = fn() => DB::afterCommit(function (): void {
            try {
                Cache::forget('countdown:upcoming');
            } catch (Throwable $e) {
                report($e);
            }
        });

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    private static function extractCountdownMessage(mixed $item): ?string
    {
        $text = match (true) {
            is_string($item) => $item,
            is_array($item) && isset($item['message']) && is_string($item['message']) => $item['message'],
            default => '',
        };

        $text = trim($text);

        return $text !== '' ? $text : null;
    }
}
