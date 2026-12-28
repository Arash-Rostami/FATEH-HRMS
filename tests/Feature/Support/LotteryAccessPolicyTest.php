<?php

namespace Tests\Feature\Support;

use App\Models\Feed;
use App\Models\User;
use App\Support\LotteryAccessPolicy;
use Tests\TestCase;

class LotteryAccessPolicyTest extends TestCase
{
    private function lotteryFeed(array $lottery = [], bool $active = true): Feed
    {
        return (new Feed())->forceFill([
            'category' => 'Poll',
            'active' => $active,
            'lottery' => ['closes_at' => now()->subHour()->toDateTimeString(), 'runners' => [7], ...$lottery],
        ]);
    }

    private function user(int $id): User
    {
        return (new User())->forceFill(['id' => $id]);
    }

    public function test_only_a_named_runner_can_run_and_only_after_closing_on_an_active_feed(): void
    {
        $open = ['closes_at' => now()->addHour()->toDateTimeString()];

        $this->assertTrue(LotteryAccessPolicy::canRun($this->lotteryFeed(), $this->user(7)));
        $this->assertFalse(LotteryAccessPolicy::canRun($this->lotteryFeed(), $this->user(8)));
        $this->assertFalse(LotteryAccessPolicy::canRun($this->lotteryFeed(), null));
        $this->assertFalse(LotteryAccessPolicy::canRun($this->lotteryFeed($open), $this->user(7)));
        $this->assertFalse(LotteryAccessPolicy::canRun($this->lotteryFeed(active: false), $this->user(7)));
    }

    public function test_voting_and_settings_lock_once_closed_or_drawn(): void
    {
        $open = ['closes_at' => now()->addHour()->toDateTimeString()];

        $this->assertTrue(LotteryAccessPolicy::canVote($this->lotteryFeed($open)));
        $this->assertFalse(LotteryAccessPolicy::canVote($this->lotteryFeed()));
        $this->assertTrue(LotteryAccessPolicy::canEditSettings($this->lotteryFeed($open)));
        $this->assertFalse(LotteryAccessPolicy::canEditSettings($this->lotteryFeed()));
        $this->assertFalse(LotteryAccessPolicy::canEditSettings($this->lotteryFeed([...$open, 'winners' => [['user_id' => 1]]])));
    }

    public function test_switching_the_lottery_off_removes_it_everywhere(): void
    {
        $off = config('app.off');

        try {
            config(['app.off' => ['feed:lottery']]);
            $feed = $this->lotteryFeed();

            $this->assertNull($feed->lotterySettings());
            $this->assertFalse(LotteryAccessPolicy::canRun($feed, $this->user(7)));
            $this->assertTrue(LotteryAccessPolicy::canVote($feed));
        } finally {
            config(['app.off' => $off]);
        }
    }
}
