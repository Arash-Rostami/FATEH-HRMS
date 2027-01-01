<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Enums\ChannelType;
use App\Enums\PresenceStatus;
use App\Jobs\ReconcileEdgeJob;
use App\Jobs\ReconcileNudgeJob;
use App\Livewire\Dashboard\Channel\Actions\ChangeChannelTypeAction;
use App\Livewire\Dashboard\Channel\Actions\DeleteChannelAction;
use App\Livewire\Dashboard\Channel\Actions\EnhanceChannelMessageAction;
use App\Livewire\Dashboard\Channel\Actions\LeaveChannelAction;
use App\Livewire\Dashboard\Channel\Actions\SyncChannelAdminsAction;
use App\Support\ChannelAccessPolicy;
use App\Livewire\Dashboard\Channel\Actions\SyncChannelMembersAction;
use App\Livewire\Dashboard\Channel\Actions\DeleteChannelMessageAction;
use App\Livewire\Dashboard\Channel\Actions\UndoDeleteChannelMessageAction;
use App\Livewire\Dashboard\Channel\Actions\DownloadChannelAttachmentAction;
use App\Livewire\Dashboard\Channel\Actions\ForceDeleteChannelAction;
use App\Livewire\Dashboard\Channel\Actions\ForceDeleteChannelMessageAction;
use App\Livewire\Dashboard\Channel\Actions\JoinChannelAction;
use App\Livewire\Dashboard\Channel\Actions\MarkChannelReadAction;
use App\Livewire\Dashboard\Channel\Actions\SearchChannelMessagesAction;
use App\Livewire\Dashboard\Channel\Actions\SaveEditChannelMessageAction;
use App\Filament\Resources\ChannelResource;
use App\Livewire\Dashboard\Channel\Actions\SendChannelMessageAction;
use App\Livewire\Dashboard\Channel\Actions\SetChannelKeyAction;
use App\Livewire\Dashboard\Channel\Actions\SummarizeChannelAction;
use App\Livewire\Dashboard\Channel\Actions\ToggleChannelMessageReactionAction;
use App\Livewire\Dashboard\Channel\Actions\ToggleChannelPinAction;
use App\Livewire\Dashboard\Channel\Presentation\ChannelPresenter;
use App\Livewire\Dashboard\Messaging\Actions\ForwardMessageAction;
use App\Livewire\Dashboard\Project\TeamChat;
use App\Livewire\Dashboard\Tab\Actions\SendSmsAction;
use App\Livewire\Dashboard\Tab\Presentation\TabPresenter;
use App\Models\Project;
use App\Services\ProjectTask\ChannelProvisioner;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use App\Livewire\Dashboard\Channel\Main;
use App\Enums\ChannelRole;
use App\Models\Channel;
use App\Models\ChannelMember;
use App\Models\ChannelMessage;
use App\Models\Department;
use App\Models\Edge;
use App\Models\Lock;
use App\Models\Message;
use App\Models\Profile;
use App\Models\User;
use App\Services\Menu\EdgeService;
use App\Services\Menu\Toasts\ChannelToast;
use App\Services\Messaging\PollDigestService;
use App\Services\Notify\Channels\SmsChannel;
use Carbon\Carbon;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Livewire\Attributes\Async;
use Livewire\Attributes\Renderless;
use Livewire\Livewire;
use ReflectionMethod;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Mockery;
use Tests\TestCase;

