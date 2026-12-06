<?php

namespace App\Jobs;

use App\Models\Channel;
use App\Models\ChannelMessage;
use App\Models\Message;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Menu\Notifications\ChannelNudge;
use App\Services\Menu\Notifications\ContactNudge;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use DateTimeInterface;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendChatPushJob implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const SCOPE_FOCUS = 'focus-summary';

    private const MAX_ROUNDS = 5;

    private const RETRY_DELAY = 65;

    private const FOCUS_TAG = 'alert-focus-summary';

    private const USER_COLUMNS = ['users.id', 'users.name', 'users.presence', 'users.focus_until'];

    public int $maxExceptions = 1;

    public int $uniqueFor = 60;

    public int $timeout = 120;

    public bool $failOnTimeout = true;

    public function __construct(
        public string $scope,
        public int $subjectId,
        public int $senderId,
        public array $only = [],
        public int $round = 0,
    ) {}

    public static function fire(string $scope, int $subjectId, int $senderId): void
    {
        if (! self::configured()) {
            return;
        }

        DB::afterCommit(function () use ($scope, $subjectId, $senderId) {
            try {
                static::dispatch($scope, $subjectId, $senderId);
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    public function middleware(): array
    {
        return [(new WithoutOverlapping('chat-push'))->releaseAfter(2)->expireAfter(150)];
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(15);
    }

    public function uniqueId(): string
    {
        return "{$this->scope}|{$this->subjectId}|{$this->senderId}|{$this->round}";
    }

    public function handle(): void
    {
        match ($this->scope) {
            'confirm' => $this->confirm(),
            'contact' => $this->contact(),
            'channel' => $this->channel(),
            self::SCOPE_FOCUS => $this->alert(),
            default => null,
        };
    }

    public static function configured(): bool
    {
        return filled(config('services.webpush.private'))
            && filled(config('services.webpush.public'))
            && filled(config('services.webpush.subject'));
    }

    private function alert(): void
    {
        $user = User::visibleOnBoard()->find($this->subjectId, self::USER_COLUMNS);

        if (! $user || $user->isFocusing()) {
            return;
        }

        $contact = tenantOff('contact') ? 0 : Message::totalUnreadFor($user->id);
        $channel = tenantOff('channel') ? 0 : ChannelMessage::totalUnreadFor($user->id);

        $unread = fn (PushSubscription $subscription): int => ($subscription->contact ? $contact : 0)
            + ($subscription->channel ? $channel : 0);

        $subscriptions = $this->restricted(PushSubscription::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->where('contact', true)->orWhere('channel', true)))
            ->get()
            ->filter(fn (PushSubscription $subscription) => $unread($subscription) > 0);

        if ($subscriptions->isEmpty()) {
            return;
        }

        $this->continueWith(PushSubscription::send($subscriptions, fn (PushSubscription $subscription) => [
            'type' => 'alert',
            'title' => 'زمان تمرکز به پایان رسید',
            'body' => $this->unreadBody($unread($subscription)),
            'url' => '/',
            'tag' => self::FOCUS_TAG,
            'endpoint' => $subscription->endpoint,
        ], self::FOCUS_TAG));
    }

    private function confirm(): void
    {
        $subscriptions = PushSubscription::whereKey($this->subjectId)->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        PushSubscription::send($subscriptions, fn (PushSubscription $subscription) => [
            'type' => 'confirm',
            'title' => 'اعلان‌ها فعال شد',
            'body' => 'از این پس پیام‌های جدید را اینجا می‌بینید.',
            'url' => '/',
            'tag' => 'push-confirm',
            'endpoint' => $subscription->endpoint,
        ]);
    }

    private function contact(): void
    {
        $sender = tenantOff('contact') ? null : User::visibleOnBoard()->find($this->senderId);

        if (! $sender) {
            return;
        }

        $unread = Message::unreadCountsFrom($this->senderId)[$this->subjectId] ?? 0;

        if ($unread > 0) {
            $this->deliver([$this->subjectId => $unread], new ContactNudge, $sender);
        }
    }

    private function channel(): void
    {
        $channel = tenantOff('channel') ? null : Channel::find($this->subjectId);

        if (! $channel) {
            return;
        }

        $counts = Arr::except(Channel::unreadCountsFor($this->subjectId), $this->senderId);

        $this->deliver($counts, new ChannelNudge, $channel);
    }

    private function deliver(array $counts, ContactNudge|ChannelNudge $nudge, User|Channel $subject): void
    {
        if ($counts === []) {
            return;
        }

        $users = User::visibleOnBoard()
            ->whereIn('users.id', array_keys($counts))
            ->get(self::USER_COLUMNS)
            ->keyBy('id')
            ->reject(fn (User $user) => $user->isFocusing());

        $subscriptions = $this->restricted(PushSubscription::query()
            ->whereIn('user_id', $users->keys())
            ->where($this->scope, true))
            ->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $tag = $this->scope.'-'.($this->scope === 'contact' ? $this->senderId : $this->subjectId);
        $url = $nudge->url($subject);

        $this->continueWith(PushSubscription::send($subscriptions, fn (PushSubscription $subscription) => [
            'type' => 'chat',
            'title' => $nudge->title($subject, $users[$subscription->user_id]),
            'body' => $this->unreadBody($counts[$subscription->user_id]),
            'url' => $url,
            'tag' => $tag,
            'scope' => $this->scope,
            'badge' => (int) $counts[$subscription->user_id],
            'endpoint' => $subscription->endpoint,
        ], $tag));
    }

    private function continueWith(array $skipped): void
    {
        if ($skipped === [] || $this->round >= self::MAX_ROUNDS) {
            return;
        }

        static::dispatch($this->scope, $this->subjectId, $this->senderId, $skipped, $this->round + 1)
            ->delay(self::RETRY_DELAY);
    }

    private function restricted(Builder $query): Builder
    {
        return $query->when($this->only, fn (Builder $query, array $only) => $query->whereKey($only));
    }

    private function unreadBody(int $count): string
    {
        return convertToPersian($count).' پیام خوانده‌نشده';
    }
}
