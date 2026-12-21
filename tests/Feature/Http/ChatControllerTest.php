<?php

namespace Tests\Feature\Http;

use App\Livewire\Dashboard\Channel\Actions\SendChannelMessageAction;
use App\Models\Channel;
use App\Models\ChannelMessage;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ChatControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['chat.live.contact' => true]);
        config(['chat.pulse.contact' => true]);
        Cache::forget('chat-live:cid:contact');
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

    private function join(Channel $channel, User $user, string $role = 'member'): void
    {
        $channel->memberUsers()->syncWithoutDetaching([$user->id => [
            'role' => $role, 'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]]);
    }

    private function pair(): array
    {
        return User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
    }

    private function send(User $as, array $overrides = []): TestResponse
    {
        return $this->actingAs($as)->withSession(['_token' => 'tok'])->postJson(route('chat.send'), array_replace([
            '_token' => 'tok',
            'uid' => (string) $as->id,
            'scope' => 'contact',
            'room' => 0,
            'body' => 'hello',
            'cid' => 'cid-aaaa-0001',
        ], $overrides));
    }

    public function test_a_guest_is_rejected_on_send(): void
    {
        $this->postJson(route('chat.send'), ['room' => 1, 'body' => 'x', 'cid' => 'cid-aaaa-0001'])->assertUnauthorized();
    }

    public function test_rewrite_endpoint_guards_session_token_identity_and_shape_before_any_ai_work(): void
    {
        [$me] = $this->pair();
        $body = ['_token' => 'tok', 'uid' => (string) $me->id, 'scope' => 'contact', 'room' => 0, 'text' => 'salam'];
        $post = fn (array $over = []) => $this->actingAs($me)->withSession(['_token' => 'tok'])->postJson(route('chat.rewrite'), array_replace($body, $over));

        $this->postJson(route('chat.rewrite'), $body)->assertUnauthorized();
        $post(['_token' => 'bad'])->assertStatus(419);
        $post(['uid' => '0'])->assertStatus(409)->assertJsonPath('reason', 'identity');
        $post(['scope' => 'other'])->assertStatus(422);
        $post(['scope' => 'channel', 'room' => 0])->assertStatus(422);
        $post(['text' => ['x']])->assertStatus(422);
    }

    public function test_rewrite_endpoint_returns_the_ai_text_json_and_charges_the_quota_once(): void
    {
        [$me] = $this->pair();
        config(['ai.gateway.key' => 'test-key', 'ai.gateway.url' => 'https://gateway.test/v1', 'ai.gateway.model' => 'Gemini-3-Flash-Preview', 'app.off' => []]);
        Http::swap(new HttpFactory);
        Http::fake(['*' => Http::response([
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['answer' => 'سلام، حالتان خوب است؟'], JSON_UNESCAPED_UNICODE)]]],
            'usage' => ['total_tokens' => 42],
        ])]);
        Cache::forget(Message::quotaKey($me->id));
        $this->beforeApplicationDestroyed(fn () => Cache::forget(Message::quotaKey($me->id)));

        $this->actingAs($me)->withSession(['_token' => 'tok'])
            ->postJson(route('chat.rewrite'), ['_token' => 'tok', 'uid' => (string) $me->id, 'scope' => 'contact', 'room' => 0, 'text' => 'salam khoobi'])
            ->assertOk()
            ->assertHeader('Cache-Control')
            ->assertJsonPath('answer', 'سلام، حالتان خوب است؟')
            ->assertJsonPath('error', null);

        $this->assertSame(1, Message::quotaUsed($me->id));
    }

    public function test_a_uid_mismatch_is_a_409_identity(): void
    {
        [$me, $peer] = $this->pair();

        $this->send($me, ['room' => $peer->id, 'uid' => (string) $peer->id])->assertStatus(409)->assertJsonPath('reason', 'identity');
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_a_send_is_stored_with_its_client_id(): void
    {
        [$me, $peer] = $this->pair();

        $res = $this->send($me, ['room' => $peer->id])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('dup', false);

        $row = Message::where('sender_id', $me->id)->where('client_id', 'cid-aaaa-0001')->first();
        $this->assertNotNull($row);
        $this->assertSame($row->id, $res->json('id'));
        $this->assertSame($peer->id, (int) $row->recipient_id);
    }

    public function test_the_same_cid_again_is_a_dup_with_the_same_id(): void
    {
        [$me, $peer] = $this->pair();

        $first = $this->send($me, ['room' => $peer->id])->assertOk();
        $again = $this->send($me, ['room' => $peer->id])->assertOk()->assertJsonPath('dup', true);

        $this->assertSame($first->json('id'), $again->json('id'));
        $this->assertSame(1, Message::where('sender_id', $me->id)->where('client_id', 'cid-aaaa-0001')->count());
    }

    public function test_the_same_cid_to_another_recipient_is_a_422_cid(): void
    {
        [$me, $peer] = $this->pair();
        $other = User::factory()->create(['status' => 'active', 'type' => 'employee']);

        $this->send($me, ['room' => $peer->id])->assertOk();
        $this->send($me, ['room' => $other->id])->assertStatus(422)->assertJsonPath('reason', 'cid');

        $this->assertSame(0, Message::where('sender_id', $me->id)->where('recipient_id', $other->id)->count());
    }

    public function test_the_same_cid_with_a_different_body_is_a_422_cid(): void
    {
        [$me, $peer] = $this->pair();

        $this->send($me, ['room' => $peer->id])->assertOk();
        $this->send($me, ['room' => $peer->id, 'body' => 'changed'])->assertStatus(422)->assertJsonPath('reason', 'cid');

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
    }

    public function test_invalid_room_body_and_cid_are_422_validation(): void
    {
        [$me, $peer] = $this->pair();

        foreach ([['room' => 'abc'], ['room' => 0], ['body' => ''], ['body' => '   '], ['cid' => 'short'], ['cid' => 'bad cid with spaces!']] as $bad) {
            $this->send($me, $bad + ['room' => $peer->id])->assertStatus(422)->assertJsonPath('reason', 'validation');
        }

        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    private function sendChannelFor(User $owner, array $members = []): Channel
    {
        $channel = Channel::create(['name' => 'Fast send', 'slug' => 'fast-send-' . uniqid(), 'type' => 'open', 'owner_id' => $owner->id]);

        foreach ($members as $user) {
            $this->join($channel, $user);
        }

        return $channel;
    }

    private function sendChannel(User $as, Channel $channel, array $overrides = []): TestResponse
    {
        return $this->send($as, array_replace(['scope' => 'channel', 'room' => $channel->id], $overrides));
    }

    private function enableChannel(): void
    {
        config(['chat.live.channel' => true]);
        Cache::forget('chat-live:cid:channel');
    }

    public function test_a_missing_scope_is_a_404_off(): void
    {
        [$me, $peer] = $this->pair();

        $this->send($me, ['room' => $peer->id, 'scope' => null])->assertStatus(404)->assertJsonPath('reason', 'off');
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_channel_scope_is_a_404_off_when_the_flag_is_off(): void
    {
        [$me] = $this->pair();
        $channel = $this->sendChannelFor($me, [$me]);
        config(['chat.live.channel' => false]);

        $this->sendChannel($me, $channel)->assertStatus(404)->assertJsonPath('reason', 'off');
        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_is_stored_with_its_client_id(): void
    {
        $this->enableChannel();
        [$me] = $this->pair();
        $channel = $this->sendChannelFor($me, [$me]);

        $res = $this->sendChannel($me, $channel)->assertOk()->assertJsonPath('ok', true)->assertJsonPath('dup', false);

        $row = ChannelMessage::where('sender_id', $me->id)->where('client_id', 'cid-aaaa-0001')->first();
        $this->assertNotNull($row);
        $this->assertSame($row->id, $res->json('id'));
        $this->assertSame($channel->id, (int) $row->channel_id);
    }

    public function test_channel_same_cid_again_is_a_dup_with_the_same_id(): void
    {
        $this->enableChannel();
        [$me] = $this->pair();
        $channel = $this->sendChannelFor($me, [$me]);

        $first = $this->sendChannel($me, $channel)->assertOk();
        $again = $this->sendChannel($me, $channel)->assertOk()->assertJsonPath('dup', true);

        $this->assertSame($first->json('id'), $again->json('id'));
        $this->assertSame(1, ChannelMessage::where('sender_id', $me->id)->where('client_id', 'cid-aaaa-0001')->count());
    }

    public function test_channel_same_cid_to_another_channel_is_a_422_cid(): void
    {
        $this->enableChannel();
        [$me] = $this->pair();
        $one = $this->sendChannelFor($me, [$me]);
        $two = $this->sendChannelFor($me, [$me]);

        $this->sendChannel($me, $one)->assertOk();
        $this->sendChannel($me, $two)->assertStatus(422)->assertJsonPath('reason', 'cid');

        $this->assertSame(0, ChannelMessage::where('channel_id', $two->id)->count());
    }

    public function test_channel_viewer_is_a_403_forbidden(): void
    {
        $this->enableChannel();
        [$owner, $viewer] = $this->pair();
        $channel = $this->sendChannelFor($owner, [$owner]);
        $this->join($channel, $viewer, 'viewer');

        $this->sendChannel($viewer, $channel)->assertStatus(403)->assertJsonPath('reason', 'forbidden');
        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_non_member_and_removed_member_are_a_403_forbidden(): void
    {
        $this->enableChannel();
        [$owner, $stranger] = $this->pair();
        $removed = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        $channel = $this->sendChannelFor($owner, [$owner, $removed]);
        $channel->memberUsers()->detach($removed->id);

        $this->sendChannel($stranger, $channel)->assertStatus(403)->assertJsonPath('reason', 'forbidden');
        $this->sendChannel($removed, $channel, ['cid' => 'cid-aaaa-0002'])->assertStatus(403)->assertJsonPath('reason', 'forbidden');
        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_soft_deleted_channel_is_a_403_forbidden(): void
    {
        $this->enableChannel();
        [$me] = $this->pair();
        $channel = $this->sendChannelFor($me, [$me]);
        $channel->delete();

        $this->sendChannel($me, $channel)->assertStatus(403)->assertJsonPath('reason', 'forbidden');
        $this->assertSame(0, ChannelMessage::withTrashed()->where('channel_id', $channel->id)->count());
    }

    public function test_channel_body_limit_is_4000_and_contact_limit_stays_2000(): void
    {
        $this->enableChannel();
        [$me, $peer] = $this->pair();
        $channel = $this->sendChannelFor($me, [$me]);

        $this->sendChannel($me, $channel, ['body' => str_repeat('a', 4001)])->assertStatus(422)->assertJsonPath('reason', 'validation');
        $this->send($me, ['room' => $peer->id, 'body' => str_repeat('a', 2001)])->assertStatus(422)->assertJsonPath('reason', 'validation');

        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_channel_cid_of_a_soft_deleted_message_is_not_recreated(): void
    {
        $this->enableChannel();
        [$me] = $this->pair();
        $channel = $this->sendChannelFor($me, [$me]);

        $first = $this->sendChannel($me, $channel)->assertOk();
        ChannelMessage::whereKey($first->json('id'))->first()->delete();

        $again = $this->sendChannel($me, $channel)->assertOk()->assertJsonPath('dup', true);

        $this->assertSame($first->json('id'), $again->json('id'));
        $this->assertSame(1, ChannelMessage::withTrashed()->where('sender_id', $me->id)->where('client_id', 'cid-aaaa-0001')->count());
    }

    public function test_an_inactive_sender_is_a_403(): void
    {
        [$me, $peer] = $this->pair();
        $me->forceFill(['status' => 'inactive'])->save();

        $this->send($me, ['room' => $peer->id])->assertForbidden();
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    private function users(int $count = 2): array
    {
        return User::factory()->count($count)->create(['status' => 'active', 'type' => 'employee'])->all();
    }

    private function pulse(User $as, mixed $room): TestResponse
    {
        return $this->actingAs($as)->getJson(route('chat.pulse', ['room' => $room]));
    }

    public function test_flag_off_is_a_404_off(): void
    {
        config(['chat.pulse.contact' => false]);
        [$me, $peer] = $this->users();

        $this->pulse($me, $peer->id)->assertNotFound()->assertJsonPath('reason', 'off');
    }

    public function test_a_guest_is_rejected_on_pulse(): void
    {
        $this->getJson(route('chat.pulse', ['room' => 1]))->assertUnauthorized();
    }

    public function test_an_invalid_room_is_a_422(): void
    {
        [$me] = $this->users(1);

        foreach ([0, -1, 'abc'] as $bad) {
            $this->pulse($me, $bad)->assertStatus(422)->assertJsonPath('reason', 'validation');
        }
    }

    public function test_flag_on_returns_the_digest_without_caching(): void
    {
        [$me, $peer] = $this->users();

        $res = $this->pulse($me, $peer->id)->assertOk()->assertJsonPath('ok', true)->assertJsonPath('room', $peer->id);

        $this->assertIsString($res->json('sv'));
        $this->assertIsString($res->json('rv'));
        $this->assertIsString($res->json('ty'));
        $this->assertIsString($res->json('bv'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_the_contact_pulse_badge_version_moves_for_a_dm_and_for_a_message_in_one_of_my_channels(): void
    {
        [$me, $peer, $other] = $this->users(3);
        $channel = $this->pulseChannelFor($other, [$me, $other]);

        $first = $this->pulse($me, $peer->id)->assertOk()->json('bv');
        Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'hi']);
        $second = $this->pulse($me, $peer->id)->assertOk()->json('bv');
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'hello']);
        $third = $this->pulse($me, $peer->id)->assertOk()->json('bv');

        $this->assertNotSame($first, $second);
        $this->assertNotSame($second, $third);
    }

    public function test_a_message_between_the_pair_changes_sv_and_rv(): void
    {
        [$me, $peer] = $this->users();

        $before = $this->pulse($me, $peer->id)->assertOk();
        Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'hi']);
        $after = $this->pulse($me, $peer->id)->assertOk();

        $this->assertNotSame($before->json('sv'), $after->json('sv'));
        $this->assertNotSame($before->json('rv'), $after->json('rv'));
    }

    public function test_a_message_between_other_users_does_not_change_my_rv(): void
    {
        [$me, $peer, $a, $b] = $this->users(4);

        $before = $this->pulse($me, $peer->id)->assertOk();
        Message::create(['sender_id' => $a->id, 'recipient_id' => $b->id, 'body' => 'hi']);
        $after = $this->pulse($me, $peer->id)->assertOk();

        $this->assertSame($before->json('rv'), $after->json('rv'));
    }

    private function pulseChannelFor(User $owner, array $members = []): Channel
    {
        $channel = Channel::create(['name' => 'Pulse', 'slug' => 'pulse-' . uniqid(), 'type' => 'open', 'owner_id' => $owner->id]);
        Cache::forget("typing:ch:{$channel->id}");

        foreach ($members as $user) {
            $this->join($channel, $user);
        }

        return $channel;
    }

    private function pulseChannel(User $as, mixed $room): TestResponse
    {
        return $this->actingAs($as)->getJson(route('chat.pulse', ['room' => $room, 'scope' => 'channel']));
    }

    private function channelPulseOn(): void
    {
        config(['chat.pulse.channel' => true]);
    }

    public function test_channel_member_gets_the_digest_without_caching(): void
    {
        $this->channelPulseOn();
        [$me, $peer] = $this->users();
        $channel = $this->pulseChannelFor($me, [$me, $peer]);

        $res = $this->pulseChannel($me, $channel->id)->assertOk()->assertJsonPath('ok', true)->assertJsonPath('room', $channel->id);

        $this->assertIsString($res->json('sv'));
        $this->assertIsString($res->json('rv'));
        $this->assertIsString($res->json('ty'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_channel_non_member_is_a_403(): void
    {
        $this->channelPulseOn();
        [$me, $stranger] = $this->users();
        $channel = $this->pulseChannelFor($me, [$me]);

        $this->pulseChannel($stranger, $channel->id)->assertForbidden()->assertJsonPath('reason', 'forbidden');
    }

    public function test_channel_member_added_after_a_warm_cache_is_not_a_403(): void
    {
        $this->channelPulseOn();
        [$me, $owner] = $this->users();
        $first = $this->pulseChannelFor($owner, [$owner, $me]);
        $second = $this->pulseChannelFor($owner, [$owner]);

        $this->pulseChannel($me, $first->id)->assertOk();
        $this->join($second, $me);

        $this->pulseChannel($me, $second->id)->assertOk()->assertJsonPath('room', $second->id);
    }

    public function test_channel_removed_member_is_a_403_once_the_cache_entry_is_gone(): void
    {
        $this->channelPulseOn();
        [$me, $owner] = $this->users();
        $channel = $this->pulseChannelFor($owner, [$owner, $me]);

        $this->pulseChannel($me, $channel->id)->assertOk();
        $channel->memberUsers()->detach($me->id);
        Cache::forget("ch:ids:{$me->id}");

        $this->pulseChannel($me, $channel->id)->assertForbidden()->assertJsonPath('reason', 'forbidden');
    }

    public function test_channel_message_by_another_member_changes_sv_and_rv(): void
    {
        $this->channelPulseOn();
        [$me, $peer] = $this->users();
        $channel = $this->pulseChannelFor($me, [$me, $peer]);

        $before = $this->pulseChannel($me, $channel->id)->assertOk();
        app(SendChannelMessageAction::class)->create($peer->id, $channel->id, 'hello', null);
        $after = $this->pulseChannel($me, $channel->id)->assertOk();

        $this->assertNotSame($before->json('sv'), $after->json('sv'));
        $this->assertNotSame($before->json('rv'), $after->json('rv'));
    }

    public function test_channel_ty_follows_other_members_typing_and_excludes_self(): void
    {
        $this->channelPulseOn();
        [$me, $peer] = $this->users();
        $channel = $this->pulseChannelFor($me, [$me, $peer]);
        $key = "typing:ch:{$channel->id}";
        $now = now()->timestamp;

        $this->assertSame('0', $this->pulseChannel($me, $channel->id)->json('ty'));

        Cache::put($key, [$me->id => [$me->name, $now + 8]], now()->addSeconds(60));
        $this->assertSame('0', $this->pulseChannel($me, $channel->id)->json('ty'));

        Cache::put($key, [$peer->id => [$peer->name, $now - 5]], now()->addSeconds(60));
        $this->assertSame('0', $this->pulseChannel($me, $channel->id)->json('ty'));

        Cache::put($key, [$peer->id => [$peer->name, $now + 8], $me->id => [$me->name, $now + 8]], now()->addSeconds(60));
        $ty = $this->pulseChannel($me, $channel->id)->json('ty');

        $this->assertNotSame('0', $ty);
        $this->assertSame((string) crc32($peer->name), $ty);
    }

    public function test_channel_flag_off_is_a_404_off(): void
    {
        config(['chat.pulse.channel' => false]);
        [$me] = $this->users(1);
        $channel = $this->pulseChannelFor($me, [$me]);

        $this->pulseChannel($me, $channel->id)->assertNotFound()->assertJsonPath('reason', 'off');
    }

    public function test_contact_scope_and_no_scope_still_serve_the_contact_digest(): void
    {
        $this->channelPulseOn();
        [$me, $peer] = $this->users();

        $this->actingAs($me)->getJson(route('chat.pulse', ['room' => $peer->id, 'scope' => 'contact']))
            ->assertOk()->assertJsonPath('room', $peer->id);
        $this->pulse($me, $peer->id)->assertOk()->assertJsonPath('room', $peer->id);
    }

    public function test_the_pulse_runs_no_message_query(): void
    {
        [$me, $peer] = $this->users();
        $this->pulse($me, $peer->id);

        $sql = [];
        DB::listen(function ($query) use (&$sql) {
            $sql[] = $query->sql;
        });

        $this->pulse($me, $peer->id)->assertOk();

        foreach ($sql as $statement) {
            $this->assertStringNotContainsString('messages', $statement);
        }
    }
}
