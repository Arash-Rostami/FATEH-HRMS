<?php

namespace App\Models\Concerns;

use App\Enums\FeedCategory;
use App\Livewire\Dashboard\Tab\Actions\ShareEventAction;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

trait HasLottery
{
    public const LOTTERY_EVENT_PREFIX = 'مهلت رأی قرعه‌کشی فید #';

    public static function isLotteryEvent(?string $description): bool
    {
        return $description !== null && str_starts_with($description, self::LOTTERY_EVENT_PREFIX);
    }

    protected static function bootHasLottery(): void
    {
        static::saved(self::syncLotteryEvent(...));
        static::deleting(self::deleteLotteryEvent(...));
    }

    private static function deleteLotteryEvent(self $feed): void
    {
        $feed->lotteryEvent()?->delete();
    }

    private static function syncLotteryEvent(self $feed): void
    {
        if (!$feed->wasRecentlyCreated && !$feed->wasChanged(['lottery', 'category', 'active', 'content', 'departments'])) {
            return;
        }

        $event = $feed->lotteryEvent();
        $settings = $feed->active ? $feed->lotterySettings() : null;

        if (empty($settings['calendar'])) {
            $event?->delete();
        } elseif ($event || Carbon::parse($settings['closes_at'])->isFuture()) {
            $feed->publishLotteryEvent($event, $settings['closes_at']);
        }
    }

    public function resyncLotteryEvent(): void
    {
        $settings = $this->active ? $this->lotterySettings() : null;

        if (!empty($settings['calendar']) && ($event = $this->lotteryEvent())) {
            $this->publishLotteryEvent($event, $settings['closes_at']);
        }
    }

    private function lotteryEvent(): ?Event
    {
        $id = $this->lottery['event_id'] ?? $this->getOriginal('lottery')['event_id'] ?? null;

        return $id ? Event::find($id) : null;
    }

    private function publishLotteryEvent(?Event $event, string $closesAt): void
    {
        $event ??= new Event([
            'user_id' => $this->user_id,
            'countdown' => ['enabled' => true, 'mood' => 'happy', 'confetti' => false, 'messages' => []],
        ]);
        $restricted = !empty($this->audienceCodes());

        $event->fill([
            'title' => __('resources/feed/strings.lottery.event_title', ['title' => $this->lotteryTitle()]),
            'description' => self::LOTTERY_EVENT_PREFIX . $this->id,
            'date' => $closesAt,
            'private' => $restricted,
        ])->save();

        app(ShareEventAction::class)->execute($event->id, (int) $event->user_id, $restricted ? $this->audienceUsers()->pluck('id')->all() : []);

        if (($this->lottery['event_id'] ?? null) === $event->id) {
            return;
        }

        $this->lottery = [...$this->lottery, 'event_id' => $event->id];
        $this->newQueryWithoutScopes()->toBase()->where('id', $this->id)->update(['lottery' => json_encode($this->lottery)]);
    }

    public function lotteryTitle(): string
    {
        return Str::limit(trim(html_entity_decode(strip_tags((string) $this->content))), 60);
    }

    public function presentWinnerIds(): array
    {
        return array_column(
            array_filter($this->lotterySettings()['winners'] ?? [], fn (array $winner) => empty($winner['absent_at'])),
            'user_id'
        );
    }

    public function lotterySettings(): ?array
    {
        if (!$this->lottery || $this->category !== FeedCategory::Poll->value || tenantOff('feed:lottery')) {
            return null;
        }

        return $this->lottery;
    }
}
