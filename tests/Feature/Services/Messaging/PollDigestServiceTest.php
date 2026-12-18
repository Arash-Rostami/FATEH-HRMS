<?php

namespace Tests\Feature\Services\Messaging;

use App\Models\Channel;
use App\Models\ChannelMessage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use App\Services\Messaging\PollDigestService;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class PollDigestServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        $this->runAfterCommitNow();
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

    private function runAfterCommitNow(): void
    {
        DB::connection()->setTransactionManager(new class extends DatabaseTransactionsManager {
            public function addCallback($callback)
            {
                $callback();
            }
        });
    }

    private function socket(bool $on): void
    {
        config([
            'chat.socket.contact' => $on,
            'chat.pulse.contact' => $on,
            'broadcasting.default' => $on ? 'reverb' : 'null',
        ]);
    }

    private function broadcaster(): MockInterface
    {
        $broadcaster = Mockery::mock(Broadcaster::class);
        Broadcast::shouldReceive('connection')->andReturn($broadcaster);

        return $broadcaster;
    }

    private function runDeferred(): void
    {
        app(DeferredCallbackCollection::class)->invoke();
    }

    public function test_tenant_socket_key_turns_socket_off_but_keeps_pulse(): void
    {
        $this->socket(true);
        config(['app.off' => ['contact:socket']]);

        $this->assertFalse(chatSocketOn('contact'));
        $this->assertTrue(chatPulseOn('contact'));
    }

    public function test_switch_off_queues_no_broadcast_and_does_not_throw(): void
    {
        $this->socket(false);
        $this->broadcaster()->shouldNotReceive('broadcast');

        PollDigestService::bump('dm:sv:5');

        $this->assertCount(0, app(DeferredCallbackCollection::class));
        $this->runDeferred();
    }

    public function test_switch_on_sends_one_signal_with_only_a_version(): void
    {
        $this->socket(true);
        $this->broadcaster()->shouldReceive('broadcast')->once()->withArgs(function ($channels, $event, $payload) {
            return $channels === ['private-chat.5'] && $event === 'chat.signal' && array_keys($payload) === ['v', 's'] && $payload['s'] === 'contact';
        });

        PollDigestService::bump('dm:sv:5');
        $this->runDeferred();
    }

    public function test_the_pair_key_signals_both_users(): void
    {
        $this->socket(true);
        $this->broadcaster()->shouldReceive('broadcast')->once()->withArgs(function ($channels, $event) {
            return $channels === ['private-chat.3', 'private-chat.9'] && $event === 'chat.signal';
        });

        PollDigestService::bump('dm:rv:3:9');
        $this->runDeferred();
    }

    public function test_several_bumps_collapse_into_one_broadcast(): void
    {
        $this->socket(true);
        $this->broadcaster()->shouldReceive('broadcast')->once()->withArgs(function ($channels) {
            sort($channels);

            return $channels === ['private-chat.3', 'private-chat.5', 'private-chat.9'];
        });

        PollDigestService::bump('dm:sv:5');
        PollDigestService::bump('dm:sv:5');
        PollDigestService::bump('dm:rv:3:9');
        $this->runDeferred();
    }

    public function test_a_throwing_broadcaster_does_not_propagate(): void
    {
        $this->socket(true);
        $this->broadcaster()->shouldReceive('broadcast')->once()->andThrow(new RuntimeException('down'));

        PollDigestService::bump('dm:sv:5');
        $this->runDeferred();

        $this->assertTrue(true);
    }

    public function test_broadcast_auth_allows_own_channel_only(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'k',
            'broadcasting.connections.reverb.secret' => 's',
            'broadcasting.connections.reverb.app_id' => '1',
        ]);
        app()->forgetInstance(BroadcastManager::class);
        Broadcast::clearResolvedInstances();
        require base_path('routes/channels.php');
        [$me, $other] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();

        $this->actingAs($me)->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => "private-chat.{$me->id}"])
            ->assertOk()->assertJsonStructure(['auth']);

        $this->actingAs($me)->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => "private-chat.{$other->id}"])
            ->assertForbidden();
    }

    private function channelSocket(bool $on = true): void
    {
        config([
            'chat.live.channel' => true,
            'chat.socket.channel' => $on,
            'chat.pulse.channel' => $on,
            'broadcasting.default' => $on ? 'reverb' : 'null',
        ]);
        Cache::forget('chat-live:cid:channel');
        Cache::forget('chat-signal:down');
        request()->attributes->remove('chat-socket:channel');
        request()->attributes->remove('chat-pulse:channel');
    }

    private function room(int $members = 3): array
    {
        $users = User::factory()->count($members + 1)->create(['status' => 'active', 'type' => 'employee'])->all();
        $outsider = array_pop($users);
        $channel = Channel::create(['name' => 'Signal', 'slug' => 'signal-' . uniqid(), 'type' => 'open', 'owner_id' => $users[0]->id]);

        foreach ($users as $i => $user) {
            $channel->memberUsers()->syncWithoutDetaching([$user->id => [
                'role' => $i === 0 ? 'admin' : 'member', 'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]]);
        }

        return [$channel, $users, $outsider];
    }

    private function sendChannel(User $as, Channel $channel, string $cid = 'cid-sig-0001'): TestResponse
    {
        return $this->actingAs($as)->withSession(['_token' => 'tok'])->postJson(route('chat.send'), [
            '_token' => 'tok', 'uid' => (string) $as->id, 'scope' => 'channel', 'room' => $channel->id, 'body' => 'secret text', 'cid' => $cid,
        ]);
    }

    public function test_a_channel_message_signals_every_member_once_and_nobody_else(): void
    {
        $this->channelSocket();
        [$channel, $users, $outsider] = $this->room(3);
        $this->broadcaster()->shouldReceive('broadcast')->once()->withArgs(function ($channels, $event, $payload) use ($users, $outsider) {
            $expected = array_map(fn ($u) => "private-chat.{$u->id}", $users);
            sort($expected);
            sort($channels);

            return $channels === $expected
                && !in_array("private-chat.{$outsider->id}", $channels, true)
                && $event === 'chat.signal'
                && array_keys($payload) === ['v', 's']
                && $payload['s'] === 'channel';
        });

        $this->sendChannel($users[0], $channel)->assertOk();
        $this->runDeferred();
    }

    public function test_the_channel_flag_off_broadcasts_nothing_while_contact_still_signals(): void
    {
        $this->channelSocket(false);
        config(['chat.socket.contact' => true, 'chat.pulse.contact' => true, 'broadcasting.default' => 'reverb']);
        request()->attributes->remove('chat-socket:contact');
        request()->attributes->remove('chat-pulse:contact');
        [$channel, $users] = $this->room(2);
        $this->broadcaster()->shouldReceive('broadcast')->once()->withArgs(function ($channels, $event, $payload) {
            return $channels === ['private-chat.5'] && ($payload['s'] ?? null) === 'contact';
        });

        PollDigestService::bump("ch:tv:{$channel->id}");
        PollDigestService::bump('dm:sv:5');
        $this->runDeferred();
    }

    public function test_reaction_pin_read_and_me_bumps_never_broadcast(): void
    {
        $this->channelSocket();
        $this->broadcaster()->shouldNotReceive('broadcast');

        PollDigestService::bump('ch:rv:7');
        PollDigestService::bump('ch:me:7');
        $this->assertCount(0, app(DeferredCallbackCollection::class));
        $this->runDeferred();
    }

    public function test_two_channel_messages_in_one_batch_make_a_single_broadcast(): void
    {
        $this->channelSocket();
        [$channel, $users] = $this->room(2);
        $this->broadcaster()->shouldReceive('broadcast')->once();

        ChannelMessage::create(['channel_id' => $channel->id, 'user_id' => $users[0]->id, 'body' => 'one']);
        ChannelMessage::create(['channel_id' => $channel->id, 'user_id' => $users[1]->id, 'body' => 'two']);
        $this->runDeferred();
    }

    public function test_a_failing_broadcaster_does_not_fail_the_send_and_trips_the_breaker(): void
    {
        $this->channelSocket();
        [$channel, $users] = $this->room(2);
        $this->broadcaster()->shouldReceive('broadcast')->once()->andThrow(new RuntimeException('down'));

        $this->sendChannel($users[0], $channel)->assertOk()->assertJsonPath('ok', true);
        $this->runDeferred();

        $this->assertTrue(Cache::has('chat-signal:down'));
        $this->assertSame(1, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_a_second_message_while_the_breaker_is_set_attempts_no_broadcast(): void
    {
        $this->channelSocket();
        [$channel, $users] = $this->room(2);
        Cache::put('chat-signal:down', 1, now()->addSeconds(30));
        $this->broadcaster()->shouldNotReceive('broadcast');

        $this->sendChannel($users[0], $channel, 'cid-sig-0002')->assertOk();
        $this->runDeferred();
    }

    public function test_a_mixed_dm_and_channel_batch_carries_no_scope(): void
    {
        $this->channelSocket();
        config(['chat.socket.contact' => true, 'chat.pulse.contact' => true]);
        request()->attributes->remove('chat-socket:contact');
        request()->attributes->remove('chat-pulse:contact');
        [$channel, $users] = $this->room(2);
        $this->broadcaster()->shouldReceive('broadcast')->once()->withArgs(function ($channels, $event, $payload) {
            return array_keys($payload) === ['v'];
        });

        PollDigestService::bump("ch:tv:{$channel->id}");
        PollDigestService::bump("dm:sv:{$users[0]->id}");
        $this->runDeferred();
    }

    public function test_broadcast_auth_rejects_a_guest(): void
    {
        $this->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => 'private-chat.1'])
            ->assertUnauthorized();
    }
}