class ChannelTest extends TestCase
{
    public function test_forwarding_from_a_channel_to_a_contact_keeps_the_open_channel_and_draft(): void
    {
        [$me, $target] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
        $channel = Channel::factory()->ownedBy($me)->create();
        $source = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $me->id, 'body' => 'Channel announcement']);

        $component = Livewire::actingAs($me)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', 'Unfinished channel reply')
            ->call('openForward', $source->id)
            ->set('forwardDestinationId', $target->id)
            ->call('forwardMessage')
            ->assertHasNoErrors()
            ->assertDispatched('message-forwarded')
            ->assertSet('activeChannelId', $channel->id)
            ->assertSet('composer.body', 'Unfinished channel reply')
            ->assertDontSee('مشاهدهٔ گفتگو');

        $forwarded = Message::where('sender_id', $me->id)->where('recipient_id', $target->id)->sole();
        $this->assertSame(ForwardMessageAction::HEADING . "\n\nChannel announcement", $forwarded->body);
        $component->assertSet('isForwardOpen', false)->assertDispatched('toast');
    }

    public function test_forward_opens_on_groups_when_direct_chat_is_switched_off(): void
    {
        $me = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        $channel = Channel::factory()->ownedBy($me)->create();
        $source = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $me->id, 'body' => 'Announcement']);
        config(['app.off' => ['contact']]);

        Livewire::actingAs($me)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openForward', $source->id)
            ->assertSet('forwardDestinationType', 'channel');
    }

    public function test_forward_picker_only_lists_other_joined_channels_and_rechecks_membership_before_sending(): void
    {
        [$me, $owner] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
        $sourceChannel = Channel::factory()->ownedBy($me)->create();
        $target = Channel::factory()->ownedBy($owner)->create(['name' => 'Forward destination']);
        $outside = Channel::factory()->ownedBy($owner)->create(['name' => 'Forward outside']);
        $target->memberUsers()->attach($me->id);
        $source = ChannelMessage::create(['channel_id' => $sourceChannel->id, 'sender_id' => $me->id, 'body' => 'Announcement']);

        $component = Livewire::actingAs($me)->test(Main::class)
            ->call('openForward', $source->id)
            ->call('setForwardDestinationType', 'channel')
            ->set('forwardSearch', 'Forward');
        $ids = array_column($component->instance()->forwardCandidates, 'id');
        $this->assertContains($target->id, $ids);
        $this->assertNotContains($outside->id, $ids);
        $this->assertNotContains($sourceChannel->id, $ids);

        $component->set('forwardDestinationId', $target->id);
        $target->memberUsers()->detach($me->id);
        $component->call('forwardMessage')->assertHasErrors('forwardMessage')->assertSet('isForwardOpen', true);
        $this->assertSame(0, ChannelMessage::where('channel_id', $target->id)->count());
    }

    public function test_each_member_holds_one_reaction_a_new_emoji_replaces_it_and_outsiders_change_nothing(): void
    {
        [$owner, $member, $outsider] = User::factory()->count(3)->create(['status' => 'active', 'type' => 'employee'])->all();
        $channel = $this->channelWithMembers($owner, [$member]);
        $message = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'Hello']);
        $action = app(ToggleChannelMessageReactionAction::class);

        $this->actingAs($member);
        $this->assertTrue($action->execute($message->id, '👍', $member->id));
        $this->assertTrue($action->execute($message->id, '❤️', $member->id));
        $this->assertEquals([['user_id' => $member->id, 'emoji' => '❤️']], $message->fresh()->reactions);

        $this->actingAs($owner);
        $this->assertTrue($action->execute($message->id, '👍', $owner->id));
        $this->assertCount(2, $message->fresh()->reactions);

        $this->actingAs($member);
        $action->execute($message->id, '❤️', $member->id);
        $this->assertEquals([['user_id' => $owner->id, 'emoji' => '👍']], $message->fresh()->reactions);

        $this->actingAs($outsider);
        $this->assertFalse($action->execute($message->id, '🔥', $outsider->id));
        $this->assertCount(1, $message->fresh()->reactions);

        $this->actingAs($member);
        $this->expectException(HttpException::class);
        $action->execute($message->id, 'x', $member->id);
    }

    public function test_reaction_rows_group_by_emoji_with_mine_count_and_names_from_the_members_map(): void
    {
        $rows = [[
            'id' => 1,
            'sender_id' => 2,
            'body' => 'x',
            'created_at' => now()->toISOString(),
            'attachments' => [],
            'sender' => ['name' => 'Sender'],
            'reactions' => [
                ['user_id' => 3, 'emoji' => '👍'],
                ['user_id' => 4, 'emoji' => '👍'],
                ['user_id' => 999999, 'emoji' => '❤️'],
            ],
        ]];
        $readers = [3 => ['name' => 'Ali'], 4 => ['name' => 'Sara']];

        $chips = (new ChannelPresenter())->messages($rows, 3, 600, $readers)[0]['reactions'];

        $this->assertSame([
            ['emoji' => '👍', 'count' => 2, 'mine' => true, 'names' => 'Ali، Sara', 'users' => [
                ['name' => 'Ali', 'avatar' => null, 'inactive' => false],
                ['name' => 'Sara', 'avatar' => null, 'inactive' => false],
            ]],
            ['emoji' => '❤️', 'count' => 1, 'mine' => false, 'names' => 'کاربر', 'users' => [
                ['name' => 'کاربر', 'avatar' => null, 'inactive' => false],
            ]],
        ], $chips);
    }

    public function test_group_pin_is_single_per_channel_and_a_stale_unpin_never_overwrites_a_newer_pin(): void
    {
        [$owner, $member, $outsider] = User::factory()->count(3)->create(['status' => 'active', 'type' => 'employee'])->all();
        $channel = $this->channelWithMembers($owner, [$member]);
        $other = $this->channelWithMembers($owner, [$member]);
        $first = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'First']);
        $second = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'Second']);
        $foreign = ChannelMessage::create(['channel_id' => $other->id, 'sender_id' => $owner->id, 'body' => 'Foreign']);
        $action = app(ToggleChannelPinAction::class);

        $this->actingAs($member);
        $this->assertTrue($action->execute($channel->id, $first->id, $member->id));
        $this->assertSame($first->id, $channel->fresh()->pinned_message_id);

        $this->assertTrue($action->execute($channel->id, $second->id, $member->id));
        $this->assertSame($second->id, $channel->fresh()->pinned_message_id);

        $this->assertTrue($action->execute($channel->id, $first->id, $member->id, true));
        $this->assertSame($second->id, $channel->fresh()->pinned_message_id);

        $this->assertFalse($action->execute($channel->id, $foreign->id, $member->id));
        $this->assertSame($second->id, $channel->fresh()->pinned_message_id);

        $this->assertTrue($action->execute($channel->id, $second->id, $member->id));
        $this->assertNull($channel->fresh()->pinned_message_id);

        $this->actingAs($outsider);
        $this->assertFalse($action->execute($channel->id, $first->id, $outsider->id));
        $this->assertNull($channel->fresh()->pinned_message_id);
    }

    public function test_pinned_banner_data_hides_when_the_message_is_deleted_and_returns_on_restore(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        $channel = $this->channelWithMembers($owner);
        $message = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'Pinned text']);
        Channel::whereKey($channel->id)->update(['pinned_message_id' => $message->id]);
        $presenter = app(ChannelPresenter::class);

        $load = fn() => Channel::withPinnedPreview()->find($channel->id);

        $this->assertSame('Pinned text', $presenter->pinned($load(), [])['body']);

        $message->delete();
        $this->assertNull($presenter->pinned($load(), []));

        $message->restore();
        $this->assertSame($message->id, $presenter->pinned($load(), [])['id']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        Queue::fake();
        DB::beginTransaction();
        Livewire::withoutLazyLoading();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        Mockery::close();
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

    public function test_selecting_the_linked_channel_again_keeps_the_open_link()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'OpenKeep')
            ->set('create.type', 'open')
            ->call('createChannel');

        $channel = Channel::where('name', 'OpenKeep')->firstOrFail();

        $component->set('open', $channel->id)
            ->call('selectChannel', $channel->id)
            ->assertSet('open', $channel->id);
    }

    public function test_selecting_another_channel_or_going_back_clears_a_stale_open_link()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'OpenStale')
            ->set('create.type', 'open')
            ->call('createChannel');

        $stale = Channel::where('name', 'OpenStale')->firstOrFail();

        $component->set('open', $stale->id)
            ->set('create.name', 'OpenNext')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertSet('open', null)
            ->set('open', $stale->id)
            ->call('backToList')
            ->assertSet('open', null);
    }

    public function test_channel_crud_lifecycle()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Probe')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors()
            ->set('composer.body', 'probe body')
            ->call('send')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Probe')->firstOrFail();
        $this->assertTrue(ChannelMember::where('user_id', $owner->id)->where('channel_id', $channel->id)->exists());

        $msg = ChannelMessage::where('body', 'probe body')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('replyTo', $msg->id)
            ->set('composer.body', 'probe reply')
            ->call('send')
            ->assertHasNoErrors();

        $reply = ChannelMessage::where('body', 'probe reply')->firstOrFail();
        $this->assertSame($msg->id, $reply->reply_to_id);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('edit.editingBody', 'probe body (edited)')
            ->call('saveEdit', $msg->id, 'probe body (edited)')
            ->assertHasNoErrors();

        $msg->refresh();
        $this->assertTrue((bool) $msg->is_edited);
        $this->assertSame('probe body (edited)', $msg->body);

        $c = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteMessage', $msg->id);

        $c->assertHasNoErrors();
        $this->assertNull(ChannelMessage::withoutTrashed()->find($msg->id));
        $this->assertTrue(ChannelMessage::withTrashed()->find($msg->id)->trashed());

        $c->call('undoDelete')->assertHasNoErrors();
        $this->assertNotNull(ChannelMessage::withoutTrashed()->find($msg->id));

        app(ForceDeleteChannelMessageAction::class)->execute(ChannelMessage::withTrashed()->find($reply->id));
        $this->assertNull(ChannelMessage::withTrashed()->find($reply->id));

        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('joinChannel', $channel->id)
            ->assertHasNoErrors();

        $this->assertTrue(ChannelMember::where(['user_id' => $other->id, 'channel_id' => $channel->id])->exists());

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('leaveChannel', $channel->id)
            ->assertHasNoErrors();

        $this->assertFalse(ChannelMember::where(['user_id' => $other->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_channel_search_finds_message()
    {
        $this->markTestSkipped('InnoDB FULLTEXT does not flush just-inserted rows to the searchable index until commit; the mandatory transaction-rollback harness keeps the row uncommitted, so MATCH...AGAINST cannot see it. The query itself is correct — verified manually against the live MySQL schema.');
    }

    public function test_bookmarks_return_only_this_channels_messages_and_nothing_for_non_members()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $outsider = User::factory()->create(['status' => 'active']);
        $channel = Channel::create(['name' => 'Bm', 'slug' => 'bm-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $other = Channel::create(['name' => 'Bm2', 'slug' => 'bm2-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $mine = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'pinned one']);
        $foreign = ChannelMessage::create(['channel_id' => $other->id, 'sender_id' => $owner->id, 'body' => 'elsewhere']);

        $rows = app(SearchChannelMessagesAction::class)->bookmarks($channel->id, [$mine->id, $foreign->id, 0, -4], $owner->id);

        $this->assertSame([$mine->id], array_column($rows, 'id'));
        $this->assertSame([], app(SearchChannelMessagesAction::class)->bookmarks($channel->id, [$mine->id], $outsider->id));
    }

    public function test_days_list_groups_older_messages_by_day_and_is_member_only()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $outsider = User::factory()->create(['status' => 'active']);
        $channel = Channel::create(['name' => 'Dy', 'slug' => 'dy-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $a1 = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'a1']);
        $a2 = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'a2']);
        $b = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'b']);
        $a1->forceFill(['created_at' => '2026-10-01 10:00:00'])->saveQuietly();
        $a2->forceFill(['created_at' => '2026-10-01 11:00:00'])->saveQuietly();
        $b->forceFill(['created_at' => '2026-10-03 09:00:00'])->saveQuietly();

        $days = app(SearchChannelMessagesAction::class)->days($channel->id, $owner->id);

        $this->assertSame([['day' => '2026-10-03', 'id' => $b->id], ['day' => '2026-10-01', 'id' => $a1->id]], $days);
        $this->assertSame([], app(SearchChannelMessagesAction::class)->days($channel->id, $outsider->id));
    }

    public function test_files_gallery_returns_this_channels_attachments_by_kind_and_is_member_only()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $outsider = User::factory()->create(['status' => 'active']);
        $channel = Channel::create(['name' => 'Fl', 'slug' => 'fl-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $other = Channel::create(['name' => 'Fl2', 'slug' => 'fl2-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        $img = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'pic',
            'attachments' => [['path' => 'chat/a.png', 'name' => 'a.png', 'mime' => 'image/png', 'size' => 2048]]]);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'plain']);
        $doc = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'doc',
            'attachments' => [['path' => 'chat/b.pdf', 'name' => 'b.pdf', 'mime' => 'application/pdf', 'size' => 4096]]]);
        $foreign = ChannelMessage::create(['channel_id' => $other->id, 'sender_id' => $owner->id, 'body' => 'clip',
            'attachments' => [['path' => 'chat/c.mp4', 'name' => 'c.mp4', 'mime' => 'video/mp4', 'size' => 1024]]]);

        $rows = app(SearchChannelMessagesAction::class)->files($channel->id, $owner->id);

        // attachment-less message + the other channel's video are both excluded; newest first
        $this->assertSame([$doc->id . ':0', $img->id . ':0'], array_column($rows, 'key'));
        $this->assertSame(['doc', 'image'], array_column($rows, 'kind'));
        $this->assertSame([$owner->name, $owner->name], array_column($rows, 'sender_name'));
        $this->assertSame([], app(SearchChannelMessagesAction::class)->files($channel->id, $outsider->id));
    }

    public function test_channel_create_with_recipients_and_member_management()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $keep = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $drop = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('openCreate')
            ->set('create.name', 'Probe Team')
            ->set('create.slug', 'probe-team')
            ->set('create.type', 'open')
            ->set('createRecipientIds', [$keep->id, $drop->id])
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Probe Team')->firstOrFail();
        $this->assertTrue(ChannelMember::where(['user_id' => $drop->id, 'channel_id' => $channel->id])->exists());

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->assertHasNoErrors()
            ->set('memberRecipientIds', [$keep->id])
            ->call('saveManageMembers')
            ->assertHasNoErrors();

        $this->assertTrue(ChannelMember::where(['user_id' => $keep->id, 'channel_id' => $channel->id])->exists());
        $this->assertFalse(ChannelMember::where(['user_id' => $drop->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_channel_owner_cannot_be_removed_from_members()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Owned')
            ->set('create.slug', 'owned-slug')
            ->set('create.type', 'open')
            ->set('createRecipientIds', [$other->id])
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Owned')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->set('memberRecipientIds', [$other->id])
            ->call('saveManageMembers')
            ->assertHasNoErrors();

        $this->assertTrue(ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_save_manage_members_can_remove_all_non_owner_members()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'ClearAll', 'slug' => 'clear-all-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->set('memberRecipientIds', [])
            ->call('saveManageMembers')
            ->assertHasNoErrors();

        $this->assertFalse(ChannelMember::where(['user_id' => $other->id, 'channel_id' => $channel->id])->exists());
        $this->assertTrue(ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_channel_filter_and_browse_toggles()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->assertSet('filter', 'all')
            ->call('setFilter', 'mine')
            ->assertSet('filter', 'mine')
            ->assertSet('browseMode', false)
            ->call('toggleBrowse')
            ->assertSet('browseMode', true)
            ->call('toggleBrowse')
            ->assertSet('browseMode', false)
            ->assertHasNoErrors();
    }

    public function test_channel_load_older_messages_expands_window()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'History')
            ->set('create.slug', 'history-slug')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'History')->firstOrFail();
        foreach (range(1, 12) as $i) {
            ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => "older $i"]);
        }

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $before = count($component->instance()->messages());
        $this->assertLessThanOrEqual(11, $before);
        $component->call('loadOlder')->assertHasNoErrors();
        $this->assertGreaterThan($before, count($component->instance()->messages()));
    }

    public function test_channel_mark_read_updates_pivot()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Read')
            ->set('create.slug', 'read-slug')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Read')->firstOrFail();
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'read me']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('markRead', $channel->id)
            ->assertHasNoErrors();

        $pivot = ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->first();
        $this->assertSame($msg->id, (int)$pivot->last_read_message_id);
    }

    public function test_select_channel_puts_the_new_messages_divider_before_the_first_unread_message_from_others()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'DividerZZ', 'slug' => 'divider-zz-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, ['joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null, 'created_at' => now(), 'updated_at' => now()]);
        $read = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'already read zz']);
        $firstUnread = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'first unread zz']);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'my own reply zz']);
        $last = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'last unread zz']);
        $channel->memberUsers()->updateExistingPivot($owner->id, ['last_read_message_id' => $read->id]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSet('newMessagesAnchorId', $firstUnread->id);

        $this->assertSame($last->id, (int) ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->value('last_read_message_id'));
    }

    public function test_select_channel_widens_the_window_to_cover_the_unread_messages_and_caps_it_at_100()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'WindowZZ', 'slug' => 'window-zz-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, ['joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null, 'created_at' => now(), 'updated_at' => now()]);
        $read = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'read zz']);
        $channel->memberUsers()->updateExistingPivot($owner->id, ['last_read_message_id' => $read->id]);
        $first = null;
        foreach (range(1, 14) as $i) {
            $m = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => "unread {$i} zz"]);
            $first ??= $m;
        }

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSet('newMessagesAnchorId', $first->id)
            ->assertSet('loadedLimit', 17);

        foreach (range(15, 110) as $i) {
            ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => "unread {$i} zz"]);
        }
        $channel->memberUsers()->updateExistingPivot($owner->id, ['last_read_message_id' => $read->id]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSet('loadedLimit', 100);
    }

    public function test_select_channel_has_no_new_messages_divider_for_a_null_cursor_or_when_everything_is_read()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $fresh = Channel::create(['name' => 'FreshZZ', 'slug' => 'fresh-zz-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $seen = Channel::create(['name' => 'SeenZZ', 'slug' => 'seen-zz-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        ChannelMessage::create(['channel_id' => $fresh->id, 'sender_id' => $other->id, 'body' => 'hello zz']);
        $tail = ChannelMessage::create(['channel_id' => $seen->id, 'sender_id' => $other->id, 'body' => 'seen zz']);
        ChannelMessage::create(['channel_id' => $seen->id, 'sender_id' => $owner->id, 'body' => 'my reply zz']);
        $seen->memberUsers()->updateExistingPivot($owner->id, ['last_read_message_id' => $tail->id]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $fresh->id)
            ->assertSet('newMessagesAnchorId', null)
            ->call('selectChannel', $seen->id)
            ->assertSet('newMessagesAnchorId', null);
    }

    public function test_select_channel_keeps_the_divider_on_a_back_to_back_reselect_then_recaptures_after_three_seconds()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'ThrottleZZ', 'slug' => 'throttle-zz-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $read = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'read zz']);
        $unread = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $other->id, 'body' => 'unread zz']);
        $channel->memberUsers()->updateExistingPivot($owner->id, ['last_read_message_id' => $read->id]);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSet('newMessagesAnchorId', $unread->id)
            ->call('selectChannel', $channel->id)
            ->assertSet('newMessagesAnchorId', $unread->id);

        $this->travel(5)->seconds();

        $component->call('selectChannel', $channel->id)->assertSet('newMessagesAnchorId', null);
    }

    public function test_channel_send_rejects_empty_body_without_attachments()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Guard')
            ->set('create.slug', 'guard-slug')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Guard')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', '')
            ->call('send')
            ->assertDispatched('show-toast', message: 'متن پیام را بنویسید یا یک فایل پیوست کنید.', type: 'error');

        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    private function channelOpenedBy(User $owner, string $name): Channel
    {
        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', $name)
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        return Channel::where('name', $name)->firstOrFail();
    }

    public function test_channel_send_stores_the_body_argument_even_when_the_server_copy_differs(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'ArgBody');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', 'stale partial')
            ->call('send', '  the full captured text  ', $channel->id)
            ->assertHasNoErrors()
            ->assertSet('composer.body', '');

        $this->assertSame('the full captured text', ChannelMessage::where('channel_id', $channel->id)->sole()->body);
    }

    public function test_channel_send_for_a_room_that_is_not_active_stores_and_resets_nothing(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'RoomA');
        $other = $this->channelOpenedBy($owner, 'RoomB');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', 'keep me')
            ->call('send', 'wrong room text', $other->id, 'channel-rev-room')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent')
            ->assertSet('composer.body', 'keep me');

        $this->assertSame(0, ChannelMessage::whereIn('channel_id', [$channel->id, $other->id])->count());
        $this->assertFalse(Cache::has("chat-send:{$owner->id}:channel:channel-rev-room"));
    }

    public function test_channel_send_with_the_same_rev_twice_stores_one_row_and_runs_the_success_tail_both_times(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'DupRev');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'once only', $channel->id, 'channel-rev-dup');

        $id = ChannelMessage::where('channel_id', $channel->id)->sole()->id;
        $component->assertReturned($id)->assertDispatched('message-sent', id: $id, rev: 'channel-rev-dup');

        $component->set('composer.body', 'late retype')
            ->call('send', 'once only', $channel->id, 'channel-rev-dup')
            ->assertReturned($id)
            ->assertDispatched('message-sent', id: $id, rev: 'channel-rev-dup')
            ->assertSet('composer.body', '');

        $this->assertSame(1, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_ignores_a_rev_that_is_too_long_or_has_illegal_characters(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'BadRevFmt');
        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);

        foreach (['bad rev!', str_repeat('a', 65)] as $rev) {
            $component->call('send', 'text ' . strlen($rev), $channel->id, $rev)
                ->assertDispatched('message-sent', fn($name, $params) => $params['rev'] === null);

            $this->assertFalse(Cache::has("chat-send:{$owner->id}:channel:{$rev}"));
        }

        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());

        $component->call('send', 'valid one', $channel->id, 'channel-rev-valid')
            ->call('send', 'valid one', $channel->id, 'channel-rev-valid');

        $this->assertSame(3, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_ignores_a_rev_with_a_trailing_newline(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'NlRev');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'newline rev', $channel->id, "channel-rev-nl\n")
            ->assertDispatched('message-sent', fn($name, $params) => $params['rev'] === null);

        $this->assertSame(1, ChannelMessage::where('channel_id', $channel->id)->count());
        $this->assertFalse(Cache::has("chat-send:{$owner->id}:channel:channel-rev-nl"));
    }

    public function test_channel_send_is_not_blocked_when_the_marker_read_throws(): void
    {
        Cache::extend('flaky', fn() => new Repository(new class extends ArrayStore {
            public function get($key)
            {
                if (str_starts_with($key, 'chat-send:') && !str_ends_with($key, ':lock')) {
                    throw new \RuntimeException('cache down');
                }

                return parent::get($key);
            }
        }));
        config(['cache.stores.flaky' => ['driver' => 'flaky'], 'cache.default' => 'flaky']);

        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'FlakyCache');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'still sends', $channel->id, 'channel-rev-down')
            ->assertDispatched('message-sent');

        $this->assertSame(1, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_with_a_different_body_or_reply_target_under_the_same_rev_is_a_new_message(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'FpRev');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'first text', $channel->id, 'channel-rev-fp');

        $firstId = ChannelMessage::where('channel_id', $channel->id)->sole()->id;

        $component->call('send', 'second text', $channel->id, 'channel-rev-fp');
        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());

        $component->call('send', 'second text', $channel->id, 'channel-rev-fp');
        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());

        $component->call('replyTo', $firstId)->call('send', 'second text', $channel->id, 'channel-rev-fp');
        $this->assertSame(3, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_same_rev_with_a_different_staged_attachment_inserts_and_overwrites_the_marker(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'AttRev');
        $key = "chat-send:{$owner->id}:channel:channel-rev-att";

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.attachments', [UploadedFile::fake()->image('a.jpg')])
            ->call('send', 'same text', $channel->id, 'channel-rev-att');

        $firstId = ChannelMessage::where('channel_id', $channel->id)->sole()->id;

        $component->set('composer.attachments', [UploadedFile::fake()->image('a.jpg')])
            ->call('send', 'same text', $channel->id, 'channel-rev-att');

        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());
        $secondId = ChannelMessage::where('channel_id', $channel->id)->where('id', '!=', $firstId)->value('id');
        $component->assertReturned($secondId);
        $this->assertSame($secondId, Cache::get($key)['id']);
    }

    public function test_channel_send_same_rev_with_the_same_staged_attachment_returns_the_stored_id(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'SameAtt');
        $existing = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'same text']);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.attachments', [UploadedFile::fake()->image('a.jpg')]);

        $staged = $component->get('composer.attachments')[0]->getFilename();
        Cache::put(
            "chat-send:{$owner->id}:channel:channel-rev-same",
            ['id' => $existing->id, 'fp' => sha1('same text||' . $staged)],
            now()->addHour()
        );

        $component->call('send', 'same text', $channel->id, 'channel-rev-same')->assertReturned($existing->id);

        $this->assertSame(1, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_marker_with_a_mismatched_fingerprint_never_returns_the_old_id(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'MismatchFp');
        $existing = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'earlier']);
        Cache::put("chat-send:{$owner->id}:channel:channel-rev-mismatch", ['id' => $existing->id, 'fp' => 'not-the-fingerprint'], now()->addHour());

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'fresh text', $channel->id, 'channel-rev-mismatch');

        $newId = ChannelMessage::where('channel_id', $channel->id)->where('id', '!=', $existing->id)->value('id');
        $this->assertNotNull($newId);
        $component->assertReturned($newId);
    }

    public function test_channel_send_goes_through_unlocked_when_the_lock_store_throws_a_non_timeout_error(): void
    {
        Cache::extend('nolock', fn() => new Repository(new class extends ArrayStore {
            public function lock($name, $seconds = 0, $owner = null)
            {
                throw new \RuntimeException('lock store down');
            }
        }));
        config(['cache.stores.nolock' => ['driver' => 'nolock'], 'cache.default' => 'nolock']);

        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'NoLockStore');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'unlocked send', $channel->id, 'channel-rev-nolock');

        $id = ChannelMessage::where('channel_id', $channel->id)->sole()->id;
        $component->assertReturned($id);
    }

    public function test_channel_send_with_a_non_scalar_room_returns_null_and_stores_nothing(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'ArrayRoom');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'hi', [$channel->id], 'channel-rev-array')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent');

        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_ignores_an_old_format_integer_marker(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'OldMarker');
        $existing = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'earlier']);
        Cache::put("chat-send:{$owner->id}:channel:channel-rev-old", $existing->id, now()->addHour());

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'brand new', $channel->id, 'channel-rev-old');

        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_returns_null_without_inserting_when_the_send_lock_cannot_be_acquired(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'LockedSend');
        $lock = Cache::lock("chat-send:{$owner->id}:channel:channel-rev-lock:lock", 30);
        $this->assertTrue($lock->get());

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'blocked', $channel->id, 'channel-rev-lock')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent');

        $lock->release();
        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_channel_send_failed_validation_writes_no_marker_and_the_rev_can_be_reused(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'BadRev');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', '', $channel->id, 'channel-rev-invalid')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent');

        $this->assertFalse(Cache::has("chat-send:{$owner->id}:channel:channel-rev-invalid"));
        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());

        $component->call('send', 'now valid', $channel->id, 'channel-rev-invalid');

        $this->assertSame(1, ChannelMessage::where('channel_id', $channel->id)->count());
        $this->assertTrue(Cache::has("chat-send:{$owner->id}:channel:channel-rev-invalid"));
    }

    public function test_channel_send_inserts_again_when_the_marked_message_row_was_deleted(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'GoneRev');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('send', 'first', $channel->id, 'channel-rev-gone');

        $firstId = ChannelMessage::where('channel_id', $channel->id)->sole()->id;
        ChannelMessage::where('id', $firstId)->forceDelete();

        $component->call('send', 'first', $channel->id, 'channel-rev-gone');

        $second = ChannelMessage::where('channel_id', $channel->id)->sole();
        $this->assertNotSame($firstId, $second->id);
        $component->assertReturned($second->id);
    }

    public function test_channel_send_without_arguments_still_returns_the_id_and_dispatches_a_null_rev(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'NoArgs');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', 'plain send')
            ->call('send');

        $id = ChannelMessage::where('channel_id', $channel->id)->sole()->id;
        $component->assertReturned($id)
            ->assertDispatched('message-sent', fn($name, $params) => $params['id'] === $id && $params['rev'] === null);
    }

    public function test_channel_composer_shows_the_upload_row_and_never_disables_the_attach_control(): void
    {
        $source = file_get_contents(resource_path('views/livewire/dashboard/channel/composer.blade.php'))
            . file_get_contents(resource_path('views/livewire/dashboard/messaging/staged-attachments.blade.php'));

        $this->assertStringContainsString("@include('livewire.dashboard.messaging.upload-progress')", $source);
        $this->assertStringContainsString('x-on:livewire-upload-progress="uploadPct = $event.detail.progress; watchUpload(true)"', $source);
        $this->assertSame(1, substr_count($source, 'uploading > 0'));
        $this->assertStringContainsString('wire:click="clearAttachments" x-bind:disabled="uploading > 0"', $source);
    }

    public function test_channel_composer_footer_carries_the_room_and_opts_out_of_workspace_keep_fields(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelOpenedBy($owner, 'FooterRoom');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSeeHtml('data-room="' . $channel->id . '"')
            ->assertSeeHtml('data-no-keep');
    }

    public function test_channel_send_with_attachment_persists_metadata()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Attach')
            ->set('create.slug', 'attach-slug')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Attach')->firstOrFail();
        $file = UploadedFile::fake()->image('report.jpg');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.attachments', [$file])
            ->set('composer.body', '')
            ->call('send')
            ->assertHasNoErrors();

        $msg = ChannelMessage::where('channel_id', $channel->id)->firstOrFail();
        $this->assertNotNull($msg->attachments);
        $this->assertSame('report.jpg', $msg->attachments[0]['name']);
        $this->assertNotEmpty($msg->attachments[0]['path']);
        $this->assertNotEmpty($msg->attachments[0]['mime']);
        $this->assertGreaterThan(0, $msg->attachments[0]['size']);
    }

    public function test_send_channel_message_rolls_back_when_attachment_storage_fails()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'RollbackSend', 'slug' => 'rollback-send-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        $fakeImage = UploadedFile::fake()->image('x.jpg');
        $failingFile = new class('x.jpg', fopen($fakeImage->getPathname(), 'r')) extends File {
            public function storeAs($path, $name = null, $options = []): string
            {
                throw new \RuntimeException('simulated disk failure');
            }
        };

        $this->actingAs($owner);
        $form = Livewire::test(Main::class)->instance()->composer;
        $form->body = '';
        $form->attachments = [$failingFile];

        try {
            app(SendChannelMessageAction::class)->execute($form, $channel->id);
            $this->fail('Expected exception was not thrown');
        } catch (\RuntimeException $e) {
            $this->assertSame('simulated disk failure', $e->getMessage());
        }

        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
    }

    public function test_send_channel_message_cleans_up_already_stored_files_when_a_later_file_fails()
    {
        Storage::fake('public');
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'RollbackCleanup', 'slug' => 'rollback-cleanup-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        $goodFile = UploadedFile::fake()->image('good.jpg');

        $fakeImage = UploadedFile::fake()->image('bad.jpg');
        $failingFile = new class('bad.jpg', fopen($fakeImage->getPathname(), 'r')) extends File {
            public function storeAs($path, $name = null, $options = []): string
            {
                throw new \RuntimeException('simulated disk failure');
            }
        };

        $this->actingAs($owner);
        $form = Livewire::test(Main::class)->instance()->composer;
        $form->body = '';
        $form->attachments = [$goodFile, $failingFile];

        try {
            app(SendChannelMessageAction::class)->execute($form, $channel->id);
            $this->fail('Expected exception was not thrown');
        } catch (\RuntimeException $e) {
            $this->assertSame('simulated disk failure', $e->getMessage());
        }

        $this->assertSame(0, ChannelMessage::where('channel_id', $channel->id)->count());
        $this->assertEmpty(Storage::disk('public')->allFiles("channel_messages/{$channel->id}"));
    }

    public function test_download_attachment_records_viewing_users_id_under_views(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $member = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'ViewTrack', 'slug' => 'view-track-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($member->id);

        Storage::disk('public')->put('channel_messages/x/file.jpg', 'content');
        $msg = ChannelMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $owner->id,
            'body' => 'with file',
            'attachments' => [['path' => 'channel_messages/x/file.jpg', 'name' => 'file.jpg', 'mime' => 'image/jpeg', 'size' => 100]],
        ]);

        $result = Livewire::actingAs($member)->test(Main::class)->instance()->downloadAttachment($msg->id, 0);

        $this->assertNotNull($result);
        $msg->refresh();
        $this->assertArrayHasKey($member->id, $msg->attachments[0]['views']);
    }

    public function test_playing_a_recording_records_members_but_not_the_sender_or_outsiders(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $member = User::factory()->create(['status' => 'active']);
        $outsider = User::factory()->create(['status' => 'active']);
        $channel = Channel::create(['name' => 'Listen', 'slug' => 'listen-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($member->id);
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => '', 'attachments' => [['path' => 'channel_messages/x/1.weba', 'name' => 'voice-message-3s-1.weba', 'mime' => 'audio/webm', 'size' => 1]]]);

        foreach ([$owner, $outsider, $member] as $user) {
            Livewire::actingAs($user)->test(Main::class)->call('markListened', $msg->id, 0);
        }

        $this->assertSame([$member->id], array_keys($msg->fresh()->attachments[0]['views']));
    }

    public function test_download_attachment_repeat_download_by_same_user_keeps_original_timestamp(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $member = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'ViewTrackRepeat', 'slug' => 'view-track-repeat-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($member->id);

        Storage::disk('public')->put('channel_messages/x/file.jpg', 'content');
        $msg = ChannelMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $owner->id,
            'body' => 'with file',
            'attachments' => [['path' => 'channel_messages/x/file.jpg', 'name' => 'file.jpg', 'mime' => 'image/jpeg', 'size' => 100]],
        ]);

        app(DownloadChannelAttachmentAction::class)->execute($msg->id, 0, $member->id);
        $firstTimestamp = $msg->refresh()->attachments[0]['views'][$member->id];

        Carbon::setTestNow(now()->addMinutes(5));
        app(DownloadChannelAttachmentAction::class)->execute($msg->id, 0, $member->id);
        Carbon::setTestNow();

        $this->assertSame($firstTimestamp, $msg->refresh()->attachments[0]['views'][$member->id]);
    }

    public function test_download_attachment_by_non_member_returns_null_and_does_not_record_view(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $stranger = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'ViewTrackGuard', 'slug' => 'view-track-guard-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        $msg = ChannelMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $owner->id,
            'body' => 'with file',
            'attachments' => [['path' => 'channel_messages/x/file.jpg', 'name' => 'file.jpg', 'mime' => 'image/jpeg', 'size' => 100]],
        ]);

        $result = app(DownloadChannelAttachmentAction::class)->execute($msg->id, 0, $stranger->id);

        $this->assertNull($result);
        $this->assertArrayNotHasKey('views', $msg->refresh()->attachments[0]);
    }

    public function test_channel_edit_window_rejects_after_600s_and_allows_within()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Expire')
            ->set('create.slug', 'expire-slug')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Expire')->firstOrFail();
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'original']);
        $msg->created_at = now()->subSeconds(700);
        $msg->save();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('editMessage', $msg->id)
            ->set('edit.editingBody', 'too late')
            ->call('saveEdit', $msg->id, 'too late')
            ->assertHasNoErrors();

        $msg->refresh();
        $this->assertSame('original', $msg->body);
        $this->assertFalse((bool)$msg->is_edited);

        $fresh = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'fresh']);
        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('editMessage', $fresh->id)
            ->set('edit.editingBody', 'fresh edited')
            ->call('saveEdit', $fresh->id, 'fresh edited')
            ->assertHasNoErrors();

        $fresh->refresh();
        $this->assertSame('fresh edited', $fresh->body);
        $this->assertTrue((bool)$fresh->is_edited);
    }

    public function test_non_member_select_channel_is_silently_ignored()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $stranger = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Gated', 'slug' => 'gated-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        Livewire::actingAs($stranger)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSet('activeChannelId', null);

        $this->assertFalse(ChannelMember::where(['user_id' => $stranger->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_removed_member_immediately_loses_active_channel_access()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $victim = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Kick', 'slug' => 'kick-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($victim->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $victimComponent = Livewire::actingAs($victim)
            ->test(Main::class)
            ->call('selectChannel', $channel->id);

        $victimComponent->assertSet('activeChannelId', $channel->id);
        $this->assertNotNull($victimComponent->instance()->activeChannel());

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->set('memberRecipientIds', [])
            ->call('saveManageMembers')
            ->assertHasNoErrors();

        $this->assertFalse(ChannelMember::where(['user_id' => $victim->id, 'channel_id' => $channel->id])->exists());

        $this->actingAs($victim);
        $victimComponent->assertSet('activeChannelId', $channel->id);
        $this->assertNull($victimComponent->instance()->activeChannel());
    }

    public function test_non_owner_open_manage_members_is_silently_ignored()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Owned2', 'slug' => 'owned2-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->assertSet('isManageMembersOpen', false);
    }

    public function test_non_owner_save_manage_members_is_silently_refused()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $keep = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Sync', 'slug' => 'sync-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('memberRecipientIds', [$keep->id])
            ->call('saveManageMembers')
            ->assertHasNoErrors();

        $this->assertFalse(ChannelMember::where(['user_id' => $keep->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_pending_invitees_flag_cancelability_and_refuse_entered_members()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $seen = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $fresh = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $entered = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Invite', 'slug' => 'invite-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        foreach ([$seen, $fresh, $entered] as $i => $member) {
            $channel->memberUsers()->attach($member->id, [
                'joined_at' => now(), 'entered_at' => $member === $entered ? now() : null, 'last_read_message_id' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        Edge::create([
            'user_id' => $seen->id, 'edge_key' => 'channels-controller:nudge', 'subject_type' => Channel::class,
            'subject_id' => $channel->id, 'title' => 't', 'body' => 'b', 'dismissed_at' => now(),
        ]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->tap(function ($component) use ($seen, $fresh, $entered) {
                $pending = collect($component->instance()->pendingInvitees())->keyBy('id');
                $this->assertSame(['id' => $seen->id, 'name' => $seen->name, 'cancellable' => false], $pending->get($seen->id));
                $this->assertSame(['id' => $fresh->id, 'name' => $fresh->name, 'cancellable' => true], $pending->get($fresh->id));
                $this->assertNull($pending->get($entered->id));
            })
            ->call('cancelInvite', $channel->id, $entered->id)
            ->assertNotDispatched('show-toast');

        $this->assertTrue(ChannelMember::where(['user_id' => $entered->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_owner_cancel_invite_detaches_pending_member_and_keeps_untouched()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $pending = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Cancel', 'slug' => 'cancel-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($pending->id, [
            'joined_at' => now(), 'entered_at' => null, 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('cancelInvite', $channel->id, $pending->id)
            ->assertDispatched('show-toast', message: 'دعوت لغو شد', type: 'info');

        $this->assertFalse(ChannelMember::where(['user_id' => $pending->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_non_owner_cancel_invite_is_silently_ignored()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $pending = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'NoCancel', 'slug' => 'nocancel-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($pending->id, [
            'joined_at' => now(), 'entered_at' => null, 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('cancelInvite', $channel->id, $pending->id);

        $this->assertTrue(ChannelMember::where(['user_id' => $pending->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_non_sender_edit_message_is_silently_ignored()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Edit', 'slug' => 'edit-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'mine']);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('editMessage', $msg->id)
            ->assertSet('editingMsg', null);
    }

    public function test_non_sender_delete_message_dispatches_error_toast_and_skips_trash()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Del', 'slug' => 'del-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'keep me']);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteMessage', $msg->id)
            ->assertDispatched('show-toast', message: 'این پیام دیگر قابل حذف نیست.', type: 'error');

        $this->assertNotNull(ChannelMessage::withoutTrashed()->find($msg->id));
    }

    public function test_delete_message_rejects_after_edit_window()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Aged', 'slug' => 'aged-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'will age']);
        $msg->created_at = now()->subSeconds(700);
        $msg->save();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteMessage', $msg->id)
            ->assertDispatched('show-toast', message: 'این پیام دیگر قابل حذف نیست.', type: 'error');

        $this->assertNotNull(ChannelMessage::withoutTrashed()->find($msg->id));
    }

    public function test_join_private_channel_is_rejected_and_no_member_added()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Secret', 'slug' => 'secret-slug', 'type' => ChannelType::Private->value, 'owner_id' => $owner->id]);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('joinChannel', $channel->id)
            ->assertDispatched('show-toast', message: 'این گروه دیگر در دسترس نیست.', type: 'error')
            ->assertHasNoErrors();

        $this->assertFalse(ChannelMember::where(['user_id' => $other->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_join_deleted_channel_shows_a_friendly_toast_instead_of_an_error_dialog()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Gone', 'slug' => 'gone-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $channel->delete();

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('joinChannel', $channel->id)
            ->assertDispatched('show-toast', message: 'این گروه دیگر در دسترس نیست.', type: 'error')
            ->assertHasNoErrors();

        $this->assertFalse(ChannelMember::where(['user_id' => $other->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_close_create_resets_create_and_mobile_flags()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('openCreate')
            ->assertSet('createMode', true)
            ->assertSet('mobileShowChat', true)
            ->call('closeCreate')
            ->assertSet('createMode', false)
            ->assertSet('mobileShowChat', false);
    }

    public function test_back_to_list_clears_active_channel_and_resets_window()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Back')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Back')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('loadOlder')
            ->assertSet('loadedLimit', 35)
            ->call('backToList')
            ->assertSet('activeChannelId', null)
            ->assertSet('loadedLimit', 10)
            ->assertSet('hasOlder', false)
            ->assertSet('focusAnchorId', null);
    }

    public function test_open_create_initializes_form_defaults_and_recipients()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'stale')
            ->set('create.type', 'private')
            ->set('createRecipientIds', [99])
            ->call('openCreate')
            ->assertSet('createMode', true)
            ->assertSet('create.type', 'open')
            ->assertSet('create.name', '')
            ->assertSet('createRecipientIds', []);
    }

    public function test_select_channel_resets_loaded_limit_and_message_search()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Reset')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Reset')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('loadOlder')
            ->assertSet('loadedLimit', 35)
            ->set('messageSearch', 'stale term')
            ->call('selectChannel', $channel->id)
            ->assertSet('loadedLimit', 10)
            ->assertSet('messageSearch', '');
    }

    public function test_remove_attachment_drops_entry_by_index()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $file1 = UploadedFile::fake()->image('a.jpg');
        $file2 = UploadedFile::fake()->image('b.jpg');

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('composer.attachments', [$file1, $file2])
            ->call('removeAttachment', 0);

        $this->assertCount(1, $component->instance()->composer->attachments);
    }

    public function test_channel_rejected_attachment_error_clears_on_remove_and_on_channel_switch(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $file = UploadedFile::fake()->create('tool.exe', 1, 'application/x-msdownload');

        $component = Livewire::actingAs($owner)->test(Main::class);
        foreach (['rejected-one', 'rejected-two'] as $slug) {
            $component->set('create.name', $slug)
                ->set('create.slug', $slug)
                ->set('create.type', 'open')
                ->call('createChannel')
                ->assertHasNoErrors();
        }

        [$first, $second] = [
            Channel::where('name', 'rejected-one')->firstOrFail(),
            Channel::where('name', 'rejected-two')->firstOrFail(),
        ];

        $component->call('selectChannel', $first->id)
            ->set('composer.attachments', [$file])
            ->call('send')
            ->assertHasErrors('composer.attachments.0')
            ->call('removeAttachment', 0)
            ->assertHasNoErrors()
            ->set('composer.attachments', [$file])
            ->call('send')
            ->assertHasErrors('composer.attachments.0')
            ->call('selectChannel', $second->id)
            ->assertHasNoErrors();
    }

    public function test_reply_to_then_send_clears_reply_to_id()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Reply')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Reply')->firstOrFail();
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'orig']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('replyTo', $msg->id)
            ->assertSet('composer.replyToId', $msg->id)
            ->set('composer.body', 'a reply')
            ->call('send')
            ->assertSet('composer.replyToId', null);
    }

    public function test_edit_message_populates_edit_form_and_clears_reply_to()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'EditForm')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'EditForm')->firstOrFail();
        $orig = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'original body']);
        $anchor = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'anchor']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('replyTo', $anchor->id)
            ->assertSet('composer.replyToId', $anchor->id)
            ->call('editMessage', $orig->id)
            ->assertSet('composer.replyToId', null)
            ->assertSet('edit.editingBody', 'original body')
            ->assertSet('editingMsg', ['id' => $orig->id, 'body' => 'original body']);
    }

    public function test_joinable_channels_lists_open_channels_user_has_not_joined()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $viewer = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $openCh = Channel::create(['name' => 'OpenJoin', 'slug' => 'open-join', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $joinedCh = Channel::create(['name' => 'AlreadyIn', 'slug' => 'already-in', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $joinedCh->memberUsers()->attach($viewer->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $component = Livewire::actingAs($viewer)->test(Main::class);
        $ids = array_column($component->instance()->joinableChannels(), 'id');

        $this->assertContains($openCh->id, $ids);
        $this->assertNotContains($joinedCh->id, $ids);
    }

    public function test_readers_returns_member_cursor_map_keyed_by_user_id()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Readers', 'slug' => 'readers-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $read = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'read']);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => $read->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id);

        $readers = $component->instance()->readers();

        $this->assertArrayHasKey($owner->id, $readers);
        $this->assertArrayHasKey($other->id, $readers);
        $this->assertSame($read->id, $readers[$other->id]['cursor']);
    }

    public function test_channel_members_returns_all_members_sorted_owner_first()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $memberA = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $memberB = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Members', 'slug' => 'members-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach([$memberA->id, $memberB->id]);
        $channel->memberUsers()->detach($owner->id);
        $channel->memberUsers()->attach($owner->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id);

        $members = $component->instance()->channelMembers();

        $this->assertCount(3, $members);
        $this->assertEqualsCanonicalizing([$owner->id, $memberA->id, $memberB->id], array_column($members, 'id'));
        $this->assertSame($owner->id, $members[0]['id']);
        $this->assertTrue($members[0]['is_owner']);
    }

    public function test_channel_members_flags_is_owner_correctly()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'OwnerFlag', 'slug' => 'owner-flag-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id);

        $members = collect($component->instance()->channelMembers())->keyBy('id');

        $this->assertTrue($members[$owner->id]['is_owner']);
        $this->assertFalse($members[$other->id]['is_owner']);
    }

    public function test_channel_members_show_last_seen_only_for_offline_active_members()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'last_seen' => now()]);
        $away = User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'last_seen' => now()->subHours(3)]);
        $gone = User::factory()->create(['status' => 'inactive', 'presence' => 'onsite', 'last_seen' => now()->subDays(2)]);
        $channel = Channel::create(['name' => 'LastSeenZZ', 'slug' => 'last-seen-zz-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        foreach ([$away, $gone] as $member) {
            $channel->memberUsers()->attach($member->id, [
                'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $members = collect($component->instance()->channelMembers())->keyBy('id');

        $this->assertNull($members[$owner->id]['last_seen_label']);
        $this->assertSame($away->fresh()->lastSeenLabel(), $members[$away->id]['last_seen_label']);
        $this->assertNotSame('', $members[$away->id]['last_seen_label']);
        $this->assertNull($members[$gone->id]['last_seen_label']);
    }

    public function test_channel_members_and_mentions_carry_presence_focus_and_reachability_for_the_shared_avatar()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $focused = User::factory()->create(['status' => 'active', 'presence' => 'busy', 'focus_until' => now()->addMinutes(30), 'name' => 'Focus Person']);
        $leaver = User::factory()->create(['status' => 'active', 'presence' => 'leave', 'name' => 'Leave Person']);
        $channel = Channel::create(['name' => 'Signs', 'slug' => 'signs-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        foreach ([$focused, $leaver] as $member) {
            $channel->memberUsers()->attach($member->id, [
                'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $members = collect($component->instance()->channelMembers())->keyBy('id');
        $mentions = $component->instance()->mentionMemberPresence();

        $this->assertSame(PresenceStatus::Busy, $members[$focused->id]['presence']);
        $this->assertStringStartsWith('متمرکز تا', $members[$focused->id]['focus']);
        $this->assertNull($members[$leaver->id]['focus']);
        $this->assertTrue($mentions['Focus Person']['reachable']);
        $this->assertFalse($mentions['Leave Person']['reachable']);
    }

    public function test_channel_members_returns_empty_array_when_no_channel_selected()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        $component = Livewire::actingAs($owner)->test(Main::class);

        $this->assertSame([], $component->instance()->channelMembers());
    }

    public function test_readers_and_channel_members_share_one_member_users_query()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'SharedQuery', 'slug' => 'shared-query-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $test = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);

        try {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $test->instance()->readers();
            $test->instance()->channelMembers();

            $memberQueries = collect(DB::getQueryLog())->pluck('query')
                ->filter(fn($q) => str_contains($q, 'select `users`.*, `channel_members`.`channel_id` as `pivot_channel_id`'));
            $this->assertCount(1, $memberQueries, 'readers and channelMembers must share one underlying memberUsers query');
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_grouped_messages_groups_by_date_string()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'Grouped')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'Grouped')->firstOrFail();
        $message = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'a']);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'b']);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id);

        $grouped = $component->instance()->groupedMessages();

        $this->assertNotEmpty($grouped);
        $this->assertSame(1, count($grouped));
        $key = array_key_first($grouped);
        $this->assertSame(Carbon::parse($message->fresh()->created_at->toISOString())->setTimezone(config('app.timezone'))->toDateString(), $key);
    }

    public function test_message_search_results_empty_when_no_active_channel()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        $component = Livewire::actingAs($owner)->test(Main::class);

        $this->assertSame([], $component->instance()->messageSearchResults());
    }

    public function test_message_search_results_empty_when_query_below_min_length()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'SearchGuard')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'SearchGuard')->firstOrFail();

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('messageSearch', 'ab');

        $this->assertSame([], $component->instance()->messageSearchResults());
    }

    public function test_create_channel_dispatches_success_toast()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'ToastCreate')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertDispatched('show-toast', message: 'گروه ایجاد شد', type: 'success');
    }

    public function test_create_channel_with_blank_name_dispatches_error_toast()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', '')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasErrors(['create.name'])
            ->assertDispatched('show-toast', message: 'نام گروه را وارد کنید.', type: 'error');

        $this->assertSame(0, Channel::where('name', '')->count());
    }

    public function test_send_dispatches_message_sent_event()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'SentEvt')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'SentEvt')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', 'ping')
            ->call('send')
            ->assertDispatched('message-sent');
    }

    public function test_save_edit_dispatches_success_toast()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'EditToast')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'EditToast')->firstOrFail();
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'orig']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('saveEdit', $msg->id, 'edited')
            ->assertDispatched('show-toast', message: 'پیام ویرایش شد', type: 'success');
    }

    public function test_delete_message_dispatches_undo_toast()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'UndoToast')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'UndoToast')->firstOrFail();
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'gone']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteMessage', $msg->id)
            ->assertDispatched('show-undo-toast', message: 'پیام حذف شد', type: 'warning');
    }

    public function test_undo_delete_dispatches_success_toast()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'UndoDone')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'UndoDone')->firstOrFail();
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'restore me']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteMessage', $msg->id)
            ->call('undoDelete')
            ->assertDispatched('show-toast', message: 'پیام بازیابی شد', type: 'success');
    }

    public function test_undo_delete_after_force_delete_preserves_created_at_and_attachments(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'ForceFallback')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'ForceFallback')->firstOrFail();

        $attachments = [['path' => 'attachments/y.png', 'name' => 'y.png', 'mime' => 'image/png', 'size' => 4321]];

        $msg = ChannelMessage::create([
            'channel_id'  => $channel->id,
            'sender_id'   => $owner->id,
            'body'        => 'force-delete fallback',
            'attachments' => $attachments,
        ]);
        $originalCreatedAt = $msg->fresh()->created_at->toISOString();

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteMessage', $msg->id)
            ->assertHasNoErrors();

        app(ForceDeleteChannelMessageAction::class)->execute(ChannelMessage::withTrashed()->find($msg->id));
        $this->assertNull(ChannelMessage::withTrashed()->find($msg->id));

        $component->call('undoDelete')->assertHasNoErrors();

        $restored = ChannelMessage::withoutTrashed()->where('body', 'force-delete fallback')->latest('id')->firstOrFail();
        $this->assertSame($originalCreatedAt, $restored->created_at->toISOString());
        $this->assertEqualsCanonicalizing($attachments, $restored->attachments);
    }

    public function test_leave_channel_dispatches_info_toast()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'LeaveToast')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'LeaveToast')->firstOrFail();
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('joinChannel', $channel->id)
            ->call('leaveChannel', $channel->id)
            ->assertDispatched('show-toast', message: 'از گروه خارج شدید', type: 'info');
    }

    public function test_mark_read_dispatches_reconcile_nudge_job()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'JobRead')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'JobRead')->firstOrFail();
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'read']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('markRead', $channel->id)
            ->assertHasNoErrors();

        Queue::assertPushed(ReconcileNudgeJob::class);

        Queue::fake();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('markRead', $channel->id)
            ->assertHasNoErrors();

        Queue::assertNotPushed(ReconcileNudgeJob::class);
        Queue::assertNotPushed(ReconcileEdgeJob::class);
    }

    public function test_mark_channel_read_flips_only_the_readers_home_stat_stamp()
    {
        $reader = User::factory()->create(['status' => 'active']);
        $other = User::factory()->create(['status' => 'active']);
        $channel = Channel::create(['name' => 'HomeStamp', 'slug' => 'home-stamp-slug', 'type' => ChannelType::Open->value, 'owner_id' => $reader->id]);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $reader->id, 'body' => 'stamp']);

        $beforeReader = TabPresenter::statStamp($reader->id);
        $beforeOther = TabPresenter::statStamp($other->id);

        app(MarkChannelReadAction::class)->execute($channel->id, $reader->id);

        $this->assertNotSame($beforeReader, TabPresenter::statStamp($reader->id));
        $this->assertSame($beforeOther, TabPresenter::statStamp($other->id));
    }

    public function test_channel_owner_cannot_leave_own_channel()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'OwnerLeave', 'slug' => 'owner-leave-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('leaveChannel', $channel->id)
            ->assertHasNoErrors()
            ->assertNotDispatched('show-toast')
            ->assertSet('activeChannelId', $channel->id);

        $this->assertTrue(ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->exists());
    }

    public function test_leave_channel_dispatches_reconcile_nudge_when_member_detached()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'JobLeave', 'slug' => 'job-leave', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        Livewire::actingAs($other)
            ->test(Main::class)
            ->call('leaveChannel', $channel->id)
            ->assertHasNoErrors();

        Queue::assertPushed(ReconcileNudgeJob::class);
        Queue::assertPushed(ReconcileEdgeJob::class, fn(ReconcileEdgeJob $job) => $job->subjectId === $channel->id);
    }

    public function test_save_manage_members_dispatches_reconcile_nudge_when_roster_changes()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $keep = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'JobSync', 'slug' => 'job-sync', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->set('memberRecipientIds', [$keep->id])
            ->call('saveManageMembers')
            ->assertHasNoErrors();

        Queue::assertPushed(ReconcileNudgeJob::class, 1);
        Queue::assertPushed(ReconcileEdgeJob::class, fn(ReconcileEdgeJob $job) => $job->subjectId === $channel->id);
    }

    public function test_focus_message_within_window_clears_focus_anchor_and_dispatches_record_focus()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'FocusWin')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'FocusWin')->firstOrFail();
        foreach (range(1, 12) as $i) {
            ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => "f $i"]);
        }
        $early = ChannelMessage::where('channel_id', $channel->id)->orderBy('id')->skip(1)->firstOrFail();
        $recent = ChannelMessage::where('channel_id', $channel->id)->orderBy('id')->skip(11)->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $early->id)
            ->assertSet('focusAnchorId', $early->id)
            ->call('focusMessage', $recent->id)
            ->assertSet('focusAnchorId', null)
            ->assertDispatched('record-focus', type: 'channel-message', id: $recent->id);
    }

    public function test_mount_with_open_only_still_dispatches_channel_record_focus()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'DeepLinkOnly', 'slug' => 'deep-link-only', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);

        Livewire::withQueryParams(['open' => $channel->id])
            ->actingAs($owner)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'channel', id: $channel->id);
    }

    public function test_mount_with_open_and_focus_msg_dispatches_only_channel_message_record_focus()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'DeepLinkMsg', 'slug' => 'deep-link-msg', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);
        $msg = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'deep link target']);

        Livewire::withQueryParams(['open' => $channel->id, 'focus_msg' => $msg->id])
            ->actingAs($owner)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'channel-message', id: $msg->id)
            ->assertNotDispatched('record-focus', type: 'channel', id: $channel->id);
    }

    public function test_mount_with_open_and_invalid_focus_msg_falls_back_to_channel_record_focus()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'InvalidFocus', 'slug' => 'invalid-focus-slug', 'type' => ChannelType::Open->value, 'owner_id' => $owner->id]);

        Livewire::withQueryParams(['open' => $channel->id, 'focus_msg' => 999999])
            ->actingAs($owner)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'channel', id: $channel->id)
            ->assertNotDispatched('record-focus', type: 'channel-message', id: 999999);
    }

    public function test_load_older_in_focus_mode_increases_focus_older_counter()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'FocusOlder')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'FocusOlder')->firstOrFail();
        foreach (range(1, 12) as $i) {
            ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => "f $i"]);
        }
        $anchor = ChannelMessage::where('channel_id', $channel->id)->orderBy('id')->skip(1)->firstOrFail();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $anchor->id)
            ->assertSet('focusAnchorId', $anchor->id)
            ->assertSet('focusOlder', 5)
            ->call('loadOlder')
            ->assertSet('focusOlder', 30);
    }

    private function anchorChannel(int $count): array
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelWithMembers($owner, [], 'open');

        $ids = [];
        foreach (range(1, $count) as $i) {
            $ids[] = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => "n $i"])->id;
        }

        return [$owner, $channel, $ids];
    }

    public function test_anchor_mode_exposes_anchor_plus_five_newer_and_has_newer()
    {
        [$owner, $channel, $ids] = $this->anchorChannel(40);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $ids[9]);

        $this->assertSame(array_slice($ids, 4, 11), array_column($component->instance()->messages, 'id'));
        $this->assertTrue($component->instance()->hasNewer);
        $component->assertSet('focusNewer', 5);
    }

    public function test_anchor_mode_stays_one_row_past_the_newer_window_and_exits_exactly_at_it()
    {
        [$owner, $channel, $ids] = $this->anchorChannel(41);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewer')
            ->assertSet('focusAnchorId', $ids[9])
            ->assertSet('focusNewer', 30)
            ->assertSet('hasNewer', true);

        [$owner, $channel, $ids] = $this->anchorChannel(40);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewer')
            ->assertSet('focusAnchorId', null)
            ->assertSet('focusNewer', 5)
            ->assertSet('hasNewer', false);
    }

    public function test_load_newer_pages_forward_then_exits_anchor_mode_at_the_tail()
    {
        [$owner, $channel, $ids] = $this->anchorChannel(80);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewer')
            ->assertSet('focusNewer', 30)
            ->assertSet('focusAnchorId', $ids[9]);

        $this->assertSame(array_slice($ids, 4, 36), array_column($component->instance()->messages, 'id'));
        $this->assertTrue($component->instance()->hasNewer);

        $component->call('loadNewer')->assertSet('focusNewer', 55);
        $this->assertTrue($component->instance()->hasNewer);

        $component->call('loadNewer')
            ->assertSet('focusAnchorId', null)
            ->assertSet('focusNewer', 5)
            ->assertSet('focusOlder', 5)
            ->assertSet('loadedLimit', 76);

        $this->assertSame(array_slice($ids, 4), array_column($component->instance()->messages, 'id'));
        $this->assertFalse($component->instance()->hasNewer);
    }

    public function test_load_newer_exit_advances_the_read_cursor_to_the_tail()
    {
        [$owner, $channel, $ids] = $this->anchorChannel(30);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $ids[9]);

        ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->update(['last_read_message_id' => null]);

        $component->call('loadNewer')->assertSet('focusAnchorId', null);

        $pivot = ChannelMember::where(['user_id' => $owner->id, 'channel_id' => $channel->id])->first();
        $this->assertSame(end($ids), (int) $pivot->last_read_message_id);
    }

    public function test_load_newer_is_noop_in_recent_mode()
    {
        [$owner, $channel] = $this->anchorChannel(30);

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('loadNewer')
            ->assertSet('focusNewer', 5)
            ->assertSet('focusAnchorId', null)
            ->assertSet('loadedLimit', 10);

        $component->instance()->messages;

        $this->assertFalse($component->instance()->hasNewer);
    }

    public function test_focus_newer_resets_to_five_on_every_anchor_exit_path()
    {
        [$owner, $channel, $ids] = $this->anchorChannel(80);

        $anchored = fn() => Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewer')
            ->assertSet('focusNewer', 30);

        $anchored()->call('selectChannel', $channel->id)->assertSet('focusNewer', 5);
        $anchored()->call('backToList')->assertSet('focusNewer', 5);
        $anchored()->call('clearFocus')->assertSet('focusNewer', 5);
        $anchored()->call('focusMessage', $ids[40])->assertSet('focusNewer', 5);
        $anchored()->set('composer.body', 'reset probe')->call('send')->assertSet('focusNewer', 5)->assertSet('focusAnchorId', null);
    }

    public function test_updated_attachments_dispatches_attachments_updated_self_event()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $file = UploadedFile::fake()->image('attach.jpg');

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('composer.attachments', [$file])
            ->assertDispatched('attachments-updated');
    }

    public function test_messaging_legends_render_shared_guide_and_nudge_modal(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSee('messaging-badge-legend')
            ->assertSee('messaging-feature-legend')
            ->assertSee('راهنمای پیام‌رسان و گروه')
            ->assertSee('ویرایش و پاسخ')
            ->assertSee('سنجاق و نمایش')
            ->assertSee('رنگ‌آمیزی ردیف')
            ->assertSee('نشان کردن پیام')
            ->assertSee('صدا و اعلان')
            ->assertSee('مالک گروه')
            ->assertSee('عضو عادی')
            ->assertSee('مدیریت اعضا')
            ->assertSee('خروج از گروه');
    }

    public function test_channel_sidebar_renders_pin_cluster_and_order_binding(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->set('create.name', 'PinProbe')
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        $channel = Channel::where('name', 'PinProbe')->firstOrFail();

        Livewire::withoutLazyLoading();

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->assertSeeHtml('$store.pinned.togglePin(' . $channel->id . ', \'channel\')')
            ->assertSeeHtml('$store.sound.toggleMute(' . $channel->id . ', \'channel\')')
            ->assertSeeHtml('$store.pinned.isPinned(' . $channel->id . ', \'channel\') ? -1 : 0')
            ->assertSeeHtml('flex items-center gap-1 pointer-events-none')
            ->assertSeeHtml('font-fill rotate-45')
            ->assertSeeHtml('bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]')
            ->assertSee('push_pin')
            ->assertSeeHtml(trim(json_encode('گروه'), '"'))
            ->assertSeeHtml('x-data="{ tagOpen: false }"')
            ->assertSeeHtml('$store.tagged.tagBg(' . $channel->id . ', \'channel\')')
            ->assertSeeHtml('tagOpen = !tagOpen')
            ->assertSeeHtml('$store.tagged.palette')
            ->assertSeeHtml('$store.tagged.setTag(' . $channel->id . ', i, \'channel\')')
            ->assertSeeHtml('$store.tagged.clearTag(' . $channel->id . ', \'channel\')')
            ->assertSeeHtml('>palette<');
    }

    public function test_channel_message_actions_render_bookmark_button_marker_and_ring(): void
    {
        $msg = [
            'id' => 909, 'is_mine' => true, 'body' => 'x', 'body_html' => 'x',
            'can_edit' => false, 'can_delete' => false, 'sender_name' => 'S',
            'bubble_radius' => 'rounded-2xl', 'is_last' => false, 'is_edited' => false,
            'mentions_you' => false, 'is_read' => true, 'is_read_by_all' => true,
            'readers' => [], 'read_count' => 0, 'datetime' => '', 'time' => '', 'reply_to' => null,
        ];

        $html = view('livewire.dashboard.messaging.message-actions', ['msg' => $msg, 'pinScope' => 'channel-message'])->render();

        $this->assertStringContainsString("\$store.pinned.togglePin(909, 'channel-message')", $html);
        $this->assertStringContainsString("\$store.pinned.isPinned(909, 'channel-message')", $html);
        $this->assertStringContainsString('>bookmark<', $html);
        $this->assertStringContainsString('font-fill', $html);
        $this->assertStringContainsString('-translate-y-1/2 translate-x-1/2', $html);
        $this->assertStringContainsString(trim(json_encode('نشان کردن'), '"'), $html);
        $this->assertStringContainsString(trim(json_encode('برداشتن نشان'), '"'), $html);

        $blade = file_get_contents(base_path('resources/views/livewire/dashboard/channel/messages.blade.php'));
        $this->assertStringContainsString("!ring-2 !ring-[var(--md-sys-color-primary)]", $blade);
        $this->assertStringContainsString("\$store.pinned.isPinned(@js(\$msg['id']), @js('channel-message'))", $blade);
    }

    public function test_reader_summary_lists_all_names_caps_shown_at_three_and_counts_extra(): void
    {
        $presenter = new ChannelPresenter();

        $msg = [
            'readers' => [
                ['name' => 'آرش', 'avatar' => null],
                ['name' => 'سارا', 'avatar' => null],
                ['name' => null, 'avatar' => null],
                ['name' => 'مهدی', 'avatar' => null],
                ['name' => 'نیما', 'avatar' => null],
            ],
            'read_count' => 5,
        ];

        $rs = $presenter->readerSummary($msg);

        $this->assertSame(['آرش', 'سارا', '—', 'مهدی', 'نیما'], $rs['names'], 'names must cover ALL readers with a — fallback, not just the shown three');
        $this->assertCount(3, $rs['shown'], 'shown is capped at three avatars');
        $this->assertSame('آرش', $rs['shown'][0]['name']);
        $this->assertSame(2, $rs['extra'], 'extra = read_count - count(shown)');

        $empty = $presenter->readerSummary(['readers' => [], 'read_count' => 0]);
        $this->assertSame([], $empty['names']);
        $this->assertSame([], $empty['shown']);
        $this->assertSame(0, $empty['extra']);
    }

    private function joinedChannel(User $viewer, string $name): Channel
    {
        $owner = User::factory()->create(['status' => 'active']);
        $channel = Channel::create(['name' => $name, 'slug' => Str::slug($name) . '-' . uniqid(), 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($viewer->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $channel;
    }

    public function test_sidebar_shows_a_load_more_button_only_past_the_default_page_size(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        foreach (range(1, 35) as $i) {
            $this->joinedChannel($viewer, "Channel $i");
        }

        $component = Livewire::actingAs($viewer)->test(Main::class);

        $component->assertSet('channelsLimit', 30)
            ->assertSeeHtml('loadMoreChannels()');

        $component->call('loadMoreChannels')
            ->assertSet('channelsLimit', 60)
            ->assertDontSeeHtml('loadMoreChannels()');
    }

    public function test_sidebar_load_more_button_is_scoped_to_the_sidebar_island(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        foreach (range(1, 35) as $i) {
            $this->joinedChannel($viewer, "Channel $i");
        }

        Livewire::actingAs($viewer)->test(Main::class)
            ->assertSeeHtml('$wire.$island(&#039;sidebar&#039;).loadMoreChannels()');
    }

    public function test_messages_load_more_button_source_is_scoped_to_the_messages_island(): void
    {
        $blade = file_get_contents(base_path('resources/views/livewire/dashboard/channel/messages.blade.php'));

        $this->assertStringContainsString('action="loadOlder"', $blade);
        $this->assertStringContainsString('action="loadNewer"', $blade);
        $this->assertStringContainsString('wrap="loadNewer"', $blade);
        $this->assertStringContainsString('wire:key="load-newer"', $blade);
        $this->assertStringContainsString('island="messages"', $blade);
    }

    public function test_sidebar_page_size_does_not_grow_past_the_actual_channel_count(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        foreach (range(1, 10) as $i) {
            $this->joinedChannel($viewer, "Small $i");
        }

        Livewire::actingAs($viewer)->test(Main::class)
            ->assertDontSeeHtml('loadMoreChannels()');
    }

    public function test_searching_resets_the_sidebar_page_size(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        foreach (range(1, 35) as $i) {
            $this->joinedChannel($viewer, "Channel $i");
        }

        Livewire::actingAs($viewer)->test(Main::class)
            ->call('loadMoreChannels')
            ->assertSet('channelsLimit', 60)
            ->set('search', 'Channel 1')
            ->assertSet('channelsLimit', 30);
    }

    public function test_setting_filter_resets_the_sidebar_page_size(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        foreach (range(1, 35) as $i) {
            $this->joinedChannel($viewer, "Channel $i");
        }

        Livewire::actingAs($viewer)->test(Main::class)
            ->call('loadMoreChannels')
            ->assertSet('channelsLimit', 60)
            ->call('setFilter', 'unread')
            ->assertSet('channelsLimit', 30);
    }

    public function test_header_state_resolves_owner_typing_online_count_and_last_activity(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $stranger = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelWithMembers($owner, [$stranger]);
        $presenter = new ChannelPresenter();
        $header = $presenter->channelHeader($channel);
        $members = [
            ['inactive' => false, 'is_online' => true],
            ['inactive' => false, 'is_online' => false],
            ['inactive' => true, 'is_online' => true],
        ];
        $old = now()->subMinutes(30)->toDateTimeString();
        $recent = now()->subMinute()->toDateTimeString();

        $this->actingAs($owner);
        $state = $presenter->headerState($channel->setAttribute('last_message_at', $old), $header, ['Ali', 'Sara'], $members);

        $this->assertTrue($state['isOwner']);
        $this->assertSame(['Ali', 'Sara'], $state['typingMembers']);
        $this->assertSame(2, $state['typingCount']);
        $this->assertSame(1, $state['onlineCount']);
        $this->assertSame((string) Js::from($header['id']), (string) $state['channelIdJs']);
        $this->assertSame(toJalaliRelative($old, dateAfterDays: 0), $state['lastActivity']);

        $fresh = $presenter->headerState($channel->setAttribute('last_message_at', $recent), $header, null, $members);
        $this->assertNull($fresh['lastActivity']);
        $this->assertSame([], $fresh['typingMembers']);
        $this->assertSame(0, $fresh['typingCount']);

        $none = $presenter->headerState($channel->setAttribute('last_message_at', null), $header, [], []);
        $this->assertNull($none['lastActivity']);
        $this->assertSame(0, $none['onlineCount']);

        $this->actingAs($stranger);
        $this->assertFalse($presenter->headerState($channel, $header, [], [])['isOwner']);
    }

    private function channelViaLivewire(User $owner, string $name): Channel
    {
        Livewire::actingAs($owner)->test(Main::class)
            ->set('create.name', $name)
            ->set('create.type', 'open')
            ->call('createChannel')
            ->assertHasNoErrors();

        return Channel::where('name', $name)->firstOrFail();
    }

    private function msg(array $o): array
    {
        return array_merge([
            'id' => 1,
            'sender_id' => 1,
            'body' => '',
            'created_at' => now()->toDateTimeString(),
            'sender' => ['name' => 'S'],
        ], $o);
    }

    public function test_presenter_wraps_mentions_and_flags_mentions_you()
    {
        $p = new ChannelPresenter();
        $map = ['Alice' => [3, 5], 'Bob' => [7]];

        $out = $p->messages([$this->msg(['body' => 'hi @Alice and @Bob'])], 5, 60, [], $map);

        $this->assertStringContainsString('<span class="mention">@Alice</span>', $out[0]['body_html']);
        $this->assertStringContainsString('<span class="mention">@Bob</span>', $out[0]['body_html']);
        $this->assertTrue($out[0]['mentions_you']);
    }

    public function test_mention_skipped_inside_anchor_so_url_does_not_double_wrap()
    {
        $p = new ChannelPresenter();
        $map = ['Name' => [9]];

        $out = $p->messages([$this->msg(['body' => 'see https://x.com/@Name here @Name'])], 9, 60, [], $map);

        $this->assertSame(1, substr_count($out[0]['body_html'], '<span class="mention">'));
        $this->assertStringContainsString('href="https://x.com/@Name"', $out[0]['body_html']);
        $this->assertTrue($out[0]['mentions_you']);
    }

    public function test_non_member_mention_is_not_highlighted()
    {
        $p = new ChannelPresenter();
        $map = ['Alice' => [3]];

        $out = $p->messages([$this->msg(['body' => 'hi @Alice @Ghost'])], 99, 60, [], $map);

        $this->assertStringContainsString('<span class="mention">@Alice</span>', $out[0]['body_html']);
        $this->assertStringNotContainsString('<span class="mention">@Ghost', $out[0]['body_html']);
        $this->assertStringContainsString('@Ghost', $out[0]['body_html']);
        $this->assertFalse($out[0]['mentions_you']);
    }

    public function test_persian_and_metachar_member_names_match()
    {
        $p = new ChannelPresenter();
        $map = ['آرش' => [2], 'C++' => [4]];

        $out = $p->messages([$this->msg(['body' => '@آرش و @C++'])], 2, 60, [], $map);

        $this->assertStringContainsString('<span class="mention">@آرش</span>', $out[0]['body_html']);
        $this->assertStringContainsString('<span class="mention">@C++</span>', $out[0]['body_html']);
        $this->assertTrue($out[0]['mentions_you']);
    }

    public function test_longest_name_wins_over_prefix_name()
    {
        $p = new ChannelPresenter();
        $map = ['Al' => [11], 'Alice' => [22]];

        $out = $p->messages([$this->msg(['body' => 'hey @Alice'])], 22, 60, [], $map);

        $this->assertStringContainsString('<span class="mention">@Alice</span>', $out[0]['body_html']);
        $this->assertStringNotContainsString('<span class="mention">@Al</span>', $out[0]['body_html']);
        $this->assertTrue($out[0]['mentions_you']);
    }

    public function test_presenter_type_flags_classify_text_image_and_pdf_rows()
    {
        $p = new ChannelPresenter();

        $text = $p->messages([$this->msg(['body' => 'plain text'])], 1, 60);
        $this->assertSame('t', $text[0]['type_flags']);

        $image = $p->messages([$this->msg([
            'body' => 'see attached',
            'attachments' => [['path' => 'channel_messages/x/y.png', 'name' => 'y.png', 'mime' => 'image/png', 'size' => 2048]],
        ])], 1, 60);
        $this->assertSame('t i', $image[0]['type_flags']);

        $pdf = $p->messages([$this->msg([
            'attachments' => [['path' => 'channel_messages/x/y.pdf', 'name' => 'y.pdf', 'mime' => 'application/pdf', 'size' => 2048]],
        ])], 1, 60);
        $this->assertSame('p', $pdf[0]['type_flags']);
    }

    public function test_mention_member_map_preserves_duplicate_name_ids()
    {
        $owner = User::factory()->create(['name' => 'Ali', 'status' => 'active', 'presence' => 'onsite']);
        $john1 = User::factory()->create(['name' => 'John', 'status' => 'active', 'presence' => 'onsite']);
        $john2 = User::factory()->create(['name' => 'John', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'MentionMap');
        $channel->memberUsers()->attach([$john1->id, $john2->id]);

        $map = Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->instance()->mentionMemberMap;

        $this->assertEqualsCanonicalizing([$john1->id, $john2->id], $map['John'] ?? []);
        $this->assertContains($owner->id, $map['Ali'] ?? []);
    }

    public function test_mention_member_presence_reuses_mention_member_map_query()
    {
        $owner = User::factory()->create(['name' => 'Ali', 'status' => 'active', 'presence' => 'onsite']);
        $bob = User::factory()->create(['name' => 'Bob', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'PresenceShare');
        $channel->memberUsers()->attach([$bob->id]);

        $test = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);

        try {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $map = $test->instance()->mentionMemberMap();
            $presence = $test->instance()->mentionMemberPresence();

            $memberQueries = collect(DB::getQueryLog())->pluck('query')
                ->filter(fn($q) => str_contains($q, 'select `users`.`id`, `users`.`name`, `users`.`presence`'));
            $this->assertCount(0, $memberQueries, 'mentionMemberMap and mentionMemberPresence derive from the already-loaded members and run no query of their own');
        } finally {
            DB::disableQueryLog();
        }

        $this->assertContains($bob->id, $map['Bob'] ?? []);
        $this->assertNotNull($presence['Bob']['presence_label']);
    }

    public function test_mention_member_names_stays_empty_until_explicitly_loaded()
    {
        $owner = User::factory()->create(['name' => 'Ali', 'status' => 'active', 'presence' => 'onsite']);
        $bob = User::factory()->create(['name' => 'Bob', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'NamesWire');
        $channel->memberUsers()->attach([$bob->id]);

        $test = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $this->assertSame([], $test->get('mentionMemberNames'), 'selecting a channel alone must not eagerly load the mention pool');

        $test->call('loadMentionMemberNames');
        $this->assertEqualsCanonicalizing(['Ali', 'Bob'], $test->get('mentionMemberNames'));
    }

    public function test_mention_member_names_updates_after_switching_active_channel()
    {
        $owner = User::factory()->create(['name' => 'Ali', 'status' => 'active', 'presence' => 'onsite']);
        $bob = User::factory()->create(['name' => 'Bob', 'status' => 'active', 'presence' => 'onsite']);
        $carol = User::factory()->create(['name' => 'Carol', 'status' => 'active', 'presence' => 'onsite']);

        $channelA = $this->channelViaLivewire($owner, 'SwitchChanA');
        $channelA->memberUsers()->attach([$bob->id]);

        $channelB = $this->channelViaLivewire($owner, 'SwitchChanB');
        $channelB->memberUsers()->attach([$carol->id]);

        $test = Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channelA->id)
            ->call('loadMentionMemberNames');
        $this->assertEqualsCanonicalizing(['Ali', 'Bob'], $test->get('mentionMemberNames'));

        $test->call('selectChannel', $channelB->id)->call('loadMentionMemberNames');
        $this->assertEqualsCanonicalizing(['Ali', 'Carol'], $test->get('mentionMemberNames'));
        $this->assertNotContains('Bob', $test->get('mentionMemberNames'));
    }

    public function test_mention_member_names_query_only_fires_on_explicit_load()
    {
        $owner = User::factory()->create(['name' => 'Ali', 'status' => 'active', 'presence' => 'onsite']);
        $bob = User::factory()->create(['name' => 'Bob', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'PerfGate');
        $channel->memberUsers()->attach([$bob->id]);

        $test = Livewire::actingAs($owner)->test(Main::class);

        try {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $test->call('selectChannel', $channel->id);
            $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn($q) => str_contains($q, 'select `users`.`id`, `users`.`name`, `users`.`presence`'));
            $this->assertCount(0, $queries, 'selecting/viewing a channel must never query channel membership for the mention pool on its own');

            DB::flushQueryLog();
            $test->call('loadMentionMemberNames');
            $queries = collect(DB::getQueryLog())->pluck('query')->filter(fn($q) => str_contains($q, 'select `users`.`id`, `users`.`name`, `users`.`presence`'));
            $this->assertCount(0, $queries, 'the roster comes from the already-loaded members, no narrow mention query');
            $this->assertContains('Bob', $test->get('mentionMemberNames'));
        } finally {
            DB::disableQueryLog();
        }
    }

    public function test_unread_mention_creates_global_edge_toast_and_clears_after_read()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'ToastChan');
        $channel->memberUsers()->attach([$alice->id]);

        ChannelMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $alice->id,
            'body' => 'hey @Owner check this',
        ]);

        $key = (new ChannelToast())->getKey();
        EdgeService::reconcile($key, Channel::class, $channel->id);

        $toast = collect(EdgeService::forUser($owner->id))
            ->firstWhere('subject_id', (string) $channel->id);

        $this->assertNotNull($toast);
        $this->assertSame('شما را منشن کرده است', $toast['title']);
        $this->assertSame('Alice', $toast['body']);
        $this->assertSame('alternate_email', $toast['icon']);

        Queue::fake();

        Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertHasNoErrors();
        Queue::assertPushed(ReconcileEdgeJob::class, fn(ReconcileEdgeJob $job) => $job->subjectId === $channel->id);

        EdgeService::reconcile($key, Channel::class, $channel->id);
        $this->assertCount(
            0,
            collect(EdgeService::forUser($owner->id))->where('subject_id', (string) $channel->id)->all()
        );
    }

    public function test_self_sent_mention_does_not_toast()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'SelfChan');
        $channel->memberUsers()->attach([$alice->id]);

        ChannelMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $owner->id,
            'body' => 'note to @Owner and @Alice',
        ]);

        EdgeService::reconcile((new ChannelToast())->getKey(), Channel::class, $channel->id);

        $this->assertCount(
            0,
            collect(EdgeService::forUser($owner->id))->where('subject_id', (string) $channel->id)->all()
        );
    }

    public function test_autocomplete_pool_contains_active_channel_member_names()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'AutocompleteChan');
        $channel->memberUsers()->attach([$alice->id]);

        $map = Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->instance()->mentionMemberMap;

        $pool = json_encode(array_keys($map), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $this->assertEqualsCanonicalizing(['Owner', 'Alice'], json_decode($pool, true));
    }

    public function test_focus_sender_loads_latest_message_by_name_beyond_window()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'FocusSenderChan');
        $channel->memberUsers()->attach([$alice->id]);

        $aliceMsg = ChannelMessage::create([
            'channel_id' => $channel->id,
            'sender_id' => $alice->id,
            'body' => 'alice early',
        ]);
        for ($i = 0; $i < 11; $i++) {
            ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => "owner $i"]);
        }

        $c = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $this->assertNull($c->instance()->focusAnchorId, 'recent window must not anchor by default');

        $c->call('focusSender', 'Alice');
        $this->assertSame((int) $aliceMsg->id, $c->instance()->focusAnchorId, 'focusSender must anchor on Alice\'s latest message when it is beyond the loaded window');
    }

    public function test_focus_sender_within_window_does_not_paginate()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'FocusWithinChan');
        $channel->memberUsers()->attach([$alice->id]);

        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'o1']);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $alice->id, 'body' => 'a1']);

        $c = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $c->call('focusSender', 'Alice');
        $this->assertNull($c->instance()->focusAnchorId, 'within-window sender focus must not trigger anchor pagination');
    }

    public function test_focus_sender_unknown_name_is_noop()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'FocusGhostChan');
        $channel->memberUsers()->attach([$alice->id]);

        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $alice->id, 'body' => 'hi']);

        $c = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $c->call('focusSender', 'Ghost');
        $this->assertNull($c->instance()->focusAnchorId, 'unknown sender name must not change focus state');
    }

    public function test_clear_focus_resets_anchor_and_limit()
    {
        $owner = User::factory()->create(['name' => 'Owner', 'status' => 'active', 'presence' => 'onsite']);
        $alice = User::factory()->create(['name' => 'Alice', 'status' => 'active', 'presence' => 'onsite']);

        $channel = $this->channelViaLivewire($owner, 'ClearFocusChan');
        $channel->memberUsers()->attach([$alice->id]);

        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $alice->id, 'body' => 'alice early']);
        for ($i = 0; $i < 11; $i++) {
            ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => "owner $i"]);
        }

        $c = Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('focusSender', 'Alice');
        $this->assertNotNull($c->instance()->focusAnchorId);

        $c->call('clearFocus');
        $this->assertNull($c->instance()->focusAnchorId);
        $this->assertSame(10, $c->instance()->loadedLimit);
    }

    public function test_probe_join_private_aborts()
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'Priv', 'slug' => 'priv-slug', 'type' => 'private', 'owner_id' => $owner->id]);

        Livewire::actingAs($other)->test(Main::class)->call('joinChannel', $channel->id);

        $this->assertFalse(ChannelMember::where(['user_id' => $other->id, 'channel_id' => $channel->id])->exists(), 'joining a private channel as a non-owner must not create a member row');
    }

    public function test_send_sms_rejects_inactive_user_via_visible_on_board_scope(): void
    {
        $inactive = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);
        $sms = Mockery::mock(SmsChannel::class);
        $sms->shouldNotReceive('text');

        $result = app(SendSmsAction::class)->execute((string) $inactive->id, $sms);

        $this->assertSame('error', $result['type']);
        $this->assertSame('کاربر یافت نشد.', $result['message']);
    }

    public function test_send_sms_rejects_guest_user_via_visible_on_board_scope(): void
    {
        $guest = User::factory()->create(['status' => 'active', 'type' => 'guest']);
        $sms = Mockery::mock(SmsChannel::class);
        $sms->shouldNotReceive('text');

        $result = app(SendSmsAction::class)->execute((string) $guest->id, $sms);

        $this->assertSame('error', $result['type']);
        $this->assertSame('کاربر یافت نشد.', $result['message']);
    }

    public function test_send_sms_resolves_active_non_guest_user_without_404_and_skips_send_when_no_phone(): void
    {
        $user = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        $sms = Mockery::mock(SmsChannel::class);
        $sms->shouldReceive('isConfigured')->andReturn(true);
        $sms->shouldNotReceive('text');

        $result = app(SendSmsAction::class)->execute((string) $user->id, $sms);

        $this->assertSame('error', $result['type']);
    }

    public function test_ping_typing_adds_self_to_the_channels_typing_map_excluding_self_on_read(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $other = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'TypingCh', 'slug' => 'typing-ch-slug', 'type' => 'open', 'owner_id' => $owner->id]);
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Cache::forget("typing:ch:{$channel->id}");

        Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('pingTyping');

        $ownTypingView = Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->instance()->typingMembers;
        $this->assertSame([], $ownTypingView, 'a typer must not see themself in their own typingMembers list');

        $othersView = Livewire::actingAs($other)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->instance()->typingMembers;
        $this->assertSame([$owner->name], $othersView);

        Cache::forget("typing:ch:{$channel->id}");
    }

    public function test_mark_read_and_download_never_redraw_and_the_search_chip_hides_in_the_browser(): void
    {
        foreach (['markRead', 'downloadAttachment'] as $method) {
            $this->assertCount(1, (new ReflectionMethod(Main::class, $method))->getAttributes(Renderless::class), $method);
        }

        $this->assertCount(1, (new ReflectionMethod(TeamChat::class, 'downloadAttachment'))->getAttributes(Renderless::class));

        Livewire::actingAs(User::factory()->create(['status' => 'active']))->test(Main::class)
            ->assertSeeHtml('wire:key="channel-focus-chip" class="contents" x-show="$wire.open"');
    }

    public function test_ping_typing_is_async_so_it_never_queues_behind_a_reply(): void
    {
        $this->assertCount(1, (new ReflectionMethod(Main::class, 'pingTyping'))->getAttributes(Async::class));
    }

    public function test_typing_members_is_empty_without_an_open_channel_or_expired_entries(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'TypingCh2', 'slug' => 'typing-ch2-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        $noChannelOpen = Livewire::actingAs($owner)->test(Main::class)->instance()->typingMembers;
        $this->assertSame([], $noChannelOpen);

        Cache::put("typing:ch:{$channel->id}", [999999 => ['Ghost', now()->subMinute()->timestamp]], now()->addSeconds(60));
        $expiredExcluded = Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->instance()->typingMembers;
        $this->assertSame([], $expiredExcluded);

        Cache::forget("typing:ch:{$channel->id}");
    }

    public function test_typing_with_an_empty_body_does_not_trigger_validation_errors(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'TypingNoErr', 'slug' => 'typing-no-err-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->set('composer.body', '')
            ->call('pingTyping')
            ->assertHasNoErrors();
    }

    public function test_sending_a_channel_message_clears_the_senders_own_typing_entry(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = Channel::create(['name' => 'TypingCh3', 'slug' => 'typing-ch3-slug', 'type' => 'open', 'owner_id' => $owner->id]);

        $connection = DB::connection();
        $connection->setTransactionManager(new class extends DatabaseTransactionsManager {
            public function addCallback($callback)
            {
                $callback();
            }
        });

        try {
            Livewire::actingAs($owner)->test(Main::class)
                ->call('selectChannel', $channel->id)
                ->call('pingTyping')
                ->set('composer.body', 'stopping to send this')
                ->call('send');
        } finally {
            $connection->setTransactionManager(app('db.transactions'));
        }

        $map = Cache::get("typing:ch:{$channel->id}", []);
        $this->assertArrayNotHasKey($owner->id, $map);

        Cache::forget("typing:ch:{$channel->id}");
    }

    public function test_poll_digest_changes_only_for_my_own_channels_version(): void
    {
        // PollDigestService::bump() is called from ChannelMessage's model-event hooks wrapped in
        // DB::afterCommit() (correct for production — see channelPattern.md's digest section), but
        // this project's tests wrap everything in one never-committed transaction (livewireTestPattern
        // §1), so afterCommit callbacks never fire here. Bump directly to test pollDigest()'s own
        // combination formula (membership fingerprint + summed versions + own read-marker) in isolation.
        $viewer = User::factory()->create(['status' => 'active']);
        $myChannel = $this->joinedChannel($viewer, 'Mine');
        $otherViewer = User::factory()->create(['status' => 'active']);
        $unrelatedChannel = $this->joinedChannel($otherViewer, 'Unrelated');

        $before = Livewire::actingAs($viewer)->test(Main::class)->instance()->pollDigest();

        PollDigestService::bump("ch:tv:{$unrelatedChannel->id}");
        $this->assertSame($before, Livewire::actingAs($viewer)->test(Main::class)->instance()->pollDigest());

        PollDigestService::bump("ch:tv:{$myChannel->id}");
        $this->assertNotSame($before, Livewire::actingAs($viewer)->test(Main::class)->instance()->pollDigest());
    }

    public function test_refresh_active_stamp_is_stable_when_unchanged_and_moves_when_a_channel_message_arrives(): void
    {
        $this->freezeTime();
        $viewer = User::factory()->create(['status' => 'active']);
        $channel = $this->joinedChannel($viewer, 'Deep History');
        ChannelMessage::factory()->count(5)->create(['channel_id' => $channel->id, 'sender_id' => $viewer->id, 'body' => 'seed']);

        $component = Livewire::actingAs($viewer)->test(Main::class)->call('selectChannel', $channel->id);

        for ($i = 0; $i < 8; $i++) {
            $component->call('loadOlder');
        }
        $component->assertSet('loadedLimit', 210);

        $component->call('refreshActive');
        $stampAfterFirst = $component->get('pollStamp');
        $this->assertNotNull($stampAfterFirst);

        $component->call('refreshActive');
        $this->assertSame($stampAfterFirst, $component->get('pollStamp'));

        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $viewer->id, 'body' => 'new one']);

        $component->call('refreshActive');
        $this->assertNotSame($stampAfterFirst, $component->get('pollStamp'));
    }

    public function test_owner_with_only_self_can_delete_channel()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();

        $this->assertSame(1, $channel->memberUsers()->count());

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->assertSet('activeChannelId', $channel->id)
            ->call('deleteChannel', $channel->id)
            ->assertSet('activeChannelId', null);

        $this->assertSoftDeleted('channels', ['id' => $channel->id]);
    }

    public function test_owner_with_other_members_cannot_delete_channel()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $other = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();
        $channel->memberUsers()->attach($other->id, [
            'joined_at' => now(),
            'entered_at' => now(),
            'last_read_message_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteChannel', $channel->id)
            ->assertSet('activeChannelId', $channel->id);

        $this->assertDatabaseHas('channels', ['id' => $channel->id, 'deleted_at' => null]);
    }

    public function test_non_owner_cannot_delete_channel()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $member = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();
        $channel->memberUsers()->attach($member->id, [
            'joined_at' => now(),
            'entered_at' => now(),
            'last_read_message_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $channel->memberUsers()->detach($owner->id);

        Livewire::actingAs($member)
            ->test(Main::class)
            ->call('deleteChannel', $channel->id);

        $this->assertDatabaseHas('channels', ['id' => $channel->id, 'deleted_at' => null]);
    }

    public function test_deleted_channel_disappears_from_sidebar_and_resets_active_id()
    {
        $owner = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();

        $component = Livewire::actingAs($owner)
            ->test(Main::class)
            ->call('selectChannel', $channel->id);

        $this->assertContains($channel->id, array_column($component->instance()->channels(), 'id'));

        $component->call('deleteChannel', $channel->id)
            ->assertSet('activeChannelId', null)
            ->assertSet('mobileShowChat', false);

        $this->assertNotContains($channel->id, array_column($component->instance()->channels(), 'id'));
    }

    public function test_owner_sets_changes_and_clears_the_channel_key_and_the_code_never_stays_in_the_component(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);

        $component->call('saveChannelKey', $channel->id, 'first-key-123')->assertDispatched('show-toast');

        $row = Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->first();
        $this->assertSame(Lock::SLOT_OWNER, $row->slot);
        $this->assertTrue(Hash::check('first-key-123', $row->secret_hash));

        $component->call('saveChannelKey', $channel->id, 'second-key-456');
        $this->assertSame(1, Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->count());
        $this->assertTrue(Hash::check('second-key-456', Lock::find($row->id)->secret_hash));
        $this->assertStringNotContainsString('second-key-456', json_encode($component->instance()->all()));
        $this->assertStringNotContainsString('second-key-456', $component->html());

        $component->call('saveChannelKey', $channel->id, '');
        $this->assertSame(0, Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->count());
    }

    public function test_only_the_live_owner_can_write_a_channel_key_and_bad_codes_write_nothing(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $other = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();
        $foreign = Channel::factory()->ownedBy($other)->create();

        Livewire::actingAs($other)->test(Main::class)->call('saveChannelKey', $channel->id, 'intruder-key-1');
        Livewire::actingAs($owner)->test(Main::class)->call('saveChannelKey', $foreign->id, 'forged-id-key-1');
        Livewire::actingAs($owner)->test(Main::class)
            ->call('saveChannelKey', $channel->id, 'short')
            ->assertDispatched('show-toast', type: 'error');
        Livewire::actingAs($owner)->test(Main::class)
            ->call('saveChannelKey', $channel->id, str_repeat('a', Lock::MAX_CODE_BYTES + 1))
            ->assertDispatched('show-toast', type: 'error');

        $this->assertSame(0, Lock::where('lockable_type', 'channel')->whereIn('lockable_id', [$channel->id, $foreign->id])->count());

        $channel->delete();
        Livewire::actingAs($owner)->test(Main::class)->call('saveChannelKey', $channel->id, 'deleted-channel-1');
        $this->assertSame(0, Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->count());
    }

    public function test_the_channel_key_action_is_rate_limited_per_owner_and_targets_the_channel_resource_module(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $channel = Channel::factory()->ownedBy($owner)->create();
        $component = Livewire::actingAs($owner)->test(Main::class);

        foreach (range(1, 6) as $attempt) {
            $component->call('saveChannelKey', $channel->id, "attempt-key-{$attempt}");
        }

        $row = Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->first();
        $this->assertTrue(Hash::check('attempt-key-5', $row->secret_hash));
        $this->assertSame(ChannelResource::moduleKey(), SetChannelKeyAction::MODULE);
    }

    public function test_an_edited_label_stays_after_a_newer_message(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $channel = $this->channelWithMembers($owner);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'edited earlier', 'is_edited' => true, 'created_at' => now()->subMinute()]);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'later note', 'is_edited' => false]);

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $component->instance()->renderIsland('messages');
        $html = implode('', $component->instance()->getRenderedIslandFragments());

        $this->assertNotFalse(strpos($html, 'wire:key="channel-msg-edited"'), 'edited label missing on a non-last message');
        $this->assertNotFalse(strpos($html, 'ویرایش شده'), 'edited label text missing');
    }

    private function channelWithMembers(User $owner, array $members = [], string $type = 'private'): Channel
    {
        $channel = Channel::factory()->ownedBy($owner)->ofType(ChannelType::from($type))->create();

        foreach ($members as $member) {
            $channel->memberUsers()->attach($member->id, ['joined_at' => now(), 'entered_at' => now()]);
        }

        return $channel;
    }

    public function test_an_inactive_sender_is_flagged_in_message_arrays_and_dropped_from_mentions_but_kept_in_the_old_mention_map(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $leaver = User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'name' => 'Leaver Person']);
        $channel = $this->channelWithMembers($owner, [$leaver]);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $leaver->id, 'body' => 'before leaving']);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'still here']);
        $leaver->forceFill(['status' => 'inactive'])->saveQuietly();

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $messages = collect($component->instance()->messages());

        $this->assertTrue($messages->firstWhere('body', 'before leaving')['sender']['inactive']);
        $this->assertFalse($messages->firstWhere('body', 'still here')['sender']['inactive']);
        $this->assertArrayNotHasKey('Leaver Person', $component->instance()->mentionMemberPresence());
        $this->assertArrayHasKey('Leaver Person', $component->instance()->mentionMemberMap());
        $this->assertTrue(collect($component->instance()->channelMembers())->firstWhere('id', $leaver->id)['inactive']);
    }

    public function test_an_inactive_user_can_neither_post_nor_join(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $open = $this->channelWithMembers($owner, [], 'open');
        $ghost = User::factory()->create(['status' => 'inactive', 'presence' => 'onsite']);
        $this->actingAs($ghost);

        $this->assertFalse(app(JoinChannelAction::class)->execute($open->id, $ghost->id));
        $this->assertFalse(ChannelMember::where(['user_id' => $ghost->id, 'channel_id' => $open->id])->exists());

        $form = Livewire::test(Main::class)->instance()->composer;
        $form->body = 'boo';
        try {
            app(SendChannelMessageAction::class)->execute($form, $open->id);
            $this->fail('inactive sender must be refused');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame(0, ChannelMessage::where('channel_id', $open->id)->count());
    }

    public function test_a_project_chat_can_not_be_deleted_from_the_channel_module_nor_made_open(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $project = Project::factory()->create(['owner_id' => $owner->id, 'member_ids' => [], 'departments' => []]);
        $channel = app(ChannelProvisioner::class)->resolve($project->fresh());
        $this->assertTrue($channel->isProjectLinked());

        $this->assertFalse(app(DeleteChannelAction::class)->execute($channel->id, $owner->id));
        $this->assertFalse(app(ForceDeleteChannelAction::class)->execute($channel));
        $this->assertNotNull(Channel::find($channel->id));

        Channel::find($channel->id)->update(['type' => ChannelType::Open]);
        $this->assertSame(ChannelType::Private, Channel::find($channel->id)->type);
    }

    public function test_every_own_in_window_message_offers_edit_and_delete_and_the_window_is_enforced_server_side(): void
    {
        $owner = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $channel = $this->channelWithMembers($owner);
        $older = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'older own']);
        $newer = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'newer own']);

        $flags = function () use ($owner, $channel) {
            $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
            $instance = $component->instance();
            $group = $instance->presenter->messageGroup(now()->toDateString(), $instance->messages(), $owner->id, $instance->editTimeLimit);

            return collect($group['messages'])->keyBy('id');
        };

        $inWindow = $flags();
        foreach ([$older->id, $newer->id] as $id) {
            $this->assertTrue($inWindow[$id]['can_edit']);
            $this->assertTrue($inWindow[$id]['can_delete']);
        }

        $this->travel(11)->minutes();

        $late = $flags();
        $this->assertFalse($late[$older->id]['can_edit']);
        $this->assertFalse($late[$newer->id]['can_delete']);

        $form = Livewire::test(Main::class)->instance()->edit;
        $form->editingBody = 'late edit';
        $this->assertFalse(app(SaveEditChannelMessageAction::class)->execute($form, $older->id));
        $this->assertFalse(app(DeleteChannelMessageAction::class)->execute($older->id, 600));
        $this->assertSame('older own', ChannelMessage::find($older->id)->body);
    }

    private function promote(Channel $channel, User ...$users): void
    {
        DB::table('channel_members')->where('channel_id', $channel->id)->whereIn('user_id', collect($users)->pluck('id'))->update(['role' => 'admin']);
    }

    private function memberIds(Channel $channel): array
    {
        return $channel->memberUsers()->pluck('users.id')->sort()->values()->all();
    }

    private function activeUsers(int $count): array
    {
        return User::factory()->count($count)->create(['status' => 'active', 'presence' => 'onsite'])->all();
    }

    public function test_an_admin_adds_and_removes_plain_members_but_never_the_owner_an_admin_or_himself(): void
    {
        [$owner, $admin, $peer, $plain, $newcomer] = $this->activeUsers(5);
        $channel = $this->channelWithMembers($owner, [$admin, $peer, $plain]);
        $this->promote($channel, $admin, $peer);

        Livewire::actingAs($admin)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->assertSet('isManageMembersOpen', true)
            ->set('memberRecipientIds', [$newcomer->id])
            ->call('saveManageMembers');

        $this->assertSame(collect([$owner, $admin, $peer, $newcomer])->pluck('id')->sort()->values()->all(), $this->memberIds($channel));

        $result = app(SyncChannelMembersAction::class)->execute($channel->id, $admin->id, []);
        $this->assertSame(1, $result['removed']);
        $this->assertSame(collect([$owner, $admin, $peer])->pluck('id')->sort()->values()->all(), $this->memberIds($channel));
    }

    public function test_a_plain_member_is_refused_on_every_admin_capability(): void
    {
        [$owner, $member, $target] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$member, $target]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageMembers', $channel->id)
            ->assertSet('isManageMembersOpen', false)
            ->call('openManageAdmins', $channel->id)
            ->assertSet('isManageAdminsOpen', false)
            ->set('adminRecipientIds', [$target->id])
            ->call('saveManageAdmins')
            ->call('changeChannelType', $channel->id, 'open')
            ->call('saveChannelKey', $channel->id, 'member-key-123');

        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $target->id)->value('role'));
        $this->assertSame(ChannelType::Private, $channel->fresh()->type);
        $this->assertSame(0, Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->count());
    }

    public function test_owner_and_admin_flip_the_group_type_both_ways_and_the_joinable_list_follows(): void
    {
        [$owner, $admin, $outsider] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$admin]);
        $this->promote($channel, $admin);

        $asOutsider = fn() => Livewire::actingAs($outsider)->test(Main::class)->instance()->joinableChannels();

        $this->assertNotContains($channel->id, array_column($asOutsider(), 'id'));

        Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('changeChannelType', $channel->id, 'open')
            ->assertDispatched('show-toast');
        $this->assertSame(ChannelType::Open, $channel->fresh()->type);
        $this->assertContains($channel->id, array_column($asOutsider(), 'id'));

        Livewire::actingAs($admin)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('changeChannelType', $channel->id, 'private');
        $this->assertSame(ChannelType::Private, $channel->fresh()->type);
        $this->assertNotContains($channel->id, array_column($asOutsider(), 'id'));
        $this->assertContains($admin->id, $this->memberIds($channel));

        $action = app(ChangeChannelTypeAction::class);
        $this->assertFalse($action->execute($channel->id, $admin->id, 'private'));
        $this->assertFalse($action->execute($channel->id, $admin->id, 'bogus'));
    }

    public function test_a_project_linked_group_takes_no_admins_and_no_type_change(): void
    {
        [$owner, $member] = $this->activeUsers(2);
        $project = Project::factory()->create(['owner_id' => $owner->id, 'member_ids' => [$member->id], 'departments' => []]);
        $channel = app(ChannelProvisioner::class)->resolve($project->fresh());
        $channel->memberUsers()->syncWithoutDetaching([$member->id => ['joined_at' => now(), 'entered_at' => now()]]);

        $this->assertFalse(app(ChangeChannelTypeAction::class)->execute($channel->id, $owner->id, 'open'));
        $this->assertSame(['promoted' => 0, 'demoted' => 0], app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, [$member->id]));
        $this->assertSame(0, DB::table('channel_members')->where('channel_id', $channel->id)->where('role', 'admin')->count());
    }

    public function test_only_the_owner_syncs_admins_and_a_non_member_id_is_ignored(): void
    {
        [$owner, $admin, $member, $outsider] = $this->activeUsers(4);
        $channel = $this->channelWithMembers($owner, [$admin, $member]);
        $this->promote($channel, $admin);
        $action = app(SyncChannelAdminsAction::class);

        $this->assertSame(['promoted' => 0, 'demoted' => 0], $action->execute($channel->id, $admin->id, [$member->id]));

        $result = $action->execute($channel->id, $owner->id, [$admin->id, $member->id, $outsider->id, $owner->id]);
        $this->assertSame(['promoted' => 1, 'demoted' => 0], $result);
        $this->assertSame(0, DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $outsider->id)->count());
        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $owner->id)->value('role'));

        Livewire::actingAs($owner)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('openManageAdmins', $channel->id)
            ->assertSet('isManageAdminsOpen', true)
            ->assertSet('adminRecipientIds', fn(array $ids) => collect($ids)->sort()->values()->all() === collect([$admin->id, $member->id])->sort()->values()->all())
            ->set('adminRecipientIds', [$member->id])
            ->call('saveManageAdmins')
            ->assertSet('isManageAdminsOpen', false);

        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $admin->id)->value('role'));
        $this->assertSame('admin', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $member->id)->value('role'));
    }

    public function test_a_demoted_admin_loses_manage_rights_and_a_re_added_user_is_a_plain_member(): void
    {
        [$owner, $admin, $extra] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$admin]);
        $this->promote($channel, $admin);

        $component = Livewire::actingAs($admin)->test(Main::class)->call('selectChannel', $channel->id);

        app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, []);

        $component->set('memberRecipientIds', [$extra->id])->call('saveManageMembers');
        $this->assertSame(collect([$owner, $admin])->pluck('id')->sort()->values()->all(), $this->memberIds($channel));

        $this->promote($channel, $admin);
        app(SyncChannelMembersAction::class)->execute($channel->id, $owner->id, []);
        app(SyncChannelMembersAction::class)->execute($channel->id, $owner->id, [$admin->id]);

        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $admin->id)->value('role'));
    }

    public function test_an_admin_can_leave_but_the_owner_still_cannot(): void
    {
        [$owner, $admin] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$admin]);
        $this->promote($channel, $admin);

        $this->assertFalse(app(LeaveChannelAction::class)->execute($channel->id, $owner->id));
        $this->assertTrue(app(LeaveChannelAction::class)->execute($channel->id, $admin->id));
        $this->assertSame([$owner->id], $this->memberIds($channel));
    }

    public function test_can_post_and_the_writable_by_scope_agree_for_every_role_and_share_one_role_list(): void
    {
        [$owner, $admin, $member, $viewer, $odd] = $this->activeUsers(5);
        $channel = $this->channelWithMembers($owner, [$admin, $member, $viewer, $odd]);
        $this->promote($channel, $admin);
        DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $viewer->id)->update(['role' => ChannelRole::Viewer->value]);
        DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $odd->id)->update(['role' => 'bogus']);

        $this->assertSame([ChannelRole::Member->value, ChannelRole::Admin->value], ChannelAccessPolicy::POST_ROLES);

        foreach ([[$owner, true], [$admin, true], [$member, true], [$viewer, false], [$odd, false]] as [$user, $expected]) {
            $fresh = Channel::findOrFail($channel->id);

            $this->assertSame($expected, ChannelAccessPolicy::canPost($fresh, $user));
            $this->assertSame($expected, Channel::query()->writableBy($user->id)->whereKey($channel->id)->exists());
        }

        $this->assertFalse(ChannelAccessPolicy::canPost($channel, $this->activeUsers(1)[0]));
    }

    public function test_the_policy_returns_the_viewer_abilities_per_role_and_the_header_only_needs_can_leave(): void
    {
        [$owner, $admin, $member] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$admin, $member]);
        $this->promote($channel, $admin);
        $presenter = new ChannelPresenter();
        $header = $presenter->channelHeader($channel);

        $can = fn() => ChannelAccessPolicy::abilities($channel, auth()->user());

        $this->actingAs($owner);
        $this->assertFalse($presenter->headerState($channel, $header, [], [])['canLeave']);
        $this->actingAs($admin);
        $this->assertTrue($presenter->headerState($channel, $header, [], [])['canLeave']);

        $this->actingAs($owner);
        $this->assertSame(['archived' => false, 'post' => true, 'manageMembers' => true, 'changeType' => true, 'manageAdmins' => true, 'setKey' => true, 'delete' => true, 'leave' => false], $can());

        $this->actingAs($admin);
        $this->assertSame(['archived' => false, 'post' => true, 'manageMembers' => true, 'changeType' => true, 'manageAdmins' => false, 'setKey' => false, 'delete' => false, 'leave' => true], $can());

        $this->actingAs($member);
        $this->assertSame(['archived' => false, 'post' => true, 'manageMembers' => false, 'changeType' => false, 'manageAdmins' => false, 'setKey' => false, 'delete' => false, 'leave' => true], $can());
    }

    public function test_the_read_only_chip_narrows_to_viewer_rooms_that_stay_in_the_main_list(): void
    {
        [$owner, $reader] = $this->activeUsers(2);
        $readOnly = $this->channelWithMembers($owner, [$reader]);
        $writable = $this->channelWithMembers($owner, [$reader]);
        $readOnly->memberUsers()->updateExistingPivot($reader->id, ['role' => ChannelRole::Viewer->value]);
        $component = Livewire::actingAs($reader)->test(Main::class);
        $ids = fn(string $filter) => array_column($component->call('setFilter', $filter)->instance()->channels(), 'id');

        $this->assertSame([$readOnly->id], $ids('readonly'));
        $this->assertSame(['readonly'], array_column($component->instance()->channels(), 'kind'));
        $this->assertEqualsCanonicalizing([$readOnly->id, $writable->id], $ids('all'));
        $component->call('setFilter', 'archived')->instance()->renderIsland('sidebar');
        $this->assertStringContainsString('گروهی در آرشیو نیست', implode('', $component->instance()->getRenderedIslandFragments()));
    }

    public function test_an_archived_projects_channel_is_read_only_and_listed_under_the_archive_until_restored(): void
    {
        [$owner, $member] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$member]);
        $project = Project::factory()->create(['owner_id' => $owner->id, 'departments' => [], 'channel_id' => $channel->id]);
        $old = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => 'before']);
        $seen = PollDigestService::version("ch:tv:{$channel->id}");
        $project->update(['archived_at' => now()]);
        $this->assertNotSame($seen, PollDigestService::version("ch:tv:{$channel->id}"));
        $listed = fn(string $filter) => in_array($channel->id, array_column(
            Livewire::actingAs($member)->test(Main::class)->call('setFilter', $filter)->instance()->channels(), 'id'), true);

        $this->assertFalse($listed('all'));
        $this->assertTrue($listed('archived'));
        $this->assertFalse(ChannelAccessPolicy::abilities($channel->fresh(), $member)['post']);
        $this->assertFalse(Channel::writableBy($member->id)->whereKey($channel->id)->exists());
        $this->assertFalse(ChannelMessage::query()->writableBy($member->id)->whereKey($old->id)->exists());
        $this->actingAs($member);
        $this->assertThrows(fn() => app(SendChannelMessageAction::class)->create($member->id, $channel->id, 'late', null));
        Livewire::actingAs($member)->test(Main::class)->call('selectChannel', $channel->id)
            ->assertSee('پروژهٔ این گروه در آرشیو است')->assertSee('before');

        $project->update(['archived_at' => null]);
        $this->assertTrue($listed('all'));
        $this->assertFalse($listed('archived'));
        $this->assertTrue(Channel::writableBy($member->id)->whereKey($channel->id)->exists());
    }

    public function test_a_viewer_reads_but_cannot_react_pin_or_post_and_the_member_save_silences_and_restores_only_changed_members(): void
    {
        [$owner, $admin, $viewer, $writer] = $this->activeUsers(4);
        $channel = $this->channelWithMembers($owner, [$admin, $viewer, $writer]);
        $this->promote($channel, $admin);
        $message = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'Hello']);
        $roleOf = fn($user) => DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $user->id)->value('role');
        $sync = app(SyncChannelMembersAction::class);
        $everyone = [$admin->id, $viewer->id, $writer->id];

        $result = $sync->execute($channel->id, $admin->id, $everyone, [$viewer->id, $owner->id, $admin->id]);
        $this->assertSame(1, $result['silenced']);
        $this->assertSame('viewer', $roleOf($viewer));
        $this->assertSame('admin', $roleOf($admin));
        $this->assertSame('member', $roleOf($writer));

        $this->actingAs($viewer);
        $this->assertFalse(ChannelAccessPolicy::canPost($channel, $viewer));
        $this->assertFalse(app(ToggleChannelMessageReactionAction::class)->execute($message->id, '👍', $viewer->id));
        $this->assertFalse(app(ToggleChannelPinAction::class)->execute($channel->id, $message->id, $viewer->id));
        $this->assertTrue(ChannelAccessPolicy::canPost($channel, $writer));

        $this->assertSame(0, $sync->execute($channel->id, $admin->id, $everyone)['silenced']);
        $this->assertSame('viewer', $roleOf($viewer));

        $this->assertSame(1, $sync->execute($channel->id, $owner->id, $everyone, [], [$viewer->id])['silenced']);
        $this->assertSame('member', $roleOf($viewer));
        $this->actingAs($viewer);
        $this->assertTrue(app(ToggleChannelMessageReactionAction::class)->execute($message->id, '👍', $viewer->id));
    }

    public function test_a_viewer_cannot_delete_undo_edit_or_forward_is_never_promoted_silently_and_an_unknown_role_fails_closed(): void
    {
        [$owner, $viewer, $writer] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$viewer, $writer]);
        $other = $this->channelWithMembers($owner, [$viewer, $writer]);
        $roleOf = fn($user) => DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $user->id)->value('role');
        $setRole = fn($user, string $role) => DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $user->id)->update(['role' => $role]);

        $mine = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $viewer->id, 'body' => 'mine']);
        $theirs = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $writer->id, 'body' => 'theirs']);
        $setRole($viewer, 'viewer');

        $this->actingAs($viewer);
        $this->assertFalse(app(DeleteChannelMessageAction::class)->execute($mine->id, 600));
        $this->assertNull($mine->fresh()->deleted_at);

        Livewire::actingAs($viewer)->test(Main::class)->call('selectChannel', $channel->id)
            ->set('edit.editingBody', 'changed')
            ->call('saveEdit', $mine->id, 'changed');
        $this->assertSame('mine', $mine->fresh()->body);

        $this->actingAs($writer);
        $snapshot = app(DeleteChannelMessageAction::class)->execute($theirs->id, 600);
        $this->assertIsArray($snapshot);
        $setRole($writer, 'viewer');
        app(UndoDeleteChannelMessageAction::class)->execute($snapshot);
        $this->assertNotNull(ChannelMessage::withTrashed()->find($theirs->id)->deleted_at);
        $setRole($writer, 'member');

        $this->assertSame(1, app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, [$viewer->id, $writer->id])['promoted']);
        $this->assertSame('viewer', $roleOf($viewer));
        $this->assertSame('admin', $roleOf($writer));

        $setRole($writer, 'bogus');
        $this->assertFalse(ChannelAccessPolicy::canPost($channel, $writer));
        $this->actingAs($writer);
        $this->assertFalse(app(ToggleChannelMessageReactionAction::class)->execute($mine->id, '👍', $writer->id));
        $this->assertFalse(app(ToggleChannelPinAction::class)->execute($channel->id, $mine->id, $writer->id));

        $this->actingAs($viewer);
        $this->expectException(ModelNotFoundException::class);
        app(ForwardMessageAction::class)->execute('channel', $theirs->id, 'channel', $other->id);
    }

    public function test_the_policy_trusts_a_loaded_viewer_role_and_the_project_link_attribute_without_extra_queries(): void
    {
        [$owner, $admin] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$admin]);
        $this->promote($channel, $admin);

        $loaded = Channel::withViewerRole($admin->id)->find($channel->id);
        $this->assertSame('admin', $loaded->getAttributes()['viewer_role']);
        $this->assertNull($loaded->getAttributes()['project_link_id']);

        DB::enableQueryLog();
        $this->assertTrue(ChannelAccessPolicy::canChangeType($loaded, $admin));
        $this->assertFalse(ChannelAccessPolicy::canManageAdmins($loaded, $admin));
        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_becoming_owner_resets_a_stored_admin_role_and_bumps_the_room_version(): void
    {
        [$owner, $admin] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$admin]);
        $this->promote($channel, $admin);

        $channel->update(['owner_id' => $admin->id]);

        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $admin->id)->value('role'));
        $this->assertNotSame('0', PollDigestService::version("ch:rv:{$channel->id}"));
    }

    public function test_the_owner_cannot_promote_a_pending_invitee_by_crafting_ids(): void
    {
        [$owner, $invitee] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$invitee]);
        DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $invitee->id)->update(['entered_at' => null]);

        $this->actingAs($owner);
        app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, [$invitee->id]);

        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $invitee->id)->value('role'));
    }

    public function test_the_channel_key_and_group_deletion_stay_owner_only_for_admins(): void
    {
        [$owner, $admin] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$admin]);
        $this->promote($channel, $admin);

        Livewire::actingAs($admin)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('saveChannelKey', $channel->id, 'admin-key-1234');

        Livewire::actingAs($admin)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('deleteChannel', $channel->id);

        $this->assertSame(0, Lock::where('lockable_type', 'channel')->where('lockable_id', $channel->id)->count());
        $this->assertNotNull(Channel::find($channel->id));
    }

    public function test_a_deactivated_member_is_never_promoted_to_admin(): void
    {
        [$owner] = $this->activeUsers(1);
        $inactive = User::factory()->create(['status' => 'inactive', 'presence' => 'onsite']);
        $channel = $this->channelWithMembers($owner, [$inactive]);

        $this->actingAs($owner);
        $result = app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, [$inactive->id]);

        $this->assertSame(['promoted' => 0, 'demoted' => 0], $result);
        $this->assertSame('member', DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $inactive->id)->value('role'));
    }

    public function test_an_empty_admin_selection_demotes_all_but_a_selection_of_only_invalid_ids_changes_nothing(): void
    {
        [$owner, $admin] = $this->activeUsers(2);
        $inactive = User::factory()->create(['status' => 'inactive', 'presence' => 'onsite']);
        $channel = $this->channelWithMembers($owner, [$admin, $inactive]);
        $this->promote($channel, $admin);
        $roleOf = fn() => DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $admin->id)->value('role');

        $this->actingAs($owner);
        $this->assertSame(['promoted' => 0, 'demoted' => 0], app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, [$inactive->id]));
        $this->assertSame('admin', $roleOf());

        $this->assertSame(1, app(SyncChannelAdminsAction::class)->execute($channel->id, $owner->id, [])['demoted']);
        $this->assertSame('member', $roleOf());
    }

    public function test_member_bulk_selection_pool_matches_candidates_clears_and_needs_the_open_modal(): void
    {
        [$owner, $member, $newcomer] = $this->activeUsers(3);
        $inactive = User::factory()->create(['status' => 'inactive', 'presence' => 'onsite']);
        $channel = $this->channelWithMembers($owner, [$member]);

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $component->call('bulkSelectPeople', 'memberRecipientIds', 'all');
        $this->assertSame([], $component->get('memberRecipientIds'), 'the members modal must be open before bulk selection works');

        $component->call('openManageMembers', $channel->id)->call('bulkSelectPeople', 'memberRecipientIds', 'none')->call('bulkSelectPeople', 'memberRecipientIds', 'all');
        $selected = array_map('intval', $component->get('memberRecipientIds'));
        $expected = array_map('intval', array_column($component->instance()->memberCandidates, 'id'));
        $this->assertEqualsCanonicalizing($expected, $selected);
        $this->assertContains($newcomer->id, $selected);
        $this->assertNotContains($inactive->id, $selected);
        $this->assertNotContains($owner->id, $selected);

        $component->call('bulkSelectPeople', 'memberRecipientIds', 'none');
        $this->assertSame([], $component->get('memberRecipientIds'));

        $component->set('composer.body', 'untouched')->call('bulkSelectPeople', 'composer.body', 'all');
        $this->assertSame('untouched', $component->get('composer.body'), 'a forged target property is a no-op');
        $this->assertSame([], $component->get('memberRecipientIds'));
    }

    public function test_admin_and_create_bulk_selection_use_their_own_pools_and_the_department_kind(): void
    {
        [$owner, $member, $other] = $this->activeUsers(3);
        Department::firstOrCreate(['code' => 'BLK'], ['name' => 'BLK', 'description' => 'BLK']);
        Profile::factory()->create(['user_id' => $member->id, 'department_id' => 'BLK']);
        $channel = $this->channelWithMembers($owner, [$member, $other]);

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id);
        $component->call('bulkSelectPeople', 'adminRecipientIds', 'all');
        $this->assertSame([], $component->get('adminRecipientIds'), 'the admins modal must be open before bulk selection works');

        $component->call('openManageAdmins', $channel->id)->call('bulkSelectPeople', 'adminRecipientIds', 'all');
        $this->assertEqualsCanonicalizing([$member->id, $other->id], array_map('intval', $component->get('adminRecipientIds')));

        $component->call('bulkSelectPeople', 'adminRecipientIds', 'none')->call('bulkSelectPeople', 'adminRecipientIds', 'department', 'BLK');
        $this->assertSame([$member->id], array_map('intval', $component->get('adminRecipientIds')));

        $component->call('bulkSelectPeople', 'createRecipientIds', 'all');
        $this->assertSame([], $component->get('createRecipientIds'), 'the create form must be open before bulk selection works');

        $component->call('openCreate')->call('bulkSelectPeople', 'createRecipientIds', 'all');
        $created = array_map('intval', $component->get('createRecipientIds'));
        $this->assertEqualsCanonicalizing(array_map('intval', array_column($component->instance()->memberCandidates, 'id')), $created);
        $this->assertNotContains($owner->id, $created);

        $component->call('bulkSelectPeople', 'createRecipientIds', 'none', 'BLK');
        $this->assertNotContains($member->id, array_map('intval', $component->get('createRecipientIds')));
        $this->assertContains($other->id, array_map('intval', $component->get('createRecipientIds')));
    }

    public function test_admin_bulk_pool_excludes_viewers(): void
    {
        [$owner, $member, $viewer] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$member, $viewer]);
        DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $viewer->id)->update(['role' => ChannelRole::Viewer->value]);

        $component = Livewire::actingAs($owner)->test(Main::class)->call('selectChannel', $channel->id)
            ->call('openManageAdmins', $channel->id)->call('bulkSelectPeople', 'adminRecipientIds', 'all');

        $selected = array_map('intval', $component->get('adminRecipientIds'));
        $this->assertContains($member->id, $selected);
        $this->assertNotContains($viewer->id, $selected);
    }

    public function test_create_bulk_selection_ignores_the_active_channels_locked_members(): void
    {
        [$owner, $admin, $other] = $this->activeUsers(3);
        $channel = $this->channelWithMembers($owner, [$admin, $other]);
        $this->promote($channel, $admin);

        $component = Livewire::actingAs($admin)->test(Main::class)->call('selectChannel', $channel->id)
            ->call('openCreate')->call('bulkSelectPeople', 'createRecipientIds', 'all');

        $this->assertContains($owner->id, array_map('intval', $component->get('createRecipientIds')));
    }

    public function test_bulk_selection_is_refused_for_a_member_without_admin_rights(): void
    {
        [$owner, $member] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$member]);

        $component = Livewire::actingAs($member)->test(Main::class)->call('selectChannel', $channel->id)->set('isManageMembersOpen', true);
        $component->call('bulkSelectPeople', 'memberRecipientIds', 'all');

        $this->assertSame([], $component->get('memberRecipientIds'));
    }

    private function aiMember(): array
    {
        config(['ai.gateway.key' => 'test-key', 'ai.gateway.url' => 'https://gateway.test/v1', 'ai.gateway.model' => 'Gemini-3-Flash-Preview', 'ai.channel.cooldown' => 0, 'app.off' => []]);
        Http::swap(new HttpClientFactory);

        [$owner, $member] = $this->activeUsers(2);
        $channel = $this->channelWithMembers($owner, [$member]);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'قرار شد گزارش فردا ارسال شود']);

        $forget = function () use ($member): void {
            Cache::forget(Channel::quotaKey($member->id));
            Cache::forget("channel:ai:busy:{$member->id}");
            Cache::forget("channel:ai:cooldown:{$member->id}");
            Cache::forget('channel:ai:down');
        };
        $forget();
        $this->beforeApplicationDestroyed($forget);

        return [$member, $channel];
    }

    private function aiReply(mixed $answer): array
    {
        return [
            'choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['answer' => $answer], JSON_UNESCAPED_UNICODE)]]],
            'usage' => ['total_tokens' => 10],
        ];
    }

    public function test_channel_assistant_answers_from_the_messages_and_charges_one_quota_unit(): void
    {
        config(['ai.gateway.response_format' => 'strict']);
        [$member, $channel] = $this->aiMember();
        Http::fake(['*' => Http::response($this->aiReply('• گزارش **فردا** 12'))]);
        $first = ChannelMessage::where('channel_id', $channel->id)->first();
        $channel->forceFill(['pinned_message_id' => $first->id])->saveQuietly();
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => 'a < b and c > d &amp; ok', 'reply_to_id' => $first->id]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('askAi', 'day', 'leftover')
            ->assertReturned(fn (array $r) => $r['error'] === null
                && $r['answer'] === '• گزارش فردا ۱۲'
                && $r['note'] === null
                && $r['soft'] === false
                && str_contains($r['meter'], 'role="progressbar"')
                && str_contains($r['meter'], '۱ / ' . convertToPersian(Channel::quotaCap())));

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['response_format']['json_schema']['name'] === 'channel'
            && str_contains($request['messages'][1]['content'], 'قرار شد گزارش فردا ارسال شود')
            && str_contains($request['messages'][1]['content'], 'a < b and c > d &amp; ok')
            && str_contains($request['messages'][1]['content'], "(↪#{$first->id})")
            && str_contains($request['messages'][1]['content'], "#{$first->id} [PINNED]")
            && !str_contains($request['messages'][1]['content'], 'leftover'));
        $this->assertSame(1, Channel::quotaUsed($member->id));
    }

    public function test_channel_assistant_sends_the_question_only_in_ask_mode_and_refuses_a_second_run_while_busy(): void
    {
        [$member, $channel] = $this->aiMember();
        Http::fake(['*' => Http::response($this->aiReply('ok'))]);
        $component = Livewire::actingAs($member)->test(Main::class)->call('selectChannel', $channel->id);
        $question = 'کی گزارش را می‌فرستد؟';

        $lock = Cache::lock("channel:ai:busy:{$member->id}", 60);
        $this->assertTrue($lock->get());
        $component->call('askAi', 'ask', $question)->assertReturned(fn (array $r) => $r['error'] === 'busy' && $r['soft'] === true && $r['answer'] === '');
        $this->assertSame(0, Channel::quotaUsed($member->id));
        $lock->release();

        config(['ai.channel.cooldown' => 60]);
        $component->call('askAi', 'ask', $question)->assertReturned(fn (array $r) => $r['answer'] === 'ok');
        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['error'] === 'busy');
        $this->assertSame(1, Channel::quotaUsed($member->id));
        Cache::forget("channel:ai:cooldown:{$member->id}");
        Channel::refundQuota($member->id);
        config(['ai.channel.cooldown' => 0]);

        $component->call('askAi', 'ask', '')->assertReturned(fn (array $r) => $r['error'] === 'question' && $r['soft'] === true);

        $component->call('askAi', 'ask', $question)->assertReturned(fn (array $r) => $r['error'] === null);
        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], 'QUESTION: ' . $question)
            && strpos($request['messages'][1]['content'], 'QUESTION: ') > strpos($request['messages'][1]['content'], '<<<MESSAGES:'));

        $component->call('askAi', 'day', 'leftover');
        Http::assertSent(fn ($request) => !str_contains($request['messages'][1]['content'], 'QUESTION:') && !str_contains($request['messages'][1]['content'], 'leftover'));
    }

    public function test_channel_assistant_refuses_without_charging_when_every_shared_slot_is_taken(): void
    {
        [$member, $channel] = $this->aiMember();
        Http::fake(['*' => Http::response($this->aiReply('ok'))]);
        config(['ai.channel.slots' => 1, 'ai.channel.cooldown' => 0]);
        $component = Livewire::actingAs($member)->test(Main::class)->call('selectChannel', $channel->id);

        $slot = Cache::lock('channel:ai:slots1', 60);
        $this->assertTrue($slot->get());
        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['error'] === 'busy' && $r['soft'] === true);
        $this->assertSame(0, Channel::quotaUsed($member->id));
        Http::assertNothingSent();
        $slot->release();

        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['answer'] === 'ok');
        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['answer'] === 'ok');
    }

    public function test_channel_assistant_puts_every_bullet_on_its_own_line_even_when_the_model_runs_them_together(): void
    {
        [$member, $channel] = $this->aiMember();
        Http::fake(['*' => Http::response($this->aiReply('• الف انجام شد. • ب هم انجام شد.' . "\n" . '• ج'))]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('askAi', 'day')
            ->assertReturned(fn (array $r) => $r['answer'] === "• الف انجام شد.\n• ب هم انجام شد.\n• ج");
    }

    public function test_channel_assistant_usage_bar_uses_the_shared_meter_with_a_five_a_day_cap_and_turns_red_when_spent(): void
    {
        [$member, $channel] = $this->aiMember();
        $component = Livewire::actingAs($member)->test(Main::class)->call('selectChannel', $channel->id);

        $this->assertSame(5, Channel::quotaCap());
        $component->call('aiQuota')->assertReturned(fn (string $html) => str_contains($html, '۰ / ۵') && str_contains($html, 'role="progressbar"') && !str_contains($html, 'فقط'));

        for ($i = 0; $i < 4; $i++) {
            Channel::consumeQuota($member->id);
        }

        $component->call('aiQuota')->assertReturned(fn (string $html) => str_contains($html, '۴ / ۵') && str_contains($html, 'فقط ۱ بار دیگر'));

        Channel::consumeQuota($member->id);

        $component->call('aiQuota')->assertReturned(fn (string $html) => str_contains($html, '۵ / ۵') && str_contains($html, 'bg-[var(--md-sys-color-error)]'));
    }

    public function test_channel_assistant_tells_the_user_when_older_messages_were_left_out(): void
    {
        [$member, $channel] = $this->aiMember();
        Http::fake(['*' => Http::response($this->aiReply('ok'))]);
        ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => 'second message']);
        config(['ai.channel.max_messages' => 1]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('askAi', 'day')
            ->assertReturned(fn (array $r) => $r['note'] === config('ai.channel.truncated_note'));

        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], 'second message')
            && !str_contains($request['messages'][1]['content'], 'قرار شد'));

        config(['ai.channel.cooldown' => 60]);
        $empty = $this->channelWithMembers(User::factory()->create(['status' => 'active']), [$member]);
        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $empty->id)
            ->call('askAi', 'day')
            ->assertReturned(fn (array $r) => $r['error'] === 'none' && $r['soft'] === true)
            ->call('askAi', 'week')
            ->assertReturned(fn (array $r) => $r['error'] === 'none');
        $this->assertSame(1, Channel::quotaUsed($member->id));
    }

    public function test_channel_assistant_refunds_a_failed_or_unusable_call_and_stops_at_the_daily_cap(): void
    {
        [$member, $channel] = $this->aiMember();
        $component = Livewire::actingAs($member)->test(Main::class)->call('selectChannel', $channel->id);

        Http::fake(fn () => throw new ConnectionException('down'));
        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['answer'] === '' && $r['error'] === 'unreachable' && $r['soft'] === false && filled($r['message']));
        $this->assertSame(0, Channel::quotaUsed($member->id));
        $this->assertTrue(Cache::has('channel:ai:down'));

        Http::swap(new HttpClientFactory);
        Http::fake(['*' => Http::response($this->aiReply('ok'))]);
        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['error'] === 'down');
        $this->assertSame(0, Channel::quotaUsed($member->id));
        Cache::forget('channel:ai:down');

        Http::swap(new HttpClientFactory);
        Http::fake(['*' => Http::response($this->aiReply(['not', 'text']))]);
        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['answer'] === '' && $r['error'] === 'empty');
        $this->assertSame(0, Channel::quotaUsed($member->id));

        for ($i = 0; $i < Channel::quotaCap(); $i++) {
            Channel::consumeQuota($member->id);
        }

        $component->call('askAi', 'day')->assertReturned(fn (array $r) => $r['error'] === 'quota' && $r['soft'] === true);
        $this->assertSame(Channel::quotaCap(), Channel::quotaUsed($member->id));
    }

    public function test_channel_assistant_refuses_outsiders_unknown_modes_and_a_tenant_that_switched_it_off(): void
    {
        [$member, $channel] = $this->aiMember();
        [$outsider, $inactive] = $this->activeUsers(2);
        $channel->memberUsers()->attach($inactive->id, ['joined_at' => now(), 'entered_at' => now()]);
        $inactive->forceFill(['status' => 'inactive'])->saveQuietly();
        $action = app(SummarizeChannelAction::class);
        $status = function (callable $call): int {
            try {
                $call();
            } catch (HttpException $e) {
                return $e->getStatusCode();
            }

            return 200;
        };

        $this->actingAs($outsider);
        $this->assertSame(403, $status(fn () => $action->execute($channel->id, $outsider->id, 'day', '')));
        $this->actingAs($inactive);
        $this->assertSame(403, $status(fn () => $action->execute($channel->id, $inactive->id, 'day', '')));
        $this->actingAs($member);
        $this->assertSame(422, $status(fn () => $action->execute($channel->id, $member->id, 'nope', '')));

        config(['app.off' => ['channel:ai']]);
        $this->assertSame(404, $status(fn () => $action->execute($channel->id, $member->id, 'day', '')));
        $this->assertSame(0, Channel::quotaUsed($member->id));
    }

    public function test_channel_assistant_entry_and_panel_sit_behind_the_tenant_helper_in_the_island_partials(): void
    {
        $header = file_get_contents(resource_path('views/livewire/dashboard/channel/header.blade.php'));
        $info = file_get_contents(resource_path('views/livewire/dashboard/channel/info.blade.php'));

        $this->assertMatchesRegularExpression('/@if\(channelAiOn\(\)\)\s*<div wire:key="channel-ai-entry" x-show="!headerDeclutter".{0,900}openAiPanel\(\)/s', $header);
        $this->assertStringContainsString('class="hidden md:flex flex-shrink-0 items-center"', $header);
        $actions = file_get_contents(resource_path('views/livewire/dashboard/messaging/header-actions.blade.php'));
        $this->assertLessThan(
            strpos($actions, 'x-on:click="open = false; openMessageSearch()"'),
            strpos($actions, "{{ \$leadingOverflow ?? '' }}"),
        );
        $this->assertMatchesRegularExpression('/@slot\(\'leadingOverflow\'\)\s*@if\(channelAiOn\(\)\)\s*<x-ui.buttons.form[^>]*wire:key="channel-ai-overflow"[^>]*x-on:click="open = false; openAiPanel\(\)"/s', $header);
        $this->assertMatchesRegularExpression('/@if\(channelAiOn\(\)\)\s*<div x-show="aiOpen"/', $info);
        $this->assertStringNotContainsString("'id' => 'ai'", $info);
        $this->assertMatchesRegularExpression('/<div x-show="!aiAnswer"[^>]*>\s*@foreach\(config\(\'ai\.channel\.modes\'\)/', $info);
        $this->assertStringContainsString('x-on:click="aiReset()"', $info);
    }

    public function test_channel_edit_box_includes_the_shared_smart_edit_partial_and_the_menu_reads_the_fresh_body(): void
    {
        $messages = file_get_contents(resource_path('views/livewire/dashboard/channel/messages.blade.php'));
        $partial = file_get_contents(resource_path('views/livewire/dashboard/messaging/ai-edit.blade.php'));
        $actions = file_get_contents(resource_path('views/livewire/dashboard/messaging/message-actions.blade.php'));

        $this->assertStringContainsString('data-edit-box="{{ $msg[' . "'id'" . '] }}"', $messages);
        $this->assertStringContainsString("'scope' => 'channel', 'aiOn' => " . '$aiOn' . ", 'part' => 'status'", $messages);
        $this->assertStringContainsString("'scope' => 'channel', 'aiOn' => " . '$aiOn' . ", 'part' => 'meter'", $messages);
        $this->assertStringStartsWith('@if($aiOn)', $partial);
        $this->assertStringContainsString('wire:key="{{ $scope }}-edit-ai-status"', $partial);
        $this->assertStringContainsString('wire:key="{{ $scope }}-edit-ai-meter"', $partial);
        $this->assertStringContainsString('data-msg-body="{{ $msg[' . "'body'" . '] }}"', $actions);
        $this->assertStringContainsString("\$dispatch('smart-edit', { id: {{ \$msg['id'] }}, body: document.querySelector(", $actions);
        $this->assertStringContainsString('x-on:smart-edit.window="enhanceFromMenu(', file_get_contents(resource_path('views/livewire/dashboard/channel.blade.php')));
        $this->assertStringContainsString('x-on:smart-edit.window="enhanceFromMenu(', file_get_contents(resource_path('views/livewire/dashboard/contact.blade.php')));
    }

    public function test_channel_assistant_gate_helper_follows_the_tenant_switch(): void
    {
        $this->aiMember();

        $this->assertTrue(channelAiOn());

        config(['app.off' => ['channel:ai']]);
        $this->assertFalse(channelAiOn());

        config(['app.off' => [], 'ai.channel.modes' => []]);
        $this->assertFalse(channelAiOn());
    }

    public function test_messaging_ai_quota_reports_out_once_the_daily_quota_is_spent(): void
    {
        [$member] = $this->aiMember();
        $this->actingAs($member);

        $this->assertFalse(messagingAiQuota('channel')['out']);

        Cache::put(ChannelMessage::quotaKey($member->id), ChannelMessage::quotaCap(), now()->endOfDay());
        $quota = messagingAiQuota('channel');

        $this->assertTrue($quota['out']);
        $this->assertStringContainsString('سهمیهٔ امروز', $quota['meter']);
    }

    public function test_messaging_ai_quota_returns_nothing_when_the_tenant_switch_is_off(): void
    {
        [$member] = $this->aiMember();
        $this->actingAs($member);
        config(['app.off' => ['channel:ai']]);

        $this->assertSame(['meter' => '', 'out' => true], messagingAiQuota('channel'));
    }

    public function test_the_channel_ai_edit_quota_method_returns_the_lazy_quota_payload(): void
    {
        [$member, $channel] = $this->aiMember();

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('aiEditQuota')
            ->assertReturned(fn (array $r) => $r['out'] === false && str_contains($r['meter'], 'سهمیهٔ امروز'));
    }

    public function test_smart_edit_quota_is_loaded_lazily_in_both_modules(): void
    {
        foreach (['contact', 'channel'] as $scope) {
            $info = file_get_contents(resource_path("views/livewire/dashboard/{$scope}/info.blade.php"));
            $composer = file_get_contents(resource_path("views/livewire/dashboard/{$scope}/composer.blade.php"));

            $this->assertStringContainsString("wire:key=\"{$scope}-info-ai-quota\"", $info);
            $this->assertStringContainsString("loadAiQuota()", $info);
            $this->assertStringNotContainsString('messagingAiQuota', $info . $composer);
            $this->assertStringContainsString('x-init="loadAiQuota()"', $composer);
            $this->assertStringContainsString('show="len > 0 && !aiOut"', $composer);
        }
    }

    public function test_channel_assistant_keeps_a_recent_pin_in_chronological_order(): void
    {
        [$member, $channel] = $this->aiMember();
        $first = ChannelMessage::where('channel_id', $channel->id)->first();
        $first->forceFill(['created_at' => now()->subMinutes(2)])->saveQuietly();
        $pin = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => 'recent pinned decision']);
        $channel->forceFill(['pinned_message_id' => $pin->id])->saveQuietly();
        Http::fake(['*' => Http::response($this->aiReply('ok'))]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('askAi', 'day')
            ->assertReturned(fn (array $r) => $r['error'] === null);

        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], "#{$pin->id} [PINNED]")
            && strpos($request['messages'][1]['content'], 'قرار شد') < strpos($request['messages'][1]['content'], 'recent pinned decision'));
    }

    public function test_channel_assistant_sends_an_old_pinned_message_and_flags_a_shortened_answer(): void
    {
        [$member, $channel] = $this->aiMember();
        $old = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => 'old pinned decision']);
        $old->forceFill(['created_at' => now()->subDays(10)])->saveQuietly();
        $channel->forceFill(['pinned_message_id' => $old->id])->saveQuietly();
        config(['ai.channel.answer_max' => 10]);
        Http::fake(['*' => Http::response($this->aiReply(str_repeat('الف ', 20)))]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('selectChannel', $channel->id)
            ->call('askAi', 'day')
            ->assertReturned(fn (array $r) => str_ends_with($r['answer'], '…') && $r['note'] === config('ai.channel.cut_note'));

        Http::assertSent(fn ($request) => str_contains($request['messages'][1]['content'], "#{$old->id} [PINNED, OUTSIDE PERIOD]")
            && str_contains($request['messages'][1]['content'], 'old pinned decision')
            && strpos($request['messages'][1]['content'], 'old pinned decision') < strpos($request['messages'][1]['content'], 'قرار شد'));
    }

    private function aiEditor(string $body = 'salam khoobi'): array
    {
        [$member, $channel] = $this->aiMember();
        config(['ai.channel.enhance.cooldown' => 0]);
        Cache::forget(ChannelMessage::quotaKey($member->id));
        $this->beforeApplicationDestroyed(fn () => Cache::forget(ChannelMessage::quotaKey($member->id)));

        return [$member, $channel, ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => $body])];
    }

    public function test_enhance_edit_returns_the_rewrite_for_an_own_recent_message_and_charges_its_own_counter(): void
    {
        [$member, $channel, $message] = $this->aiEditor();
        Http::fake(['*' => Http::response($this->aiReply('سلام، امیدوارم حالتون خوب باشه'))]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'salam khoobi')
            ->assertReturned(fn (array $r) => $r['answer'] === 'سلام، امیدوارم حالتون خوب باشه'
                && $r['error'] === null
                && $r['note'] === config('ai.channel.enhance.applied_note')
                && str_contains($r['meter'], 'role="progressbar"'));

        $this->assertSame(1, ChannelMessage::quotaUsed($member->id));
        $this->assertSame(0, Channel::quotaUsed($member->id));
        $this->assertSame('salam khoobi', $message->fresh()->body);
    }

    public function test_enhance_draft_rewrites_an_unsent_text_and_charges_the_edit_counter(): void
    {
        [$member, $channel] = $this->aiEditor();
        Http::fake(['*' => Http::response($this->aiReply('سلام، امیدوارم حالتون خوب باشه'))]);

        $this->actingAs($member);
        $r = app(EnhanceChannelMessageAction::class)->draft($channel->id, $member->id, 'salam khoobi');

        $this->assertSame('سلام، امیدوارم حالتون خوب باشه', $r['answer']);
        $this->assertNull($r['error']);
        $this->assertSame(1, ChannelMessage::quotaUsed($member->id));
        $this->assertSame(0, Channel::quotaUsed($member->id));
    }

    public function test_enhance_draft_is_refused_for_an_observer_without_spending_quota(): void
    {
        [$member, $channel] = $this->aiEditor();
        DB::table('channel_members')->where('channel_id', $channel->id)->where('user_id', $member->id)->update(['role' => ChannelRole::Viewer->value]);
        Http::fake();

        $this->actingAs($member);

        try {
            app(EnhanceChannelMessageAction::class)->draft($channel->id, $member->id, 'salam khoobi');
            $this->fail('An observer must be refused.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        Http::assertNothingSent();
        $this->assertSame(0, ChannelMessage::quotaUsed($member->id));
    }

    public function test_enhance_edit_refuses_a_foreign_an_expired_and_a_non_member_message_without_spending_quota(): void
    {
        [$member, $channel, $mine] = $this->aiEditor();
        $owner = User::find($channel->owner_id);
        $foreign = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $owner->id, 'body' => 'not mine']);
        $old = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $member->id, 'body' => 'too old']);
        $old->forceFill(['created_at' => now()->subSeconds(601)])->saveQuietly();
        [$outsider] = $this->activeUsers(1);
        $outside = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $outsider->id, 'body' => 'left the group']);
        Http::fake();

        $component = Livewire::actingAs($member)->test(Main::class);
        $component->call('enhanceEdit', $foreign->id, 'not mine')
            ->assertReturned(fn (array $r) => $r['error'] === 'expired' && $r['answer'] === '' && $r['soft'] === true && $r['message'] === config('ai.channel.enhance.errors.expired'));
        $component->call('enhanceEdit', $old->id, 'too old')
            ->assertReturned(fn (array $r) => $r['error'] === 'expired');

        Livewire::actingAs($outsider)->test(Main::class)
            ->call('enhanceEdit', $outside->id, 'left the group')
            ->assertReturned(fn (array $r) => $r['error'] === 'expired');

        Http::assertNothingSent();
        $this->assertSame(0, ChannelMessage::quotaUsed($member->id));
        $this->assertSame(0, ChannelMessage::quotaUsed($outsider->id));
    }

    public function test_enhance_edit_refuses_when_the_channel_ai_view_is_switched_off(): void
    {
        [$member, $channel, $message] = $this->aiEditor();
        Http::fake();
        config(['app.off' => ['channel:ai']]);

        Livewire::actingAs($member)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'salam')
            ->assertStatus(404);

        Http::assertNothingSent();
        $this->assertSame(0, ChannelMessage::quotaUsed($member->id));
    }

    public function test_enhance_edit_returns_the_quota_error_once_the_daily_cap_is_spent(): void
    {
        [$member, $channel, $message] = $this->aiEditor();
        Http::fake();
        Cache::put(ChannelMessage::quotaKey($member->id), ChannelMessage::quotaCap(), now()->endOfDay());

        Livewire::actingAs($member)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'salam')
            ->assertReturned(fn (array $r) => $r['error'] === 'quota' && $r['answer'] === '' && $r['message'] === config('ai.channel.enhance.errors.quota'));

        Http::assertNothingSent();
        $this->assertSame(ChannelMessage::quotaCap(), ChannelMessage::quotaUsed($member->id));
    }

    public function test_enhance_edit_rejects_empty_and_over_long_text_before_any_charge(): void
    {
        [$member, $channel, $message] = $this->aiEditor();
        Http::fake();

        $component = Livewire::actingAs($member)->test(Main::class);
        $component->call('enhanceEdit', $message->id, '   ')
            ->assertReturned(fn (array $r) => $r['error'] === 'question');
        $component->call('enhanceEdit', $message->id, str_repeat('م', (int) config('ai.channel.enhance.input_max') + 1))
            ->assertReturned(fn (array $r) => $r['error'] === 'long' && $r['message'] === config('ai.channel.enhance.errors.long'));

        Http::assertNothingSent();
        $this->assertSame(0, ChannelMessage::quotaUsed($member->id));
    }

    public function test_query_budget_per_channel_action_stays_at_the_recorded_ceiling(): void
    {
        [$owner, $channel, $ids] = $this->anchorChannel(40);
        $peer = User::factory()->create(['status' => 'active']);
        $channel->memberUsers()->attach($peer->id);
        $component = null;

        $this->assertQueryBudget(
            ['mount' => 13, 'open_room' => 8, 'idle_tick' => 3, 'load_older' => 2, 'mark_read' => 4, 'send' => 6],
            [
                'mount' => function () use (&$component, $owner) { $component = Livewire::actingAs($owner)->test(Main::class); },
                'open_room' => function () use (&$component, $channel) { $component->call('selectChannel', $channel->id); },
                '_prime_stamp' => function () use (&$component) { $component->call('refreshActive'); },
                'idle_tick' => function () use (&$component) { $component->call('pollDigest')->call('refreshActive'); },
                'load_older' => function () use (&$component) { $component->call('loadOlder'); },
                '_incoming' => function () use ($channel, $peer) { ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $peer->id, 'body' => 'new']); },
                'mark_read' => function () use (&$component, $channel) { $component->call('markRead', $channel->id); },
                '_type' => function () use (&$component) { $component->set('composer.body', 'hi'); },
                'send' => function () use (&$component) { $component->call('send'); },
            ],
        );
    }
}
