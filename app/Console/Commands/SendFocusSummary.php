<?php

namespace App\Console\Commands;

use App\Jobs\SendChatPushJob;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SendFocusSummary extends Command
{
    private const WINDOW_SECONDS = 300;

    protected $signature = 'focus:send-summary';

    protected $description = 'Queues one "focus ended" push for each user whose focus timer ran out in the last five minutes and who has chat push enabled.';

    public function handle(): int
    {
        if (! SendChatPushJob::configured()) {
            return self::SUCCESS;
        }

        $count = 0;

        User::query()
            ->select(['id', 'focus_until'])
            ->whereBetween('focus_until', [now()->subSeconds(self::WINDOW_SECONDS), now()])
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('push_subscriptions')
                ->whereColumn('push_subscriptions.user_id', 'users.id')
                ->where(fn ($inner) => $inner->where('contact', true)->orWhere('channel', true)))
            ->chunkById(100, function ($users) use (&$count) {
                foreach ($users as $user) {
                    $key = "focus-summary:{$user->id}:{$user->focus_until->timestamp}";

                    if (Cache::has($key)) {
                        continue;
                    }

                    try {
                        dispatch(new SendChatPushJob(SendChatPushJob::SCOPE_FOCUS, $user->id, $user->id));
                        Cache::put($key, 1, self::WINDOW_SECONDS * 3);
                        $count++;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });

        $this->info("Queued {$count} focus summaries.");

        return self::SUCCESS;
    }
}
