<?php

namespace App\Console\Commands;

use App\Enums\PresenceStatus;
use App\Models\User;
use Carbon\Carbon;
use App\Services\Cache\ModelCacheVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ResetStalePresence extends Command
{
    protected $signature = 'presence:reset-stale {--hours=12 : Reset mood statuses of users offline longer than N hours}';

    protected $description = 'Resets the mood statuses (busy, grumpy, angry) of users who have been offline longer than N hours back to the default presence and clears their focus timer. Planned absences (leave, mission) and workplace statuses (onsite, remote) are never touched.';

    private const CHUNK_SIZE = 50;

    public function handle(): int
    {
        $hours = (int) $this->option('hours');

        if ($hours < 1) {
            $this->error('The --hours option must be a positive integer.');
            return self::FAILURE;
        }

        $cutoff = now()->subHours($hours);

        $ids = User::query()
            ->whereIn('presence', PresenceStatus::moodValues())
            ->where(fn ($query) => $query->whereNull('last_seen')->orWhere('last_seen', '<', $cutoff))
            ->orderBy('id')
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->info("Reset 0 stale mood presences (offline since before {$cutoff->toDateTimeString()}).");
            return self::SUCCESS;
        }

        $count = $this->resetChunks($ids->chunk(self::CHUNK_SIZE), $cutoff);

        if ($count < $ids->count()) {
            sleep(120);
            $count += $this->resetChunks($ids->chunk(self::CHUNK_SIZE), $cutoff);
        }

        if ($count > 0) {
            ModelCacheVersion::bump(User::class);
            ModelCacheVersion::bump(User::PRESENCE_VERSION_KEY);
        }

        $this->info("Reset {$count} of {$ids->count()} stale mood presences (offline since before {$cutoff->toDateTimeString()}).");

        if ($count < $ids->count()) {
            Log::warning('presence:reset-stale left rows unreset after chunk retries', ['remaining' => $ids->count() - $count]);
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function resetChunks($chunks, Carbon $cutoff): int
    {
        $count = 0;

        foreach ($chunks as $chunk) {
            try {
                $count += DB::transaction(function () use ($chunk, $cutoff): int {
                    return User::query()
                        ->whereIn('id', $chunk)
                        ->whereIn('presence', PresenceStatus::moodValues())
                        ->where(fn ($query) => $query->whereNull('last_seen')->orWhere('last_seen', '<', $cutoff))
                        ->toBase()
                        ->update(['presence' => PresenceStatus::default()->value, 'focus_until' => null]);
                }, 3);
            } catch (Throwable) {
                Log::warning('presence:reset-stale chunk failed after retries', ['ids' => $chunk->values()->all()]);
            }
        }

        return $count;
    }
}
