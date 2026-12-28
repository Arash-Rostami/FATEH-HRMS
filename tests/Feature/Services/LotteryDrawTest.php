<?php

namespace Tests\Feature\Services;

use App\Models\Feed;
use App\Models\Permission;
use App\Models\Poll;
use App\Models\User;
use App\Services\LotteryDraw;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LotteryDrawTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    private function useMysql(): void
    {
        $env = base_path('.env');
        if (is_file($env)) {
            $vals = [];
            foreach (explode("\n", (string) file_get_contents($env)) as $line) {
                if (preg_match('/^\s*(DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD)\s*=\s*(.*)$/', $line, $m)) {
                    $vals[$m[1]] = trim(preg_replace('/\s+#.*$/', '', trim($m[2])), "\"' \t");
                }
            }
            $map = ['DB_HOST' => 'host', 'DB_PORT' => 'port', 'DB_DATABASE' => 'database', 'DB_USERNAME' => 'username', 'DB_PASSWORD' => 'password'];
            foreach ($map as $envKey => $cfgKey) {
                if (isset($vals[$envKey])) {
                    config(['database.connections.mysql.' . $cfgKey => $vals[$envKey]]);
                }
            }
        }
        DB::purge('mysql');
        config(['database.default' => 'mysql']);
    }

    public function test_pool_excludes_insiders_and_prior_winners_and_honours_the_chosen_options(): void
    {
        $member = fn (string $role = 'user'): User => User::factory()->create(['status' => 'active', 'role' => $role]);
        [$creator, $runner, $editor, $winner, $eligible, $otherChoice] = [$member(), $member(), $member(), $member(), $member(), $member()];
        $developer = $member('developer');
        Permission::create(['user_id' => $editor->id, 'abilities' => [['module' => 'feed', 'actions' => ['view']]]]);

        $feed = Feed::factory()->create([
            'user_id' => $creator->id,
            'category' => 'Poll',
            'poll_options' => ['single', '1', '1', 'A', 'B'],
            'lottery' => ['pool' => [0], 'runners' => [$runner->id], 'winners' => [['user_id' => $winner->id]], 'closes_at' => now()->subHour()->toDateTimeString()],
        ]);

        foreach ([$creator, $runner, $editor, $developer, $winner, $eligible] as $voter) {
            Poll::create(['feed_id' => $feed->id, 'user_id' => $voter->id, 'option_index' => 0]);
        }
        Poll::create(['feed_id' => $feed->id, 'user_id' => $otherChoice->id, 'option_index' => 1]);

        $this->assertSame([$eligible->id], app(LotteryDraw::class)->pool($feed)->pluck('id')->all());

        $feed->lottery = [...$feed->lottery, 'pool' => null];
        $this->assertEqualsCanonicalizing([$eligible->id, $otherChoice->id], app(LotteryDraw::class)->pool($feed)->pluck('id')->all());
    }
}
