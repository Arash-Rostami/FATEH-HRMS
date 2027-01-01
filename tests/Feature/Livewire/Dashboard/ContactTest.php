<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Enums\PresenceStatus;
use App\Jobs\ReconcileNudgeJob;
use App\Livewire\Dashboard\Channel\Presentation\ChannelPresenter;
use App\Livewire\Dashboard\Contact\Actions\EnhanceMessageAction;
use App\Livewire\Dashboard\Contact\Actions\FetchContactsAction;
use App\Livewire\Dashboard\Contact\Actions\ForceDeleteMessageAction;
use App\Livewire\Dashboard\Contact\Actions\MarkMessagesAsReadAction;
use App\Livewire\Dashboard\Contact\Actions\SearchMessagesAction;
use App\Livewire\Dashboard\Contact\Actions\SendMessageAction;
use App\Livewire\Dashboard\Contact\Actions\ToggleMessagePinAction;
use App\Livewire\Dashboard\Contact\Actions\ToggleMessageReactionAction;
use App\Livewire\Dashboard\Contact\Main;
use App\Livewire\Dashboard\Contact\Presentation\ContactPresenter;
use App\Livewire\Dashboard\Messaging\Actions\ForwardMessageAction;
use App\Livewire\Dashboard\Tab\Actions\SendSmsAction;
use App\Models\Channel;
use App\Models\Message;
use App\Models\NotifyLog;
use App\Models\Profile;
use App\Models\ProfileDetail;
use App\Models\User;
use App\Services\Messaging\PollDigestService;
use App\Services\Notify\Channels\SmsChannel;
use Morilog\Jalali\Jalalian;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Async;
use Livewire\Attributes\Renderless;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\TestCase;

class ContactTest extends TestCase
{
    public function test_forward_preview_of_an_already_forwarded_message_hides_the_heading_and_old_note(): void
    {
        [$me, $peer] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
        $source = Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => "Old note\n\n" . ForwardMessageAction::HEADING . "\n\nOriginal request"]);

        Livewire::actingAs($me)->test(Main::class)
            ->call('openForward', $source->id)
            ->assertSet('forwardPreview.body', 'Original request');
    }

    public function test_forwarding_to_another_contact_keeps_the_current_draft_and_shows_the_destination_link(): void
    {
        [$me, $peer, $target] = User::factory()->count(3)->create(['status' => 'active', 'type' => 'employee'])->all();
        $source = Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'Forward this request']);

        $component = Livewire::actingAs($me)->test(Main::class)
            ->call('selectContact', $peer->id)
            ->set('composer.body', 'Unfinished reply')
            ->call('openForward', $source->id)
            ->assertSet('isForwardOpen', true)
            ->set('forwardDestinationId', $target->id)
            ->set('forwardNote', 'Please review')
            ->call('forwardMessage')
            ->assertHasNoErrors()
            ->assertDispatched('message-forwarded')
            ->assertSet('activeUserId', $peer->id)
            ->assertSet('composer.body', 'Unfinished reply')
            ->assertDontSee('مشاهدهٔ گفتگو');

        $forwarded = Message::where('sender_id', $me->id)->where('recipient_id', $target->id)->sole();
        $this->assertSame("Please review\n\n" . ForwardMessageAction::HEADING . "\n\nForward this request", $forwarded->body);
        $this->assertNull($forwarded->read_at);
        $component->assertSet('isForwardOpen', false)->assertDispatched('toast');

        $component->call('forwardMessage');
        $this->assertSame(1, Message::where('sender_id', $me->id)->where('recipient_id', $target->id)->count());
    }

    public function test_forwarding_into_a_switched_off_module_lists_nothing_and_is_refused(): void
    {
        [$me, $peer] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
        $source = Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'Request']);
        $channel = Channel::factory()->ownedBy($me)->create();
        config(['app.off' => ['channel']]);

        $component = Livewire::actingAs($me)->test(Main::class)
            ->call('openForward', $source->id)
            ->call('setForwardDestinationType', 'channel');
        $this->assertSame([], $component->instance()->forwardCandidates);

        $component->set('forwardDestinationId', $channel->id)
            ->set('forwardDestinationType', 'channel')
            ->call('forwardMessage')
            ->assertHasErrors('forwardMessage');
        $this->assertDatabaseMissing('channel_messages', ['channel_id' => $channel->id]);
    }

    public function test_forward_destination_is_required_and_search_clears_an_existing_selection(): void
    {
        [$me, $peer, $target] = User::factory()->count(3)->create(['status' => 'active', 'type' => 'employee'])->all();
        $source = Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'Request']);

        $component = Livewire::actingAs($me)->test(Main::class)
            ->call('openForward', $source->id)
            ->call('forwardMessage')
            ->assertHasErrors(['forwardDestinationId' => 'required'])
            ->set('forwardDestinationId', $target->id)
            ->set('forwardSearch', $target->name)
            ->assertSet('forwardDestinationId', null);

        $ids = array_column($component->instance()->forwardCandidates, 'id');
        $this->assertContains($target->id, $ids);
        $this->assertNotContains($me->id, $ids);
        $this->assertNotContains($peer->id, $ids);
    }

    public function test_clear_focus_dismisses_the_search_chip_even_when_the_latest_window_needs_no_reset(): void
    {
        [$me, $peer] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();

        Livewire::actingAs($me)->test(Main::class)
            ->call('selectContact', $peer->id)
            ->set('open', $peer->id)
            ->assertSeeHtml('class="focus-chip"')
            ->assertSet('focusAnchorId', null)
            ->assertSet('messagesLimit', 10)
            ->call('clearFocus')
            ->assertSet('open', null)
            ->assertDontSeeHtml('class="focus-chip"');
    }

    public function test_clear_focus_dismisses_the_search_chip_and_resets_an_older_message_window(): void
    {
        [$me, $peer, $ids] = $this->anchorThread(20);

        Livewire::actingAs($me)->test(Main::class)
            ->call('selectContact', $peer->id)
            ->set('open', $peer->id)
            ->call('focusMessage', $ids[0])
            ->assertSet('focusAnchorId', $ids[0])
            ->call('clearFocus')
            ->assertSet('open', null)
            ->assertSet('focusAnchorId', null)
            ->assertSet('messagesLimit', 10)
            ->assertDontSeeHtml('class="focus-chip"');
    }

    public function test_an_archived_contact_chat_accepts_no_edit_delete_or_undo(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'before']);
        $peer->update(['status' => 'inactive']);

        $component = Livewire::actingAs($me)->test(Main::class)->call('selectContact', $peer->id)
            ->set('edit.editingBody', 'after')
            ->call('saveEdit', $message->id)
            ->call('deleteMessage', $message->id);

        $this->assertSame('before', $message->fresh()->body);
        $this->assertNull($message->fresh()->deleted_at);

        $peer->update(['status' => 'active']);
        $component->call('deleteMessage', $message->id);
        $this->assertNotNull(Message::withTrashed()->find($message->id)->deleted_at);

        $peer->update(['status' => 'inactive']);
        $component->call('undoDelete');
        $this->assertNotNull(Message::withTrashed()->find($message->id)->deleted_at);
    }

    public function test_mark_read_and_download_never_redraw_and_the_search_chip_hides_in_the_browser(): void
    {
        foreach (['markRead', 'downloadAttachment'] as $method) {
            $this->assertCount(1, (new ReflectionMethod(Main::class, $method))->getAttributes(Renderless::class), $method);
        }

        Livewire::actingAs(User::factory()->create(['status' => 'active']))->test(Main::class)
            ->assertSeeHtml('wire:key="contact-focus-chip" class="contents" x-show="$wire.open"');
    }

    public function test_only_the_recipient_download_marks_a_file_seen_once(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('messages/seen/a.txt', 'x');
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'file', 'attachments' => [['path' => 'messages/seen/a.txt', 'name' => 'a.txt', 'mime' => 'text/plain', 'size' => 1]]]);
        $views = fn() => $message->fresh()->attachments[0]['views'] ?? [];

        Livewire::actingAs($me)->test(Main::class)->call('selectContact', $peer->id)->call('downloadAttachment', $message->id, 0);
        $this->assertSame([], $views());

        Livewire::actingAs($peer)->test(Main::class)->call('selectContact', $me->id)->call('downloadAttachment', $message->id, 0);
        $first = $views();
        $this->assertSame([$peer->id], array_keys($first));

        Livewire::actingAs($peer)->test(Main::class)->call('selectContact', $me->id)->call('downloadAttachment', $message->id, 0);
        $this->assertSame($first, $views());
        $this->assertSame(1, array_sum(array_column((new ContactPresenter())->messages([['id' => $message->id, 'sender_id' => $me->id, 'body' => 'file', 'attachments' => $message->fresh()->attachments, 'created_at' => now()->toISOString()]], $me->id, 600, null, [$peer->id => ['name' => $peer->name, 'avatar' => null, 'inactive' => false]])[0]['viewed_files'], 'viewer_count')));
    }

    public function test_playing_a_recording_records_only_the_recipient_as_listener(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => '', 'attachments' => [
            ['path' => 'messages/v/1.m4a', 'name' => 'voice-message-6s-1.m4a', 'mime' => 'audio/mp4', 'size' => 1],
            ['path' => 'messages/v/a.txt', 'name' => 'a.txt', 'mime' => 'text/plain', 'size' => 1],
        ]]);
        $views = fn(int $i = 0) => array_keys($message->fresh()->attachments[$i]['views'] ?? []);

        Livewire::actingAs($me)->test(Main::class)->call('markListened', $message->id, 0);
        $this->assertSame([], $views());

        Livewire::actingAs($peer)->test(Main::class)->call('markListened', $message->id, 0)->call('markListened', $message->id, 1);
        $this->assertSame([$peer->id], $views());
        $this->assertSame([], $views(1));

        $html = function (User $viewer, User $other): string {
            $component = Livewire::actingAs($viewer)->test(Main::class)->call('selectContact', $other->id);
            $component->instance()->renderIsland('messages');

            return implode('', $component->instance()->getRenderedIslandFragments());
        };
        $this->assertStringNotContainsString('markListened(', $html($peer, $me));
        $message->update(['attachments' => array_map(fn(array $file) => Arr::except($file, 'views'), $message->fresh()->attachments)]);
        $this->assertStringContainsString("markListened({$message->id}, 0)", $html($peer, $me));
        $message->update(['attachments' => array_replace($message->fresh()->attachments, [0 => [...$message->fresh()->attachments[0], 'views' => [$peer->id => now()->toISOString()]]])]);
        $mine = $html($me, $peer);
        $this->assertStringNotContainsString('markListened(', $mine);
        $this->assertStringContainsString('شنیده شده توسط', $mine);

        $message->update(['attachments' => [$message->fresh()->attachments[0]]]);
        $message->forceFill(['read_at' => now()])->save();
        $voiceOnly = $html($me, $peer);
        $this->assertStringContainsString('شنیده شده توسط', $voiceOnly);
        $this->assertStringNotContainsString('خوانده شده توسط', $voiceOnly);

        $message->update(['body' => ForwardMessageAction::HEADING]);
        $this->assertStringNotContainsString('خوانده شده توسط', $html($me, $peer));

        $note = Message::create(['sender_id' => $me->id, 'recipient_id' => $me->id, 'body' => '', 'attachments' => [Arr::except($message->fresh()->attachments[0], 'views')]]);
        $this->assertStringContainsString("markListened({$note->id}, 0)", $html($me, $me));
        Livewire::actingAs($me)->test(Main::class)->call('markListened', $note->id, 0);
        $this->assertSame([$me->id], array_keys($note->fresh()->attachments[0]['views']));
    }

    public function test_an_edited_label_stays_after_a_newer_message(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'edited earlier', 'is_edited' => true, 'created_at' => now()->subMinute()]);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'later note', 'is_edited' => false]);

        $component = Livewire::actingAs($me)->test(Main::class)->call('selectContact', $peer->id);
        $component->instance()->renderIsland('messages');
        $html = implode('', $component->instance()->getRenderedIslandFragments());

        $this->assertNotFalse(strpos($html, 'wire:key="contact-msg-edited"'), 'edited label missing on a non-last message');
        $this->assertNotFalse(strpos($html, 'ویرایش شده'), 'edited label text missing');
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

    public function test_contact_messenger_crud_lifecycle()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->assertHasNoErrors();

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'Tinker contact probe')
            ->call('send')
            ->assertHasNoErrors();

        $message = Message::where('body', 'Tinker contact probe')->firstOrFail();
        $this->assertSame($me->id, $message->sender_id);
        $this->assertSame($contact->id, $message->recipient_id);

        Livewire::actingAs($contact)
            ->test(Main::class)
            ->call('selectContact', $me->id)
            ->assertHasNoErrors();

        $this->assertNotNull($message->refresh()->read_at);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->set('edit.editingBody', 'Tinker contact probe (edited)')
            ->call('saveEdit', $message->id)
            ->assertHasNoErrors();

        $message->refresh();
        $this->assertSame('Tinker contact probe (edited)', $message->body);
        $this->assertTrue((bool) $message->is_edited);

        Livewire::actingAs($contact)
            ->test(Main::class)
            ->call('selectContact', $me->id)
            ->set('composer.body', 'Tinker contact probe reply')
            ->set('composer.replyToId', $message->id)
            ->call('send')
            ->assertHasNoErrors();

        $reply = Message::where('body', 'Tinker contact probe reply')->firstOrFail();
        $this->assertSame($message->id, $reply->reply_to_id);

        $shown = collect(Livewire::actingAs($me)->test(Main::class)->call('selectContact', $contact->id)->instance()->messages)->firstWhere('id', $reply->id);
        $this->assertSame($message->id, $shown['reply_to']['id']);
        $this->assertSame('Tinker contact probe (edited)', $shown['reply_to']['body']);
        $this->assertSame($me->name, $shown['reply_to']['sender']['name']);
        $this->assertSame(['name', 'avatar', 'online', 'presence', 'focus', 'inactive'], array_keys($shown['sender']));
        $this->assertSame($contact->name, $shown['sender']['name']);
        $this->assertFalse($shown['sender']['inactive']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('deleteMessage', $message->id);

        $component->assertHasNoErrors();
        $this->assertNull(Message::withoutTrashed()->find($message->id));
        $this->assertTrue(Message::withTrashed()->find($message->id)->trashed());

        $component->call('undoDelete')->assertHasNoErrors();
        $this->assertNotNull(Message::withoutTrashed()->find($message->id));

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('deleteMessage', $reply->id)
            ->assertHasNoErrors();

        $trashedReply = Message::withTrashed()->find($reply->id);
        app(ForceDeleteMessageAction::class)->execute($trashedReply);
        $this->assertNull(Message::withTrashed()->find($reply->id));
    }

    public function test_contact_presenter_pinned_is_null_without_a_pin_and_carries_id_and_body_with_one()
    {
        $presenter = new ContactPresenter();
        $this->assertNull($presenter->pinned(null, []));
        $this->assertNull($presenter->pinned((object) ['pinned_message_id' => null, 'pinned_body' => null, 'pinned_sender_id' => null], []));

        $pinned = $presenter->pinned((object) ['pinned_message_id' => 5, 'pinned_body' => 'Hi', 'pinned_sender_id' => 2], [2 => ['name' => 'Ali']]);
        $this->assertSame(5, $pinned['id']);
        $this->assertSame('Hi', $pinned['body']);
    }

    public function test_dm_reaction_is_one_per_participant_and_outsiders_change_nothing(): void
    {
        [$a, $b, $outsider] = User::factory()->count(3)->create(['status' => 'active', 'type' => 'employee'])->all();
        $message = Message::create(['sender_id' => $a->id, 'recipient_id' => $b->id, 'body' => 'Hello']);
        $action = app(ToggleMessageReactionAction::class);

        $this->actingAs($b);
        $this->assertTrue($action->execute($message->id, '👍', $b->id));
        $this->assertTrue($action->execute($message->id, '❤️', $b->id));
        $this->assertEquals([['user_id' => $b->id, 'emoji' => '❤️']], $message->fresh()->reactions);

        $this->actingAs($a);
        $this->assertTrue($action->execute($message->id, '👍', $a->id));
        $this->assertCount(2, $message->fresh()->reactions);

        $this->actingAs($outsider);
        $this->assertFalse($action->execute($message->id, '🔥', $outsider->id));
        $this->assertCount(2, $message->fresh()->reactions);
    }

    public function test_dm_pin_is_single_per_pair_a_stale_unpin_keeps_the_newer_pin_and_foreign_messages_are_rejected(): void
    {
        [$a, $b, $c] = User::factory()->count(3)->create(['status' => 'active', 'type' => 'employee'])->all();
        $first = Message::create(['sender_id' => $a->id, 'recipient_id' => $b->id, 'body' => 'First']);
        $second = Message::create(['sender_id' => $b->id, 'recipient_id' => $a->id, 'body' => 'Second']);
        $foreign = Message::create(['sender_id' => $a->id, 'recipient_id' => $c->id, 'body' => 'Foreign']);
        $action = app(ToggleMessagePinAction::class);
        $pinned = fn () => DB::table('message_pins')
            ->where('user_low_id', min($a->id, $b->id))
            ->where('user_high_id', max($a->id, $b->id))
            ->value('message_id');

        $this->actingAs($a);
        $this->assertTrue($action->execute($b->id, $first->id, $a->id));
        $this->assertSame($first->id, (int) $pinned());

        $this->actingAs($b);
        $this->assertTrue($action->execute($a->id, $second->id, $b->id));
        $this->assertSame($second->id, (int) $pinned());

        $this->assertTrue($action->execute($a->id, $first->id, $b->id, true));
        $this->assertSame($second->id, (int) $pinned());

        $this->assertFalse($action->execute($a->id, $foreign->id, $b->id));
        $this->assertSame($second->id, (int) $pinned());

        $this->assertTrue($action->execute($a->id, $second->id, $b->id));
        $this->assertNull($pinned());
    }

    public function test_dm_pin_banner_data_hides_when_the_message_is_deleted_and_returns_with_its_reactions_on_restore(): void
    {
        [$a, $b] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
        $message = Message::create(['sender_id' => $a->id, 'recipient_id' => $b->id, 'body' => 'Pin me']);
        $this->actingAs($a);
        app(ToggleMessagePinAction::class)->execute($b->id, $message->id, $a->id);
        app(ToggleMessageReactionAction::class)->execute($message->id, '👍', $a->id);
        $row = fn () => User::query()->select('users.id')->addSelect(Message::pinSelects($a->id, $b->id))->whereKey($b->id)->first();

        $this->assertSame($message->id, (int) $row()->pinned_message_id);

        $message->delete();
        $this->assertNull($row()->pinned_message_id);

        $message->restore();
        $this->assertSame($message->id, (int) $row()->pinned_message_id);
        $this->assertCount(1, $message->fresh()->reactions);
    }

    public function test_reaction_and_pin_toggles_bump_the_pair_poll_version(): void
    {
        [$a, $b] = User::factory()->count(2)->create(['status' => 'active', 'type' => 'employee'])->all();
        $message = Message::create(['sender_id' => $a->id, 'recipient_id' => $b->id, 'body' => 'Hello']);
        $key = Message::pairVersionKey($a->id, $b->id);

        $this->assertSame('0', PollDigestService::version($key));

        $this->actingAs($a);
        app(ToggleMessageReactionAction::class)->execute($message->id, '👍', $a->id);
        $this->assertNotSame('0', PollDigestService::version($key));

        $before = PollDigestService::version($key);
        app(ToggleMessagePinAction::class)->execute($b->id, $message->id, $a->id);
        $this->assertNotSame($before, PollDigestService::version($key));
    }

    public function test_archived_contact_blocks_reactions_and_pins_but_still_allows_unpin(): void
    {
        $me = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        $archived = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);
        $first = Message::create(['sender_id' => $me->id, 'recipient_id' => $archived->id, 'body' => 'First']);
        $second = Message::create(['sender_id' => $archived->id, 'recipient_id' => $me->id, 'body' => 'Second']);

        $this->actingAs($me);
        DB::table('message_pins')->insert([
            'user_low_id' => min($me->id, $archived->id),
            'user_high_id' => max($me->id, $archived->id),
            'message_id' => $first->id,
        ]);

        $component = Livewire::test(Main::class)->call('selectContact', $archived->id);
        $key = Message::pairVersionKey($me->id, $archived->id);
        $this->assertSame('0', PollDigestService::version($key));

        $component->call('toggleReaction', $second->id, '👍');
        $component->call('toggleGroupPin', $second->id);
        $this->assertEmpty($second->fresh()->reactions);
        $this->assertSame($first->id, (int) Message::pinPair($me->id, $archived->id)->value('message_id'));
        $this->assertSame('0', PollDigestService::version($key));

        $component->call('toggleGroupPin', $first->id, true);
        $this->assertNull(Message::pinPair($me->id, $archived->id)->value('message_id'));
        $this->assertNotSame('0', PollDigestService::version($key));
    }

    public function test_conversation_header_reflects_real_online_status_not_mood()
    {
        $source = file_get_contents(resource_path('views/livewire/dashboard/contact/header.blade.php'));

        $this->assertStringContainsString('x-dashboard.user-avatar :user="$contact"', $source);
        $this->assertStringContainsString(':dot="! $archived" :badge="! $archived"', $source);
        $this->assertStringNotContainsString('presence->activeClass()', $source);
    }

    public function test_search_messages_action_finds_committed_message()
    {
        $this->markTestSkipped('InnoDB FULLTEXT does not flush just-inserted rows to the searchable index until commit; the mandatory transaction-rollback harness keeps the row uncommitted, so MATCH...AGAINST cannot see it. The query itself is correct — verified manually against the live MySQL schema.');
    }

    public function test_contact_sidebar_carries_unit_and_section_detail()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $profile = Profile::factory()->create(['user_id' => $contact->id]);
        ProfileDetail::create(['profile_id' => $profile->id, 'section' => 'employment', 'key' => 'unit', 'value' => 'Operations']);
        ProfileDetail::create(['profile_id' => $profile->id, 'section' => 'employment', 'key' => 'section', 'value' => 'Logistics']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'thread seed']);

        $sidebar = Livewire::actingAs($me)->test(Main::class)->instance()->contacts();

        $row = collect($sidebar)->firstWhere('id', $contact->id);
        $this->assertNotNull($row);
        $this->assertSame('Operations', $row['unit']);
        $this->assertSame('Logistics', $row['section']);
    }

    public function test_contact_sidebar_carries_presence_and_focus_label_for_the_shared_avatar()
    {
        $me = User::factory()->create(['status' => 'active']);
        $focused = User::factory()->create(['status' => 'active', 'presence' => 'busy', 'focus_until' => now()->addMinutes(45)]);
        $plain = User::factory()->create(['status' => 'active', 'presence' => 'remote']);
        foreach ([$focused, $plain] as $contact) {
            Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'thread seed']);
        }

        $rows = collect(Livewire::actingAs($me)->test(Main::class)->instance()->contacts());

        $this->assertStringStartsWith('متمرکز تا', $rows->firstWhere('id', $focused->id)['focus']);
        $this->assertNull($rows->firstWhere('id', $plain->id)['focus']);
        $this->assertSame(PresenceStatus::Remote, $rows->firstWhere('id', $plain->id)['presence']);
    }

    public function test_contact_sidebar_carries_display_title_over_raw_position()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $profile = Profile::factory()->create(['user_id' => $contact->id, 'position' => 'employee']);
        ProfileDetail::create(['profile_id' => $profile->id, 'section' => 'employment', 'key' => 'display_title', 'value' => 'Custom Title']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'thread seed']);

        $sidebar = Livewire::actingAs($me)->test(Main::class)->instance()->contacts();

        $row = collect($sidebar)->firstWhere('id', $contact->id);
        $this->assertNotNull($row);
        $this->assertSame('Custom Title', $row['display_position']);
    }

    public function test_contact_presenter_shows_display_position_over_raw_profile_position()
    {
        $presenter = new ContactPresenter();

        $row = $presenter->contact([
            'id' => 1,
            'name' => 'Test User',
            'profile' => ['image' => null, 'position' => 'employee'],
            'display_position' => 'Custom Title',
            'occasion' => null,
        ], authId: 99);

        $this->assertSame('Custom Title', $row['position']);
    }

    public function test_contact_presenter_attachment_only_last_message_falls_back_to_attachment_label()
    {
        $presenter = new ContactPresenter();

        $row = $presenter->contact([
            'id' => 1,
            'name' => 'Test User',
            'last_message' => ['sender_id' => 99, 'body' => '', 'attachments' => [['path' => 'x.pdf']], 'created_at' => '2026-08-31 10:00:00', 'read_at' => null],
        ], authId: 99);

        $this->assertSame('پیوست', $row['last_message']['body']);
    }

    public function test_contact_presenter_flags_first_unread_message_only()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $m1 = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'mine', 'read_at' => now()]);
        $m2 = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'read one', 'read_at' => now()]);
        $unreadOne = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'unread one']);
        $m4 = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'unread two']);

        $presenter = new ContactPresenter();
        $allIds = [$m1->id, $m2->id, $unreadOne->id, $m4->id];
        $rows = $presenter->messages(
            Message::query()->whereIn('id', $allIds)->orderBy('id')->get()->toArray(),
            $me->id,
            600,
            $unreadOne->id
        );

        $flagged = array_values(array_filter($rows, fn($r) => $r['is_new_messages']));
        $this->assertCount(1, $flagged);
        $this->assertSame($unreadOne->id, $flagged[0]['id']);
    }

    public function test_contact_presenter_flags_single_divider_when_unread_spans_date_groups()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $y1 = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'yesterday unread']);
        $y2 = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'yesterday unread too']);
        $t1 = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'today unread']);

        $presenter = new ContactPresenter();
        $rows = $presenter->messages(
            collect([$y1->toArray(), $y2->toArray(), $t1->toArray()])->all(),
            $me->id,
            600,
            $y1->id
        );

        $flagged = array_values(array_filter($rows, fn($r) => $r['is_new_messages']));
        $this->assertCount(1, $flagged);
        $this->assertSame($y1->id, $flagged[0]['id']);
    }

    public function test_select_contact_widens_the_window_to_include_the_first_of_many_unread_messages()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $first = null;
        foreach (range(1, 14) as $i) {
            $m = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => "unread {$i}"]);
            $first ??= $m;
        }

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->assertSet('messagesLimit', 17)
            ->assertSet('newMessagesAnchorId', $first->id);
    }

    public function test_select_contact_captures_new_messages_anchor_before_marking_read()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $first = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'unread one']);
        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'unread two']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->assertSet('newMessagesAnchorId', $first->id);

        $this->assertFalse(Message::query()->where('recipient_id', $me->id)->whereNull('read_at')->exists());
    }

    public function test_mark_read_dispatches_reconcile_nudge_for_the_sender()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'unread']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        Queue::assertPushed(ReconcileNudgeJob::class, fn(ReconcileNudgeJob $job) => $job->ruleKey === 'contacts-controller:nudge'
            && $job->subjectClass === User::class
            && $job->subjectId === $contact->id);
    }

    public function test_mark_read_with_nothing_unread_dispatches_no_reconcile_nudge()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        Queue::assertNotPushed(ReconcileNudgeJob::class);
    }

    public function test_mark_messages_as_read_action_runs_without_error_when_messages_become_read(): void
    {
        $sender = User::factory()->create(['status' => 'active']);
        $viewer = User::factory()->create(['status' => 'active']);

        Message::create(['sender_id' => $sender->id, 'recipient_id' => $viewer->id, 'body' => 'unread']);

        $count = app(MarkMessagesAsReadAction::class)->execute($sender->id, $viewer->id);

        $this->assertSame(1, $count);
        $this->assertTrue(Message::where('sender_id', $sender->id)->where('recipient_id', $viewer->id)->whereNotNull('read_at')->exists());
    }

    public function test_select_contact_with_no_unread_leaves_new_messages_anchor_null()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'already read', 'read_at' => now()]);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->assertSet('newMessagesAnchorId', null);
    }

    public function test_contact_filter_toggles()
    {
        $me = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->assertSet('filter', 'all')
            ->call('setFilter', 'unread')
            ->assertSet('filter', 'unread')
            ->assertHasNoErrors();
    }

    public function test_contact_load_more_expands_message_window()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->assertSet('messagesLimit', 10);

        $component->call('loadMoreMessages')->assertHasNoErrors()->assertSet('messagesLimit', 35);
    }

    public function test_contact_selecting_second_contact_replaces_active()
    {
        $me = User::factory()->create(['status' => 'active']);
        $a = User::factory()->create(['status' => 'active']);
        $b = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $a->id, 'body' => 'to A']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $b->id, 'body' => 'to B']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $a->id)
            ->assertSet('activeUserId', $a->id)
            ->call('selectContact', $b->id)
            ->assertSet('activeUserId', $b->id)
            ->assertHasNoErrors();
    }

    public function test_contact_send_rejects_empty_body_without_attachments()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', '')
            ->call('send')
            ->assertDispatched('show-toast', message: 'متن پیام را بنویسید یا یک فایل پیوست کنید.', type: 'error');

        $this->assertSame(0, Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->count());
    }

    public function test_contact_send_with_attachment_persists_metadata()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $file = UploadedFile::fake()->image('scan.jpg');

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [$file])
            ->set('composer.body', '')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $this->assertNotNull($msg->attachments);
        $this->assertSame('scan.jpg', $msg->attachments[0]['name']);
        $this->assertNotEmpty($msg->attachments[0]['path']);
        $this->assertNotEmpty($msg->attachments[0]['mime']);
        $this->assertGreaterThan(0, $msg->attachments[0]['size']);
    }

    public function test_contact_edit_window_rejects_after_600s_and_allows_within()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'original')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $msg->created_at = now()->subSeconds(700);
        $msg->save();

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('edit.editingBody', 'too late')
            ->call('saveEdit', $msg->id)
            ->assertReturned(false)
            ->assertHasNoErrors();

        $msg->refresh();
        $this->assertSame('original', $msg->body);
        $this->assertFalse((bool)$msg->is_edited);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'fresh')
            ->call('send')
            ->assertHasNoErrors();

        $fresh = Message::where('body', 'fresh')->firstOrFail();
        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('edit.editingBody', 'fresh edited')
            ->call('saveEdit', $fresh->id)
            ->assertReturned(true)
            ->assertHasNoErrors();

        $fresh->refresh();
        $this->assertSame('fresh edited', $fresh->body);
        $this->assertTrue((bool)$fresh->is_edited);
    }

    public function test_contact_save_edit_still_rejects_true_empty_body_on_submit()
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'original body')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('edit.editingBody', '')
            ->call('saveEdit', $msg->id)
            ->assertHasErrors(['edit.editingBody' => 'required']);

        $this->assertSame('original body', $msg->refresh()->body);
    }

    public function test_contact_back_to_list_clears_active_contact_and_resets_state(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->assertSet('activeUserId', $contact->id)
            ->set('messageSearch', 'query')
            ->call('loadMoreMessages')
            ->assertSet('messagesLimit', 35)
            ->call('backToList')
            ->assertSet('activeUserId', null)
            ->assertSet('messageSearch', '')
            ->assertSet('messagesLimit', 10)
            ->assertSet('mobileShowChat', false)
            ->assertHasNoErrors();
    }

    public function test_contact_selecting_another_contact_or_going_back_clears_a_stale_open_link(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $linked = User::factory()->create(['status' => 'active']);
        $other = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->set('open', $linked->id)
            ->call('selectContact', $linked->id)
            ->assertSet('open', $linked->id)
            ->call('selectContact', $other->id)
            ->assertSet('open', null)
            ->set('open', $linked->id)
            ->call('backToList')
            ->assertSet('open', null);
    }

    public function test_contact_online_filter_hides_offline_contacts(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $online = User::factory()->create(['status' => 'active', 'last_seen' => now()]);
        $offline = User::factory()->create(['status' => 'active', 'last_seen' => now()->subHour()]);

        $contacts = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('setFilter', 'online')
            ->instance()->contacts;

        $this->assertTrue(collect($contacts)->contains('id', $online->id));
        $this->assertFalse(collect($contacts)->contains('id', $offline->id));
    }

    public function test_contact_unread_filter_only_lists_contacts_with_unread_messages(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contactUnread = User::factory()->create(['status' => 'active']);
        $contactRead = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $contactUnread->id, 'recipient_id' => $me->id, 'body' => 'unread']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contactRead->id, 'body' => 'sent by me']);

        $contacts = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('setFilter', 'unread')
            ->instance()->contacts;

        $this->assertTrue(collect($contacts)->contains('id', $contactUnread->id));
        $this->assertFalse(collect($contacts)->contains('id', $contactRead->id));
    }

    public function test_contact_search_by_name_filters_sidebar(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $target = User::factory()->create(['status' => 'active', 'name' => 'Zarathustra Unique']);
        $other = User::factory()->create(['status' => 'active', 'name' => 'Someone Else']);

        $contacts = Livewire::actingAs($me)
            ->test(Main::class)
            ->set('search', 'Zarathustra')
            ->instance()->contacts;

        $this->assertTrue(collect($contacts)->contains('id', $target->id));
        $this->assertFalse(collect($contacts)->contains('id', $other->id));
    }

    public function test_contact_messages_has_older_flag_true_when_thread_exceeds_limit(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        foreach (range(1, 11) as $i) {
            Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => "msg {$i}"]);
        }

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $component->instance()->messages;

        $this->assertTrue($component->instance()->hasOlder);
    }

    public function test_contact_messages_has_older_flag_false_when_thread_under_limit(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        foreach (range(1, 5) as $i) {
            Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => "msg {$i}"]);
        }

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $component->instance()->messages;

        $this->assertFalse($component->instance()->hasOlder);
    }

    private function conversationOracle(int $meId, int $contactId)
    {
        return Message::query()->where(fn($q) => $q
            ->where(fn($q2) => $q2->where('sender_id', $meId)->where('recipient_id', $contactId))
            ->orWhere(fn($q2) => $q2->where('sender_id', $contactId)->where('recipient_id', $meId))
        );
    }

    public function test_contact_messages_merge_interleaves_both_directions_in_ascending_id_order(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $expectedOrder = [];
        foreach (range(1, 8) as $i) {
            $msg = $i % 2 === 0
                ? Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => "me {$i}"])
                : Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => "contact {$i}"]);
            $expectedOrder[] = $msg->id;
        }

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $this->assertSame($expectedOrder, array_column($component->instance()->messages, 'id'));
    }

    public function test_contact_messages_window_picks_true_top_ten_across_both_directions(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        foreach (range(1, 6) as $i) {
            Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => "me {$i}"]);
        }
        foreach (range(1, 6) as $i) {
            Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => "contact {$i}"]);
        }

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $ids = array_column($component->instance()->messages, 'id');
        $expectedTop10 = array_slice($this->conversationOracle($me->id, $contact->id)->orderBy('id')->pluck('id')->all(), -10);

        $this->assertTrue($component->instance()->hasOlder);
        $this->assertSame($expectedTop10, $ids);
    }

    public function test_contact_messages_anchor_window_merges_both_directions_correctly(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $ids = [];
        foreach (range(1, 40) as $i) {
            $msg = $i % 2 === 0
                ? Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => "me {$i}"])
                : Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => "contact {$i}"]);
            $ids[] = $msg->id;
        }
        $anchorId = $ids[9];

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $anchorId);

        $oracle = $this->conversationOracle($me->id, $contact->id);
        $olderRaw = (clone $oracle)->where('id', '<', $anchorId)->orderByDesc('id')->take(6)->pluck('id')->all();
        $olderTrimmed = array_slice($olderRaw, 0, 5);
        sort($olderTrimmed);
        $newer = (clone $oracle)->where('id', '>=', $anchorId)->orderBy('id')->take(6)->pluck('id')->all();
        $expected = array_merge($olderTrimmed, $newer);

        $this->assertSame($expected, array_column($component->instance()->messages, 'id'));
        $this->assertContains($anchorId, array_column($component->instance()->messages, 'id'));
    }

    private function anchorThread(int $count): array
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $ids = [];
        foreach (range(1, $count) as $i) {
            $msg = $i % 2 === 0
                ? Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => "me {$i}"])
                : Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => "contact {$i}"]);
            $ids[] = $msg->id;
        }

        return [$me, $contact, $ids];
    }

    public function test_contact_anchor_mode_exposes_anchor_plus_five_newer_and_has_newer(): void
    {
        [$me, $contact, $ids] = $this->anchorThread(40);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $ids[9]);

        $this->assertSame(array_slice($ids, 4, 11), array_column($component->instance()->messages, 'id'));
        $this->assertTrue($component->instance()->hasNewer);
        $component->assertSet('focusNewer', 5);
    }

    public function test_contact_anchor_mode_stays_one_row_past_the_newer_window_and_exits_exactly_at_it(): void
    {
        [$me, $contact, $ids] = $this->anchorThread(41);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewerMessages')
            ->assertSet('focusAnchorId', $ids[9])
            ->assertSet('focusNewer', 30)
            ->assertSet('hasNewer', true);

        [$me, $contact, $ids] = $this->anchorThread(40);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewerMessages')
            ->assertSet('focusAnchorId', null)
            ->assertSet('focusNewer', 5)
            ->assertSet('hasNewer', false);
    }

    public function test_contact_load_newer_messages_pages_forward_then_exits_anchor_mode_at_the_tail(): void
    {
        [$me, $contact, $ids] = $this->anchorThread(80);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewerMessages')
            ->assertSet('focusNewer', 30)
            ->assertSet('focusAnchorId', $ids[9]);

        $this->assertSame(array_slice($ids, 4, 36), array_column($component->instance()->messages, 'id'));
        $this->assertTrue($component->instance()->hasNewer);

        $component->call('loadNewerMessages')->assertSet('focusNewer', 55);
        $this->assertTrue($component->instance()->hasNewer);

        $component->call('loadNewerMessages')
            ->assertSet('focusAnchorId', null)
            ->assertSet('focusNewer', 5)
            ->assertSet('focusOlder', 5)
            ->assertSet('messagesLimit', 76);

        $rendered = array_column($component->instance()->messages, 'id');
        $this->assertSame(array_slice($ids, 4), $rendered);
        $this->assertFalse($component->instance()->hasNewer);
    }

    public function test_contact_load_newer_exit_marks_inbound_messages_read(): void
    {
        [$me, $contact, $ids] = $this->anchorThread(30);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $ids[9]);

        Message::where('sender_id', $contact->id)->where('recipient_id', $me->id)->update(['read_at' => null]);

        $component->call('loadNewerMessages')->assertSet('focusAnchorId', null);

        $this->assertSame(0, Message::where('sender_id', $contact->id)->where('recipient_id', $me->id)->whereNull('read_at')->count());
    }

    public function test_contact_load_newer_messages_is_noop_in_recent_mode(): void
    {
        [$me, $contact] = $this->anchorThread(30);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('loadNewerMessages')
            ->assertSet('focusNewer', 5)
            ->assertSet('focusAnchorId', null)
            ->assertSet('messagesLimit', 18);

        $component->instance()->messages;

        $this->assertFalse($component->instance()->hasNewer);
    }

    public function test_contact_focus_newer_resets_to_five_on_every_anchor_exit_path(): void
    {
        [$me, $contact, $ids] = $this->anchorThread(80);

        $anchored = fn() => Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $ids[9])
            ->call('loadNewerMessages')
            ->assertSet('focusNewer', 30);

        $anchored()->call('selectContact', $contact->id)->assertSet('focusNewer', 5);
        $anchored()->call('backToList')->assertSet('focusNewer', 5);
        $anchored()->call('clearFocus')->assertSet('focusNewer', 5);
        $anchored()->call('focusMessage', $ids[40])->assertSet('focusNewer', 5);
        $anchored()->set('composer.body', 'reset probe')->call('send')->assertSet('focusNewer', 5)->assertSet('focusAnchorId', null);
    }

    public function test_contact_grouped_messages_partitions_by_day(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'today msg']);
        $yesterday = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'yesterday msg']);
        $yesterday->created_at = now()->subDay();
        $yesterday->save();

        $groups = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->instance()->groupedMessages;

        $this->assertCount(2, $groups);
    }

    public function test_contact_remove_attachment_drops_entry_and_reindexes(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $fileA = UploadedFile::fake()->image('a.jpg');
        $fileB = UploadedFile::fake()->image('b.jpg');

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [$fileA, $fileB])
            ->call('removeAttachment', 0);

        $component->assertHasNoErrors();
        $attachments = $component->instance()->composer->attachments;
        $this->assertCount(1, $attachments);
        $this->assertSame('b.jpg', $attachments[0]->getClientOriginalName());
    }

    public function test_contact_send_accepts_powerpoint_attachments(): void
    {
        Storage::fake('public');
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [
                UploadedFile::fake()->create('old.ppt', 10, 'application/vnd.ms-powerpoint'),
                UploadedFile::fake()->create('deck.pptx', 10, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
            ])
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $this->assertSame(['old.ppt', 'deck.pptx'], array_column($msg->attachments, 'name'));
    }

    public function test_contact_voice_recordings_are_stored_as_audio(): void
    {
        Storage::fake('public');
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [
                UploadedFile::fake()->create('voice-message-1.m4a', 10, 'video/mp4'),
                UploadedFile::fake()->create('voice-message-2.weba', 10, 'video/webm'),
            ])
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $this->assertSame(['audio/mp4', 'audio/webm'], array_column($msg->attachments, 'mime'));

        $this->assertStringContainsString('wire:click="removeAttachment(', file_get_contents(resource_path('views/livewire/dashboard/messaging/staged-attachments.blade.php')));

        foreach (['contact', 'channel'] as $module) {
            $this->assertStringContainsString("@include('livewire.dashboard.messaging.staged-attachments'", file_get_contents(resource_path("views/livewire/dashboard/{$module}/composer.blade.php")));
        }
    }

    public function test_contact_rejected_attachment_error_clears_on_remove_and_on_chat_switch(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $other = User::factory()->create(['status' => 'active']);
        $file = UploadedFile::fake()->create('tool.exe', 1, 'application/x-msdownload');

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [$file])
            ->call('send')
            ->assertHasErrors('composer.attachments.0')
            ->call('removeAttachment', 0)
            ->assertHasNoErrors()
            ->set('composer.attachments', [$file])
            ->call('send')
            ->assertHasErrors('composer.attachments.0')
            ->call('selectContact', $other->id)
            ->assertHasNoErrors();
    }

    public function test_contact_clear_attachments_empties_the_staged_list_and_shows_the_button_only_above_three(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $files = [];
        foreach (['a', 'b', 'c', 'd'] as $n) {
            $files[] = UploadedFile::fake()->image("$n.jpg");
        }

        $incoming = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'Original message']);
        $draft = str_repeat('a', 2001);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $renderComposer = fn () => implode('', $component->update(calls: [[
            'method' => 'syncAttachments',
            'params' => [],
            'path' => '',
            'metadata' => ['island' => ['name' => 'messages', 'mode' => 'morph']],
        ]])->effects['islandFragments'] ?? []);

        $component->set('composer.attachments', array_slice($files, 0, 3));
        $this->assertCount(3, $component->get('composer.attachments'));
        $this->assertFalse(str_contains($renderComposer(), 'wire:click="clearAttachments"'));

        $component->set('composer.attachments', [$files[3]]);
        $this->assertCount(4, $component->get('composer.attachments'));
        $this->assertTrue(str_contains($renderComposer(), 'wire:click="clearAttachments"'));

        $component->call('replyTo', $incoming->id)
            ->set('composer.body', $draft)
            ->set('composer.attachments', [
                UploadedFile::fake()->image('e.jpg'),
                UploadedFile::fake()->image('oversize.jpg')->size((int) config('uploads.document') + 1),
            ])
            ->call('send')
            ->assertHasErrors(['composer.body', 'composer.attachments', 'composer.attachments.5'])
            ->call('clearAttachments');

        $this->assertSame([], $component->instance()->composer->attachments);
        $component->assertSet('composer.body', $draft)
            ->assertSet('composer.replyToId', $incoming->id)
            ->assertHasErrors(['composer.body'])
            ->assertHasNoErrors(['composer.attachments', 'composer.attachments.5']);
        $this->assertFalse(str_contains($renderComposer(), 'wire:click="clearAttachments"'));
    }

    public function test_contact_download_attachment_rejects_non_participant(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $stranger = User::factory()->create(['status' => 'active']);

        $msg = Message::create([
            'sender_id' => $me->id,
            'recipient_id' => $contact->id,
            'body' => 'with file',
            'attachments' => [['path' => 'messages/x/file.jpg', 'name' => 'file.jpg', 'mime' => 'image/jpeg', 'size' => 100]],
        ]);

        $result = Livewire::actingAs($stranger)->test(Main::class)->instance()->downloadAttachment($msg->id, 0);

        $this->assertNull($result);
    }

    public function test_contact_download_attachment_returns_null_for_missing_message(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        $result = Livewire::actingAs($me)->test(Main::class)->instance()->downloadAttachment(999999, 0);

        $this->assertNull($result);
    }

    public function test_contact_attachment_path_is_scoped_to_sender_directory(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $file = UploadedFile::fake()->image('scan.jpg');

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [$file])
            ->set('composer.body', '')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $this->assertStringStartsWith("messages/{$me->id}/", $msg->attachments[0]['path']);
    }

    public function test_contact_undo_delete_is_noop_when_no_last_deleted(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('undoDelete')
            ->assertHasNoErrors()
            ->assertSet('lastDeleted', null);
    }

    public function test_contact_undo_delete_after_force_delete_preserves_timestamps_attachments_and_read_state(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $attachments = [['path' => 'attachments/x.png', 'name' => 'x.png', 'mime' => 'image/png', 'size' => 1234]];

        $msg = Message::create([
            'sender_id'    => $me->id,
            'recipient_id' => $contact->id,
            'body'         => 'force-delete fallback',
            'attachments'  => $attachments,
            'read_at'      => now()->subMinutes(10),
        ]);
        $originalCreatedAt = $msg->fresh()->created_at->toISOString();
        $originalReadAt = $msg->fresh()->read_at->toISOString();

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('deleteMessage', $msg->id)
            ->assertHasNoErrors();

        app(ForceDeleteMessageAction::class)->execute(Message::withTrashed()->find($msg->id));
        $this->assertNull(Message::withTrashed()->find($msg->id));

        $component->call('undoDelete')->assertHasNoErrors();

        $restored = Message::withoutTrashed()->where('body', 'force-delete fallback')->latest('id')->firstOrFail();
        $this->assertSame($originalCreatedAt, $restored->created_at->toISOString());
        $this->assertSame($originalReadAt, $restored->read_at->toISOString());
        $this->assertEqualsCanonicalizing($attachments, $restored->attachments);
    }

    public function test_contact_save_edit_rejects_non_owner(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'owner original')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();

        Livewire::actingAs($contact)
            ->test(Main::class)
            ->call('selectContact', $me->id)
            ->set('edit.editingBody', 'hijack attempt')
            ->call('saveEdit', $msg->id)
            ->assertHasNoErrors();

        $this->assertSame('owner original', $msg->refresh()->body);
        $this->assertFalse((bool) $msg->refresh()->is_edited);
    }

    public function test_contact_delete_message_rejects_non_owner(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'mine')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();

        Livewire::actingAs($contact)
            ->test(Main::class)
            ->call('selectContact', $me->id)
            ->call('deleteMessage', $msg->id)
            ->assertHasNoErrors();

        $this->assertNotNull(Message::withoutTrashed()->find($msg->id));
    }

    public function test_contact_delete_message_rejects_after_edit_window(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'will age')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $msg->created_at = now()->subSeconds(700);
        $msg->save();

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('deleteMessage', $msg->id)
            ->assertHasNoErrors();

        $this->assertNotNull(Message::withoutTrashed()->find($msg->id));
    }

    public function test_contact_send_with_reply_to_id_outside_conversation_drops_reply_link(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $strangerA = User::factory()->create(['status' => 'active']);
        $strangerB = User::factory()->create(['status' => 'active']);
        $otherMsg = Message::create(['sender_id' => $strangerA->id, 'recipient_id' => $strangerB->id, 'body' => 'not my thread']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'reply attempt')
            ->set('composer.replyToId', $otherMsg->id)
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $this->assertNull($msg->reply_to_id);
    }

    public function test_contact_select_contact_with_nonexistent_id_does_not_activate(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', PHP_INT_MAX)
            ->assertSet('activeUserId', null)
            ->assertHasNoErrors();
    }

    public function test_contact_send_dispatches_message_sent_event(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'dispatch me')
            ->call('send')
            ->assertDispatched('message-sent');
    }

    public function test_contact_send_marks_the_peers_earlier_messages_read(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $incoming = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'arrived while open']);

        $component->set('composer.body', 'reply')->call('send');

        $this->assertNotNull($incoming->fresh()->read_at);
    }

    public function test_contact_send_rejects_more_than_five_attachments(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $files = collect(range(1, 6))->map(fn() => UploadedFile::fake()->image('a.jpg'))->all();

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', $files)
            ->set('composer.body', 'overflow')
            ->call('send')
            ->assertHasErrors(['composer.attachments']);

        $this->assertSame(0, Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->count());
    }

    public function test_contact_send_rejects_disallowed_attachment_mime(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $file = UploadedFile::fake()->create('tool.exe', 1, 'application/x-msdownload');

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [$file])
            ->set('composer.body', 'with bad file')
            ->call('send');

        $this->assertSame(0, Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->count());
    }

    public function test_contact_send_trims_body_whitespace(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', '  padded body  ')
            ->call('send')
            ->assertHasNoErrors();

        $msg = Message::where('sender_id', $me->id)->where('recipient_id', $contact->id)->firstOrFail();
        $this->assertSame('padded body', $msg->body);
    }

    public function test_contact_send_stores_the_body_argument_even_when_the_server_copy_differs(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'stale partial')
            ->call('send', '  the full captured text  ', $contact->id)
            ->assertHasNoErrors()
            ->assertSet('composer.body', '');

        $this->assertSame('the full captured text', Message::where('sender_id', $me->id)->sole()->body);
    }

    public function test_contact_send_for_a_room_that_is_not_active_stores_and_resets_nothing(): void
    {
        [$me, $contact, $other] = User::factory()->count(3)->create(['status' => 'active'])->all();

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'keep me')
            ->call('send', 'wrong room text', $other->id, 'contact-rev-room')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent')
            ->assertSet('composer.body', 'keep me');

        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
        $this->assertFalse(Cache::has("chat-send:{$me->id}:contact:contact-rev-room"));
    }

    public function test_contact_send_with_the_same_rev_twice_stores_one_row_and_runs_the_success_tail_both_times(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'once only', $contact->id, 'contact-rev-dup');

        $id = Message::where('sender_id', $me->id)->sole()->id;
        $component->assertReturned($id)->assertDispatched('message-sent', id: $id, rev: 'contact-rev-dup');

        $component->set('composer.body', 'late retype')
            ->call('send', 'once only', $contact->id, 'contact-rev-dup')
            ->assertReturned($id)
            ->assertDispatched('message-sent', id: $id, rev: 'contact-rev-dup')
            ->assertSet('composer.body', '');

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_ignores_a_rev_that_is_too_long_or_has_illegal_characters(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $component = Livewire::actingAs($me)->test(Main::class)->call('selectContact', $contact->id);

        foreach (['bad rev!', str_repeat('a', 65)] as $rev) {
            $component->call('send', 'text ' . strlen($rev), $contact->id, $rev)
                ->assertDispatched('message-sent', fn($name, $params) => $params['rev'] === null);

            $this->assertFalse(Cache::has("chat-send:{$me->id}:contact:{$rev}"));
        }

        $this->assertSame(2, Message::where('sender_id', $me->id)->count());

        $component->call('send', 'valid one', $contact->id, 'contact-rev-valid')
            ->call('send', 'valid one', $contact->id, 'contact-rev-valid');

        $this->assertSame(3, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_ignores_a_rev_with_a_trailing_newline(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'newline rev', $contact->id, "contact-rev-nl\n")
            ->assertDispatched('message-sent', fn($name, $params) => $params['rev'] === null);

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
        $this->assertFalse(Cache::has("chat-send:{$me->id}:contact:contact-rev-nl"));
    }

    public function test_contact_send_is_not_blocked_when_the_marker_read_throws(): void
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

        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'still sends', $contact->id, 'contact-rev-down')
            ->assertDispatched('message-sent');

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_with_a_different_body_or_reply_target_under_the_same_rev_is_a_new_message(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'first text', $contact->id, 'contact-rev-fp');

        $firstId = Message::where('sender_id', $me->id)->sole()->id;

        $component->call('send', 'second text', $contact->id, 'contact-rev-fp');
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());

        $component->call('send', 'second text', $contact->id, 'contact-rev-fp');
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());

        $component->call('replyTo', $firstId)->call('send', 'second text', $contact->id, 'contact-rev-fp');
        $this->assertSame(3, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_same_rev_with_a_different_staged_attachment_inserts_and_overwrites_the_marker(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $key = "chat-send:{$me->id}:contact:contact-rev-att";

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [UploadedFile::fake()->image('a.jpg')])
            ->call('send', 'same text', $contact->id, 'contact-rev-att');

        $firstId = Message::where('sender_id', $me->id)->sole()->id;

        $component->set('composer.attachments', [UploadedFile::fake()->image('a.jpg')])
            ->call('send', 'same text', $contact->id, 'contact-rev-att');

        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
        $secondId = Message::where('sender_id', $me->id)->where('id', '!=', $firstId)->value('id');
        $component->assertReturned($secondId);
        $this->assertSame($secondId, Cache::get($key)['id']);
    }

    public function test_contact_send_same_rev_with_the_same_staged_attachment_returns_the_stored_id(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $existing = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'same text']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.attachments', [UploadedFile::fake()->image('a.jpg')]);

        $staged = $component->get('composer.attachments')[0]->getFilename();
        Cache::put(
            "chat-send:{$me->id}:contact:contact-rev-same",
            ['id' => $existing->id, 'fp' => sha1('same text||' . $staged)],
            now()->addHour()
        );

        $component->call('send', 'same text', $contact->id, 'contact-rev-same')->assertReturned($existing->id);

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_marker_with_a_mismatched_fingerprint_never_returns_the_old_id(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $existing = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'earlier']);
        Cache::put("chat-send:{$me->id}:contact:contact-rev-mismatch", ['id' => $existing->id, 'fp' => 'not-the-fingerprint'], now()->addHour());

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'fresh text', $contact->id, 'contact-rev-mismatch');

        $newId = Message::where('sender_id', $me->id)->where('id', '!=', $existing->id)->value('id');
        $this->assertNotNull($newId);
        $component->assertReturned($newId);
    }

    public function test_contact_send_goes_through_unlocked_when_the_lock_store_throws_a_non_timeout_error(): void
    {
        Cache::extend('nolock', fn() => new Repository(new class extends ArrayStore {
            public function lock($name, $seconds = 0, $owner = null)
            {
                throw new \RuntimeException('lock store down');
            }
        }));
        config(['cache.stores.nolock' => ['driver' => 'nolock'], 'cache.default' => 'nolock']);

        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'unlocked send', $contact->id, 'contact-rev-nolock');

        $id = Message::where('sender_id', $me->id)->sole()->id;
        $component->assertReturned($id);
    }

    public function test_contact_send_with_a_non_scalar_room_returns_null_and_stores_nothing(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'hi', [$contact->id], 'contact-rev-array')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent');

        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_ignores_an_old_format_integer_marker(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $existing = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'earlier']);
        Cache::put("chat-send:{$me->id}:contact:contact-rev-old", $existing->id, now()->addHour());

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'brand new', $contact->id, 'contact-rev-old');

        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_returns_null_without_inserting_when_the_send_lock_cannot_be_acquired(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $lock = Cache::lock("chat-send:{$me->id}:contact:contact-rev-lock:lock", 30);
        $this->assertTrue($lock->get());

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'blocked', $contact->id, 'contact-rev-lock')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent');

        $lock->release();
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_contact_send_failed_validation_writes_no_marker_and_the_rev_can_be_reused(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', '', $contact->id, 'contact-rev-invalid')
            ->assertReturned(null)
            ->assertNotDispatched('message-sent');

        $this->assertFalse(Cache::has("chat-send:{$me->id}:contact:contact-rev-invalid"));
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());

        $component->call('send', 'now valid', $contact->id, 'contact-rev-invalid');

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
        $this->assertTrue(Cache::has("chat-send:{$me->id}:contact:contact-rev-invalid"));
    }

    public function test_contact_send_inserts_again_when_the_marked_message_row_was_deleted(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('send', 'first', $contact->id, 'contact-rev-gone');

        $firstId = Message::where('sender_id', $me->id)->sole()->id;
        Message::where('id', $firstId)->forceDelete();

        $component->call('send', 'first', $contact->id, 'contact-rev-gone');

        $second = Message::where('sender_id', $me->id)->sole();
        $this->assertNotSame($firstId, $second->id);
        $component->assertReturned($second->id);
    }

    public function test_contact_send_without_arguments_still_returns_the_id_and_dispatches_a_null_rev(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', 'plain send')
            ->call('send');

        $id = Message::where('sender_id', $me->id)->sole()->id;
        $component->assertReturned($id)
            ->assertDispatched('message-sent', fn($name, $params) => $params['id'] === $id && $params['rev'] === null);
    }

    public function test_contact_composer_footer_carries_the_room_and_opts_out_of_workspace_keep_fields(): void
    {
        $source = file_get_contents(resource_path('views/livewire/dashboard/contact/composer.blade.php'));

        $this->assertMatchesRegularExpression(
            '/<footer wire:key="composer-active" data-room="\{\{ \$this->activeUserId \}\}" .*data-no-keep /',
            $source
        );
    }

    public function test_contact_composer_shows_the_upload_row_and_never_disables_the_attach_control(): void
    {
        $source = file_get_contents(resource_path('views/livewire/dashboard/contact/composer.blade.php'))
            . file_get_contents(resource_path('views/livewire/dashboard/messaging/staged-attachments.blade.php'));

        $this->assertStringContainsString("@include('livewire.dashboard.messaging.upload-progress')", $source);
        $this->assertStringContainsString('x-on:livewire-upload-progress="uploadPct = $event.detail.progress; watchUpload(true)"', $source);
        $this->assertSame(1, substr_count($source, 'uploading > 0'));
        $this->assertStringContainsString('wire:click="clearAttachments" x-bind:disabled="uploading > 0"', $source);
    }

    public function test_contact_message_search_results_empty_when_no_active_contact(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        $results = Livewire::actingAs($me)
            ->test(Main::class)
            ->set('messageSearch', 'anything')
            ->instance()->messageSearchResults;

        $this->assertSame([], $results);
    }

    public function test_contact_search_messages_action_returns_empty_for_short_query(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'hi there']);

        $results = app(SearchMessagesAction::class)->execute($contact->id, 'ab', $me->id);

        $this->assertSame([], $results);
    }

    public function test_contact_search_messages_action_runs_fulltext_query_without_db_error(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'Wintara report']);

        $this->assertIsArray(app(SearchMessagesAction::class)->execute($contact->id, 'Win', $me->id));
        $this->assertIsArray(app(SearchMessagesAction::class)->execute($contact->id, 'Wintara', $me->id));
    }

    public function test_contact_bookmarks_return_only_this_conversations_messages(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $third = User::factory()->create(['status' => 'active']);
        $sent = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'to contact']);
        $received = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'from contact']);
        $other = Message::create(['sender_id' => $me->id, 'recipient_id' => $third->id, 'body' => 'other thread']);

        $rows = app(SearchMessagesAction::class)->bookmarks($contact->id, [$sent->id, $received->id, $other->id], $me->id);

        $this->assertSame([$received->id, $sent->id], array_column($rows, 'id'));
    }

    public function test_contact_days_list_merges_both_directions_and_excludes_other_threads(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $third = User::factory()->create(['status' => 'active']);
        $sent = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 's']);
        $received = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'r']);
        $other = Message::create(['sender_id' => $me->id, 'recipient_id' => $third->id, 'body' => 'o']);
        $sent->forceFill(['created_at' => '2026-10-01 10:00:00'])->saveQuietly();
        $received->forceFill(['created_at' => '2026-10-01 12:00:00'])->saveQuietly();
        $other->forceFill(['created_at' => '2026-09-20 12:00:00'])->saveQuietly();

        $days = app(SearchMessagesAction::class)->days($contact->id, $me->id);

        $this->assertSame([['day' => '2026-10-01', 'id' => $sent->id]], $days);
    }

    public function test_contact_files_gallery_returns_both_directions_and_excludes_other_threads(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $third = User::factory()->create(['status' => 'active']);
        $sentImg = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'pic',
            'attachments' => [['path' => 'chat/a.png', 'name' => 'a.png', 'mime' => 'image/png', 'size' => 2048]]]);
        $receivedDoc = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'doc',
            'attachments' => [['path' => 'chat/b.pdf', 'name' => 'b.pdf', 'mime' => 'application/pdf', 'size' => 4096]]]);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $third->id, 'body' => 'o',
            'attachments' => [['path' => 'chat/c.mp4', 'name' => 'c.mp4', 'mime' => 'video/mp4', 'size' => 1024]]]);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'plain']);

        $rows = app(SearchMessagesAction::class)->files($contact->id, $me->id);

        // both directions, newest first, attachment-less + other-thread rows excluded
        $this->assertSame([$receivedDoc->id . ':0', $sentImg->id . ':0'], array_column($rows, 'key'));
        $this->assertSame(['doc', 'image'], array_column($rows, 'kind'));
        $this->assertSame([$contact->name, $me->name], array_column($rows, 'sender_name'));
        $this->assertSame([], app(SearchMessagesAction::class)->files($third->id, 0));
    }

    public function test_contact_empty_thread_returns_no_messages(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $messages = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->instance()->messages;

        $this->assertSame([], $messages);
    }

    public function test_contact_focus_message_is_noop_without_active_contact(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('focusMessage', 1)
            ->assertSet('focusAnchorId', null)
            ->assertHasNoErrors();
    }

    public function test_contact_focus_message_dispatches_record_focus_for_valid_anchor(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $msg = Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'focus target']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id)
            ->call('focusMessage', $msg->id)
            ->assertDispatched('record-focus');
    }

    public function test_mount_with_open_only_still_dispatches_people_record_focus(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::withQueryParams(['open' => $contact->id])
            ->actingAs($me)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'people', id: $contact->id);
    }

    public function test_mount_with_open_and_focus_msg_dispatches_only_message_record_focus(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        $msg = Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'deep link target']);

        Livewire::withQueryParams(['open' => $contact->id, 'focus_msg' => $msg->id])
            ->actingAs($me)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'message', id: $msg->id)
            ->assertNotDispatched('record-focus', type: 'people', id: $contact->id);
    }

    public function test_mount_with_open_and_invalid_focus_msg_falls_back_to_people_record_focus(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::withQueryParams(['open' => $contact->id, 'focus_msg' => 999999])
            ->actingAs($me)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'people', id: $contact->id)
            ->assertNotDispatched('record-focus', type: 'message', id: 999999);
    }

    public function test_refresh_unread_recomputes_contacts(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        // contacts() is now SQL-LIMIT-bound (contactsLimit) — scope via search so this
        // specific contact is guaranteed inside the page regardless of dev-DB noise.
        $component = Livewire::actingAs($me)->test(Main::class)->set('search', $contact->name);

        $before = collect($component->instance()->contacts)->firstWhere('id', $contact->id);
        $this->assertNotNull($before);
        $this->assertNull($before['last_message']);
        $this->assertSame(0, $before['unread_count']);

        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'incoming after mount']);

        $component->call('refreshUnread');

        $after = collect($component->instance()->contacts)->firstWhere('id', $contact->id);
        $this->assertNotNull($after);
        $this->assertNotNull($after['last_message']);
        $this->assertSame('incoming after mount', $after['last_message']['body']);
        $this->assertSame(1, $after['unread_count']);
    }

    public function test_contact_and_channel_roots_leave_init_to_alpine_so_it_runs_once(): void
    {
        foreach (['contact', 'channel'] as $module) {
            $root = file_get_contents(resource_path("views/livewire/dashboard/{$module}.blade.php"));

            $this->assertStringContainsString("x-data=\"{$module}(", $root);
            $this->assertStringNotContainsString('x-init="init()"', $root);
        }
    }

    public function test_contact_composer_enter_and_ctrl_enter_both_ignore_ime_composition(): void
    {
        $composer = file_get_contents(resource_path('views/livewire/dashboard/contact/composer.blade.php'));

        $this->assertStringContainsString('keydown.ctrl.enter.prevent="if (!event.isComposing) sendMessage()"', $composer);
        $this->assertStringContainsString('if(!event.shiftKey && !event.isComposing){event.preventDefault();sendMessage();}', $composer);
    }

    public function test_contacts_last_message_shape_locks_body_sender_created_and_read_fields(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Message::create([
            'sender_id' => $contact->id,
            'recipient_id' => $me->id,
            'body' => 'hello there',
        ]);

        $row = collect(Livewire::actingAs($me)->test(Main::class)->instance()->contacts)
            ->firstWhere('id', $contact->id);

        $this->assertNotNull($row);
        $this->assertNotNull($row['last_message']);
        $this->assertSame('hello there', $row['last_message']['body']);
        $this->assertSame($contact->id, (int) $row['last_message']['sender_id']);
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/',
            $row['last_message']['created_at'],
        );
        $this->assertNull($row['last_message']['read_at']);
    }

    public function test_refresh_active_recomputes_messages_when_conversation_open(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'first']);

        $component = Livewire::actingAs($me)
            ->test(Main::class)
            ->call('selectContact', $contact->id);

        $this->assertCount(1, $component->instance()->messages);

        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'second incoming']);

        $component->call('refreshActive');

        $messages = $component->instance()->messages;
        $this->assertCount(2, $messages);
        $this->assertTrue(collect($messages)->contains(fn($m) => $m['body'] === 'second incoming'));
    }

    public function test_messaging_legends_render_shared_guide_and_nudge_modal(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->assertSee('messaging-badge-legend')
            ->assertSee('messaging-feature-legend')
            ->assertSee('راهنمای پیام‌رسان و گروه')
            ->assertSee('ویرایش و پاسخ')
            ->assertSee('سنجاق و نمایش')
            ->assertSee('رنگ‌آمیزی ردیف')
            ->assertSee('نشان کردن پیام')
            ->assertSee('صدا و اعلان')
            ->assertSee('مالک گروه');
    }

    public function test_contact_sidebar_renders_pin_cluster_and_order_binding(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $contact->id, 'body' => 'thread seed']);

        Livewire::actingAs($me)
            ->test(Main::class)
            ->assertSeeHtml('$store.pinned.togglePin(' . $contact->id . ', \'contact\')')
            ->assertSeeHtml('$store.sound.toggleMute(' . $contact->id . ', \'contact\')')
            ->assertSeeHtml('$store.pinned.isPinned(' . $contact->id . ', \'contact\') ? -2 : 0')
            ->assertSeeHtml('flex items-center gap-1 pointer-events-none')
            ->assertSeeHtml('font-fill rotate-45')
            ->assertSeeHtml('bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]')
            ->assertSee('push_pin')
            ->assertSeeHtml(trim(json_encode('گفتگو'), '"'))
            ->assertSeeHtml(trim(json_encode('مخاطب'), '"'))
            ->assertSeeHtml('x-data="{ tagOpen: false }"')
            ->assertSeeHtml('$store.tagged.tagBg(' . $contact->id . ', \'contact\')')
            ->assertSeeHtml('tagOpen = !tagOpen')
            ->assertSeeHtml('$store.tagged.palette')
            ->assertSeeHtml('$store.tagged.setTag(' . $contact->id . ', i, \'contact\')')
            ->assertSeeHtml('$store.tagged.clearTag(' . $contact->id . ', \'contact\')')
            ->assertSeeHtml('>palette<');
    }

    public function test_contact_message_actions_render_bookmark_button_marker_and_ring(): void
    {
        $msg = [
            'id' => 909, 'is_mine' => false, 'body' => 'x', 'body_html' => 'x',
            'can_edit' => false, 'can_delete' => false, 'sender_name' => 'S',
            'bubble_radius' => 'rounded-2xl', 'is_last' => false, 'is_edited' => false,
            'mentions_you' => false, 'is_read' => true, 'is_read_by_all' => true,
            'readers' => [], 'read_count' => 0, 'datetime' => '', 'time' => '', 'reply_to' => null,
        ];

        $html = view('livewire.dashboard.messaging.message-actions', ['msg' => $msg])->render();

        $this->assertStringContainsString("\$store.pinned.togglePin(909, 'message')", $html);
        $this->assertStringContainsString("\$store.pinned.isPinned(909, 'message')", $html);
        $this->assertStringContainsString('>bookmark<', $html);
        $this->assertStringContainsString('font-fill', $html);
        $this->assertStringContainsString('-translate-y-1/2 -translate-x-1/2', $html);
        $this->assertStringContainsString(trim(json_encode('نشان کردن'), '"'), $html);
        $this->assertStringContainsString(trim(json_encode('برداشتن نشان'), '"'), $html);

        $blade = file_get_contents(base_path('resources/views/livewire/dashboard/contact/messages.blade.php'));
        $this->assertStringContainsString("!ring-2 !ring-[var(--md-sys-color-primary)]", $blade);
        $this->assertStringContainsString("\$store.pinned.isPinned(@js(\$msg['id']), @js('message'))", $blade);
    }

    public function test_updated_attachments_dispatches_attachments_updated_self_event(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $file = UploadedFile::fake()->image('attach.jpg');

        Livewire::actingAs($me)
            ->test(Main::class)
            ->set('composer.attachments', [$file])
            ->assertDispatched('attachments-updated');
    }

    public function test_contact_sidebar_row_carries_occasion_type_for_a_contact_with_a_birthday_today(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $contact->id,
            'birthdate' => now()->subYears(30),
            'employment_status' => 'working',
        ]);

        // contacts() is now SQL-LIMIT-bound (contactsLimit) — scope via search so this
        // specific contact is guaranteed inside the page regardless of dev-DB noise.
        $sidebar = Livewire::actingAs($me)->test(Main::class)->set('search', $contact->name)->instance()->contacts();

        $row = collect($sidebar)->firstWhere('id', $contact->id);
        $this->assertSame('birthday', $row['occasion']);
    }

    public function test_contact_sidebar_row_occasion_is_null_when_no_date_matches_today(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $contact->id,
            'birthdate' => now()->subYears(30)->addDay(),
            'employment_status' => 'working',
        ]);

        $sidebar = Livewire::actingAs($me)->test(Main::class)->set('search', $contact->name)->instance()->contacts();

        $row = collect($sidebar)->firstWhere('id', $contact->id);
        $this->assertNull($row['occasion']);
    }

    public function test_presenter_shaped_sidebar_row_carries_occasion_and_renders_the_chip(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $contact->id,
            'birthdate' => now()->subYears(30),
            'employment_status' => 'working',
        ]);

        $component = Livewire::actingAs($me)->test(Main::class)->set('search', $contact->name);
        $shaped = $component->instance()->presenter->sidebar($component->instance()->contacts(), $me->id);

        $row = collect($shaped)->firstWhere('id', $contact->id);
        $this->assertSame('birthday', $row['occasion']);
        $this->assertSame('تولد', $row['occasion_tone']['label']);

        $sidebar = file_get_contents(resource_path('views/livewire/dashboard/contact/sidebar.blade.php'));
        $this->assertStringContainsString('wire:key="contact-occasion" class="flex justify-end mt-1" x-on:click.stop', $sidebar, 'the occasion footer stops clicks so badges never select the room');
        $this->assertStringContainsString('after:pointer-events-none', $sidebar, 'the ripple layer must not intercept badge clicks');
        $this->assertStringContainsString("'contact') ? -2 : {{ \$contact['occasion'] ? -1 : 0 }}", $sidebar, 'pins stay above occasions, occasions above normal rows');
    }

    public function test_occasion_contact_is_loaded_before_a_recent_chat_at_the_page_limit(): void
    {
        $prefix = 'occasion-order-' . uniqid();
        $me = User::factory()->create(['status' => 'active']);
        $recent = User::factory()->create(['status' => 'active', 'type' => 'employee', 'name' => $prefix . '-recent']);
        $birthday = User::factory()->create(['status' => 'active', 'type' => 'employee', 'name' => $prefix . '-birthday']);
        Profile::factory()->create([
            'user_id' => $birthday->id,
            'birthdate' => now()->subYears(30),
            'employment_status' => 'working',
        ]);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $recent->id, 'body' => 'recent conversation']);

        $ids = app(FetchContactsAction::class)->execute($me->id, $prefix, 'all', 1)->modelKeys();

        $this->assertSame([$birthday->id], $ids, 'with a page limit of one, the occasion contact beats the contact with a recent chat');
    }

    public function test_total_occasions_counts_only_contacts_with_an_occasion_today(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $before = Livewire::actingAs($me)->test(Main::class)->instance()->totalOccasions();

        $birthdayContact = User::factory()->create(['status' => 'active']);
        $anniversaryContact = User::factory()->create(['status' => 'active']);
        $plainContact = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $birthdayContact->id,
            'birthdate' => now()->subYears(30),
            'employment_status' => 'working',
        ]);
        Profile::factory()->create([
            'user_id' => $anniversaryContact->id,
            'start_date' => now()->subYears(3),
            'employment_status' => 'working',
        ]);
        Profile::factory()->create([
            'user_id' => $plainContact->id,
            'birthdate' => now()->subYears(30)->addDay(),
            'employment_status' => 'working',
        ]);

        $after = Livewire::actingAs($me)->test(Main::class)->instance()->totalOccasions();

        $this->assertSame($before + 2, $after);
    }

    public function test_contact_row_bakes_occasion_tone_and_org_title_into_the_shaped_array(): void
    {
        $presenter = new ContactPresenter();

        $withOccasionAndOrg = $presenter->contact([
            'id' => 1,
            'name' => 'آرش',
            'profile' => ['image' => null, 'position' => 'کارشناس'],
            'occasion' => 'birthday',
            'unit' => 'واحد فنی',
            'section' => 'شبکه',
        ], 1);

        $this->assertSame('birthday', $withOccasionAndOrg['occasion']);
        $this->assertIsArray($withOccasionAndOrg['occasion_tone']);
        $this->assertStringContainsString('tool-gold', $withOccasionAndOrg['occasion_tone']['chip']);
        $this->assertSame('تولد', $withOccasionAndOrg['occasion_tone']['label']);
        $this->assertSame('واحد فنی › شبکه', $withOccasionAndOrg['org_title'], 'org_title is built from unit › section when both are present');

        $unitOnly = $presenter->contact([
            'id' => 2, 'name' => 'X', 'profile' => ['position' => 'P'], 'occasion' => null, 'unit' => 'واحد فنی', 'section' => null,
        ], 1);
        $this->assertNull($unitOnly['occasion_tone'], 'occasion_tone is null when there is no occasion');
        $this->assertSame('واحد فنی', $unitOnly['org_title'], 'org_title drops a missing section instead of showing a bare separator');

        $blank = $presenter->contact([
            'id' => 3, 'name' => 'Y', 'profile' => ['position' => 'P'], 'occasion' => null, 'unit' => null, 'section' => null,
        ], 1);
        $this->assertSame('', $blank['org_title'], 'org_title is an empty string when neither unit nor section is set, so the tooltip stays empty');
    }

    public function test_occasion_chip_carries_the_calendar_sms_key_and_never_lets_you_greet_yourself(): void
    {
        $presenter = new ContactPresenter();
        $sender = User::factory()->create(['status' => 'active']);
        $colleague = User::factory()->create(['status' => 'active']);
        $key = 'birthday-' . $colleague->id . '-' . Jalalian::now()->getYear();
        $row = ['id' => $colleague->id, 'name' => 'X', 'profile' => ['cellphone' => '09120000000'], 'occasion' => 'birthday'];

        $this->assertSame($key, $presenter->sidebar([$row], $sender->id)[0]['sms_key'], 'the key format is the calendar CalendarPresenter::occasionSms key');
        $this->assertFalse($presenter->sidebar([$row], $colleague->id)[0]['can_sms'], 'nobody can greet themselves');
        $this->assertFalse($presenter->sidebar([['id' => 9, 'name' => 'Y', 'profile' => [], 'occasion' => null]], $sender->id)[0]['can_sms']);
        $this->assertTrue($presenter->contact($row, $sender->id)['has_cellphone']);

        $row['profile'] = [];
        $withoutPhone = $presenter->contact($row, $sender->id);
        $this->assertFalse($withoutPhone['has_cellphone']);
        $this->assertFalse($withoutPhone['can_sms']);
    }

    public function test_send_sms_action_refuses_a_second_greeting_for_the_same_occasion_key(): void
    {
        if (tenantOff('notify:sms')) {
            $this->markTestSkipped('notify:sms is off for this tenant');
        }

        $sender = User::factory()->create(['status' => 'active']);
        $colleague = User::factory()->create(['status' => 'active']);
        $key = 'anniversary-' . $colleague->id . '-' . Jalalian::now()->getYear();
        NotifyLog::audit(NotifyLog::SOURCE_CALENDAR, $sender->id, $colleague->id, '09120000000', true, null, $key);

        $this->actingAs($sender);
        $result = app(SendSmsAction::class)->execute((string) $colleague->id, app(SmsChannel::class), 'hi', NotifyLog::SOURCE_CALENDAR, $key);

        $this->assertSame('error', $result['type']);
        $this->assertSame(1, NotifyLog::where('record_id', $key)->count(), 'the refused attempt writes no new audit row');
    }

    public function test_sidebar_shows_a_load_more_button_only_past_the_default_page_size(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        User::factory()->count(35)->create(['status' => 'active']);

        $component = Livewire::actingAs($viewer)->test(Main::class);

        $component->assertSet('contactsLimit', 30)
            ->assertSeeHtml('نمایش بیشتر');

        $component->call('loadMoreContacts')
            ->assertSet('contactsLimit', 60)
            ->assertDontSeeHtml('نمایش بیشتر');
    }

    public function test_sidebar_load_more_button_is_scoped_to_the_sidebar_island(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        User::factory()->count(35)->create(['status' => 'active']);

        Livewire::actingAs($viewer)->test(Main::class)
            ->assertSeeHtml('$wire.$island(&#039;sidebar&#039;).loadMoreContacts()');
    }

    public function test_messages_load_more_button_source_is_scoped_to_the_messages_island(): void
    {
        $blade = file_get_contents(base_path('resources/views/livewire/dashboard/contact/messages.blade.php'));

        $this->assertStringContainsString('action="loadMoreMessages"', $blade);
        $this->assertStringContainsString('island="messages"', $blade);
        $this->assertStringContainsString('action="loadNewerMessages"', $blade);
        $this->assertStringContainsString('wrap="loadNewer"', $blade);
        $this->assertStringContainsString('wire:key="load-newer"', $blade);
    }

    public function test_sidebar_load_more_visibility_matches_whether_the_list_exceeds_the_page_size(): void
    {
        // visibleOnBoard() is org-wide, so this dev DB's existing active users (not just
        // ones this test creates) determine the real total — assert the invariant, not a count.
        // contacts() itself is now SQL-limited to contactsLimit, so the "is there more" signal
        // is the hasMoreContacts flag it sets via the +1 probe, not the returned array's length.
        $viewer = User::factory()->create(['status' => 'active']);
        $component = Livewire::actingAs($viewer)->test(Main::class);
        $component->instance()->contacts();
        $hasMore = $component->instance()->hasMoreContacts;

        if ($hasMore) {
            $component->assertSeeHtml('نمایش بیشتر');
        } else {
            $component->assertDontSeeHtml('نمایش بیشتر');
        }
    }

    public function test_searching_resets_the_sidebar_page_size(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        User::factory()->count(35)->create(['status' => 'active']);

        Livewire::actingAs($viewer)->test(Main::class)
            ->call('loadMoreContacts')
            ->assertSet('contactsLimit', 60)
            ->set('search', 'a')
            ->assertSet('contactsLimit', 30);
    }

    public function test_setting_filter_resets_the_sidebar_page_size(): void
    {
        $viewer = User::factory()->create(['status' => 'active']);
        User::factory()->count(35)->create(['status' => 'active']);

        Livewire::actingAs($viewer)->test(Main::class)
            ->call('loadMoreContacts')
            ->assertSet('contactsLimit', 60)
            ->call('setFilter', 'unread')
            ->assertSet('contactsLimit', 30);
    }

    public function test_contact_presenter_reply_preview_includes_message_id_for_click_to_scroll(): void
    {
        $presenter = new ContactPresenter();

        $messages = [[
            'id' => 5,
            'sender_id' => 1,
            'body' => 'reply body',
            'created_at' => now()->toDateTimeString(),
            'reply_to' => ['id' => 42, 'sender' => ['name' => 'آرش'], 'body' => 'original message'],
        ]];

        $shaped = $presenter->messages($messages, authId: 1, editTimeLimit: 600);

        $this->assertSame(42, $shaped[0]['reply_to']['id']);
    }

    public function test_contact_presenter_shared_bubble_helpers_match_channel_presenter_output(): void
    {
        $contact = new ContactPresenter();
        $channel = new ChannelPresenter();

        $this->assertSame($channel->bubbleRadius(true, false, true), $contact->bubbleRadius(true, false, true));
        $this->assertSame($channel->linkify('see https://example.com now'), $contact->linkify('see https://example.com now'));

        $attachment = [['path' => 'messages/1/a.png', 'name' => 'a.png', 'mime' => 'image/png', 'size' => 2048]];
        $this->assertSame($channel->attachments($attachment), $contact->attachments($attachment));

        $replyTo = ['id' => 7, 'sender' => ['name' => 'X'], 'body' => 'hello world'];
        $this->assertSame($channel->replyPreview($replyTo), $contact->replyPreview($replyTo));
    }

    public function test_contact_presenter_type_flags_classify_text_image_and_pdf_rows(): void
    {
        $presenter = new ContactPresenter();

        $shaped = $presenter->messages([
            ['id' => 1, 'sender_id' => 1, 'body' => 'plain text', 'created_at' => now()->toDateTimeString()],
            ['id' => 2, 'sender_id' => 1, 'body' => 'see attached', 'created_at' => now()->toDateTimeString(),
                'attachments' => [['path' => 'messages/1/a.png', 'name' => 'a.png', 'mime' => 'image/png', 'size' => 2048]]],
            ['id' => 3, 'sender_id' => 1, 'body' => '', 'created_at' => now()->toDateTimeString(),
                'attachments' => [['path' => 'messages/1/a.pdf', 'name' => 'a.pdf', 'mime' => 'application/pdf', 'size' => 2048]]],
        ], authId: 1, editTimeLimit: 600);

        $this->assertSame('t', $shaped[0]['type_flags']);
        $this->assertSame('t i', $shaped[1]['type_flags']);
        $this->assertSame('p', $shaped[2]['type_flags']);
    }

    public function test_read_only_recipient_cannot_tamper_with_locked_active_user_id_via_raw_set(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($me)->test(Main::class)
            ->set('activeUserId', $contact->id);
    }

    public function test_send_message_action_rejects_recipient_not_visible_on_board(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $inactive = User::factory()->create(['status' => 'inactive']);

        $this->actingAs($me);
        $form = Livewire::test(Main::class)->instance()->composer;
        $form->body = 'hello';

        $this->expectException(ModelNotFoundException::class);

        app(SendMessageAction::class)->execute($form, $inactive->id);
    }

    public function test_send_without_an_active_contact_is_a_silent_no_op(): void
    {
        $me = User::factory()->create(['status' => 'active']);

        $component = Livewire::actingAs($me)->test(Main::class);
        $component->set('composer.body', 'hello');

        $component->call('send');

        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_ping_typing_sets_flag_read_by_the_peer(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);
        Cache::forget("typing:dm:{$me->id}:{$peer->id}");

        Livewire::actingAs($me)->test(Main::class)
            ->call('selectContact', $peer->id)
            ->call('pingTyping');

        $this->assertTrue(Cache::get("typing:dm:{$me->id}:{$peer->id}"));

        $peerTyping = Livewire::actingAs($peer)->test(Main::class)
            ->call('selectContact', $me->id)
            ->instance()->peerTyping;

        $this->assertTrue($peerTyping);

        Cache::forget("typing:dm:{$me->id}:{$peer->id}");
    }

    public function test_ping_typing_is_async_so_it_never_queues_behind_a_reply(): void
    {
        $this->assertCount(1, (new ReflectionMethod(Main::class, 'pingTyping'))->getAttributes(Async::class));
    }

    public function test_peer_typing_is_false_without_an_open_conversation_or_expired_flag(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);

        $noConversation = Livewire::actingAs($me)->test(Main::class)->instance()->peerTyping;
        $this->assertFalse($noConversation);

        Cache::forget("typing:dm:{$peer->id}:{$me->id}");
        $noFlag = Livewire::actingAs($me)->test(Main::class)
            ->call('selectContact', $peer->id)
            ->instance()->peerTyping;
        $this->assertFalse($noFlag);
    }

    public function test_typing_with_an_empty_body_does_not_trigger_validation_errors(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($me)->test(Main::class)
            ->call('selectContact', $contact->id)
            ->set('composer.body', '')
            ->call('pingTyping')
            ->assertHasNoErrors();
    }

    public function test_sending_a_message_clears_the_senders_own_typing_flag(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);

        $connection = DB::connection();
        $connection->setTransactionManager(new class extends DatabaseTransactionsManager {
            public function addCallback($callback)
            {
                $callback();
            }
        });

        try {
            Livewire::actingAs($me)->test(Main::class)
                ->call('selectContact', $peer->id)
                ->call('pingTyping')
                ->set('composer.body', 'stopping to send this')
                ->call('send');
        } finally {
            $connection->setTransactionManager(app('db.transactions'));
        }

        $this->assertNull(Cache::get("typing:dm:{$me->id}:{$peer->id}"));
    }

    public function test_poll_digest_changes_when_a_message_arrives_and_not_for_an_unrelated_send(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $peer = User::factory()->create(['status' => 'active']);
        $stranger = User::factory()->create(['status' => 'active']);

        // PollDigestService::bump() is called from Message's model-event hooks wrapped in
        // DB::afterCommit() (correct for production, and the single source of truth covering
        // both the user-panel Actions AND ContactResource's admin edit/delete/restore — see
        // contactPattern.md's digest section), but this project's tests wrap everything in one
        // never-committed transaction (livewireTestPattern §1), so afterCommit callbacks never
        // fire here. Bump directly to test pollDigest()'s own key-scoping in isolation, and
        // separately confirm the real send() flow at least reaches the model layer without error.
        // actingAs() switches the global auth user, so re-assert it before each digest check.
        $before = Livewire::actingAs($me)->test(Main::class)->instance()->pollDigest();

        PollDigestService::bump("dm:sv:{$stranger->id}");
        $this->assertSame($before, Livewire::actingAs($me)->test(Main::class)->instance()->pollDigest());

        PollDigestService::bump("dm:sv:{$me->id}");
        $this->assertNotSame($before, Livewire::actingAs($me)->test(Main::class)->instance()->pollDigest());

        Livewire::actingAs($peer)->test(Main::class)
            ->call('selectContact', $me->id)
            ->set('composer.body', 'incoming for me')
            ->call('send')
            ->assertHasNoErrors();
    }

    public function test_refresh_active_stamp_is_stable_when_unchanged_and_moves_when_a_message_arrives(): void
    {
        $this->freezeTime();
        $me = User::factory()->create(['status' => 'active']);
        $contact = User::factory()->create(['status' => 'active']);
        Message::factory()->count(5)->create(['sender_id' => $contact->id, 'recipient_id' => $me->id]);

        $component = Livewire::actingAs($me)->test(Main::class)->call('selectContact', $contact->id);

        for ($i = 0; $i < 8; $i++) {
            $component->call('loadMoreMessages');
        }
        $component->assertSet('messagesLimit', 210);

        $component->call('refreshActive');
        $stampAfterFirst = $component->get('pollStamp');
        $this->assertNotNull($stampAfterFirst);

        $component->call('refreshActive');
        $this->assertSame($stampAfterFirst, $component->get('pollStamp'));

        Message::create(['sender_id' => $contact->id, 'recipient_id' => $me->id, 'body' => 'new one']);

        $component->call('refreshActive');
        $this->assertNotSame($stampAfterFirst, $component->get('pollStamp'));
    }

    public function test_archived_filter_lists_inactive_contact_with_message_history_and_not_under_all(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $inactive = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);
        Message::create(['sender_id' => $inactive->id, 'recipient_id' => $me->id, 'body' => 'before you left']);

        $component = Livewire::actingAs($me)->test(Main::class);

        $all = $component->instance()->contacts;
        $this->assertFalse(collect($all)->contains('id', $inactive->id));

        $archived = $component->call('setFilter', 'archived')->instance()->contacts;
        $this->assertTrue(collect($archived)->contains('id', $inactive->id));
    }

    public function test_archived_filter_lists_guest_type_contact_with_message_history(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $guest = User::factory()->create(['status' => 'active', 'type' => 'guest']);
        Message::create(['sender_id' => $me->id, 'recipient_id' => $guest->id, 'body' => 'hello guest']);

        $archived = Livewire::actingAs($me)->test(Main::class)
            ->call('setFilter', 'archived')
            ->instance()->contacts;

        $this->assertTrue(collect($archived)->contains('id', $guest->id));
    }

    public function test_archived_filter_excludes_inactive_contact_without_message_history(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $inactiveNoHistory = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);

        $component = Livewire::actingAs($me)->test(Main::class);

        $all = $component->instance()->contacts;
        $archived = $component->call('setFilter', 'archived')->instance()->contacts;

        $this->assertFalse(collect($all)->contains('id', $inactiveNoHistory->id));
        $this->assertFalse(collect($archived)->contains('id', $inactiveNoHistory->id));
    }

    public function test_archived_filter_never_includes_active_visible_contacts(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $activeContact = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        Message::create(['sender_id' => $activeContact->id, 'recipient_id' => $me->id, 'body' => 'still around']);

        $archived = Livewire::actingAs($me)->test(Main::class)
            ->call('setFilter', 'archived')
            ->instance()->contacts;

        $this->assertFalse(collect($archived)->contains('id', $activeContact->id));
    }

    public function test_archived_filter_ignores_soft_deleted_message_history(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $inactive = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);
        $message = Message::create(['sender_id' => $inactive->id, 'recipient_id' => $me->id, 'body' => 'deleted later']);
        $message->delete();

        $archived = Livewire::actingAs($me)->test(Main::class)
            ->call('setFilter', 'archived')
            ->instance()->contacts;

        $this->assertFalse(collect($archived)->contains('id', $inactive->id));
    }

    public function test_archived_filter_pagination_has_more_flag(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        foreach (range(1, 32) as $i) {
            $inactive = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);
            Message::create(['sender_id' => $inactive->id, 'recipient_id' => $me->id, 'body' => "old msg {$i}"]);
        }

        $component = Livewire::actingAs($me)->test(Main::class)->call('setFilter', 'archived');
        $component->instance()->contacts();

        $this->assertTrue($component->instance()->hasMoreContacts);

        $component->call('loadMoreContacts')->assertSet('contactsLimit', 60);
        $component->instance()->contacts();
        $this->assertFalse($component->instance()->hasMoreContacts);
    }

    public function test_archived_contacts_and_their_messages_carry_the_inactive_flag(): void
    {
        $me = User::factory()->create(['status' => 'active']);
        $gone = User::factory()->create(['status' => 'inactive', 'type' => 'employee']);
        $stays = User::factory()->create(['status' => 'active']);
        Message::create(['sender_id' => $gone->id, 'recipient_id' => $me->id, 'body' => 'farewell']);
        Message::create(['sender_id' => $stays->id, 'recipient_id' => $me->id, 'body' => 'hello']);

        $archived = Livewire::actingAs($me)->test(Main::class)->call('setFilter', 'archived')->instance()->contacts;
        $this->assertTrue(collect($archived)->firstWhere('id', $gone->id)['inactive']);

        $presenter = new ContactPresenter();
        $row = fn(bool $inactive) => [[
            'id' => 1, 'sender_id' => 2, 'body' => 'x', 'created_at' => now()->toISOString(),
            'sender' => ['name' => 'S', 'avatar' => null, 'online' => false, 'inactive' => $inactive],
        ]];

        $this->assertTrue($presenter->messages($row(true), $me->id, 600)[0]['sender_inactive']);
        $this->assertFalse($presenter->messages($row(false), $me->id, 600)[0]['sender_inactive']);
    }

    public function test_bubble_animation_delay_is_end_anchored_and_capped(): void
    {
        $rows = array_map(fn(int $id) => [
            'id' => $id, 'sender_id' => 2, 'body' => 'x', 'created_at' => now()->toISOString(),
            'sender' => ['name' => 'S', 'avatar' => null, 'online' => false],
        ], range(1, 15));

        $delays = array_column((new ContactPresenter())->messages($rows, 1, 600), 'animation_delay');

        $this->assertEquals(0, end($delays));
        $this->assertEquals(0.4, $delays[0]);
        $this->assertEquals(0.4, max($delays));
    }

    public function test_an_inactive_user_cannot_send_direct_messages(): void
    {
        $ghost = User::factory()->create(['status' => 'inactive']);
        $recipient = User::factory()->create(['status' => 'active']);
        $this->actingAs($ghost);
        $form = Livewire::test(Main::class)->instance()->composer;
        $form->body = 'hello';

        try {
            app(SendMessageAction::class)->execute($form, $recipient->id);
            $this->fail('inactive sender must be refused');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertSame(0, Message::where('sender_id', $ghost->id)->count());
    }

    private function aiUser(): User
    {
        config(['ai.gateway.key' => 'test-key', 'ai.gateway.url' => 'https://gateway.test/v1', 'ai.gateway.model' => 'Gemini-3-Flash-Preview', 'app.off' => []]);
        Http::swap(new HttpClientFactory);

        $user = User::factory()->create(['status' => 'active']);
        $this->forgetAiKeys($user);
        $this->beforeApplicationDestroyed(fn() => $this->forgetAiKeys($user));

        return $user;
    }

    private function forgetAiKeys(User $user): void
    {
        Cache::forget(Message::quotaKey($user->id));
        Cache::forget("contact:ai:busy:{$user->id}");
        Cache::forget("contact:ai:cooldown:{$user->id}");
        Cache::forget('contact:ai:down');
    }

    private function aiReply(string $answer, string $finish = 'stop'): array
    {
        return [
            'choices' => [['finish_reason' => $finish, 'message' => ['content' => json_encode(['answer' => $answer], JSON_UNESCAPED_UNICODE)]]],
            'usage' => ['total_tokens' => 42],
        ];
    }

    public function test_enhance_edit_returns_the_ai_text_and_consumes_the_daily_quota(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'salam khoobi']);
        Http::fake(['*' => Http::response($this->aiReply('سلام، امیدوارم حالتون خوب باشه'))]);

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'salam khoobi')
            ->assertReturned(fn(array $data) => $data['answer'] === 'سلام، امیدوارم حالتون خوب باشه' && $data['error'] === null && str_contains((string) $data['meter'], 'سهمیهٔ امروز'));

        $this->assertSame(1, Message::quotaUsed($me->id));
    }

    public function test_enhance_draft_rewrites_an_unsent_text_and_charges_the_same_daily_quota(): void
    {
        $me = $this->aiUser();
        Http::fake(['*' => Http::response($this->aiReply('سلام، امیدوارم حالتون خوب باشه'))]);

        $this->actingAs($me);
        $data = app(EnhanceMessageAction::class)->draft($me->id, 'salam khoobi');

        $this->assertSame('سلام، امیدوارم حالتون خوب باشه', $data['answer']);
        $this->assertNull($data['error']);
        $this->assertSame(1, Message::quotaUsed($me->id));
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_enhance_draft_rejects_empty_text_before_any_charge(): void
    {
        $me = $this->aiUser();
        Http::fake();

        $this->actingAs($me);
        $data = app(EnhanceMessageAction::class)->draft($me->id, '   ');

        $this->assertSame('question', $data['error']);
        $this->assertSame('', $data['answer']);
        Http::assertNothingSent();
        $this->assertSame(0, Message::quotaUsed($me->id));
    }

    public function test_enhance_edit_keeps_latin_digits_and_urls_exactly_as_written(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'call me']);
        $reply = 'زنگ بزن روی 0912-345-6789 یا ببین https://example.com/a?b=1';
        Http::fake(['*' => Http::response($this->aiReply($reply))]);

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'call me')
            ->assertReturned(fn(array $data) => $data['answer'] === $reply);

        $this->assertSame(1, Message::quotaUsed($me->id));
    }

    public function test_enhance_edit_never_returns_an_answer_the_edit_form_would_reject(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'long']);
        Http::fake(['*' => Http::response($this->aiReply('x' . str_repeat('م', 2500)))]);

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'long')
            ->assertReturned(fn(array $data) => mb_strlen($data['answer']) <= (int) config('ai.contact.answer_max') && str_ends_with($data['answer'], '…'));
    }

    public function test_enhance_edit_refuses_when_the_contact_ai_view_is_switched_off(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'mine']);
        Http::fake();
        config(['app.off' => ['contact:ai']]);

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'mine')
            ->assertStatus(404);

        Http::assertNothingSent();
        $this->assertSame(0, Message::quotaUsed($me->id));
    }

    public function test_enhance_edit_refuses_a_foreign_message_without_spending_quota(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $foreign = Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'not mine']);
        Http::fake();

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $foreign->id, 'not mine')
            ->assertReturned(fn(array $data) => $data['error'] === 'expired' && $data['answer'] === '');

        Http::assertNothingSent();
        $this->assertSame(0, Message::quotaUsed($me->id));
    }

    public function test_enhance_edit_refunds_the_quota_and_trips_the_breaker_on_a_dead_gateway(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'hello']);
        Http::fake(fn() => throw new ConnectionException('down'));

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'hello')
            ->assertReturned(fn(array $data) => $data['error'] === 'unreachable' && $data['answer'] === '');

        $this->assertSame(0, Message::quotaUsed($me->id));
        $this->assertTrue(Cache::has('contact:ai:down'));
    }

    public function test_enhance_edit_skips_the_gateway_when_the_daily_quota_is_spent(): void
    {
        $me = $this->aiUser();
        $peer = User::factory()->create(['status' => 'active']);
        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $peer->id, 'body' => 'hello']);
        Http::fake();
        Cache::put(Message::quotaKey($me->id), Message::quotaCap(), now()->endOfDay());

        Livewire::actingAs($me)->test(Main::class)
            ->call('enhanceEdit', $message->id, 'hello')
            ->assertReturned(fn(array $data) => $data['error'] === 'quota' && $data['answer'] === '');

        Http::assertNothingSent();
        $this->assertSame(Message::quotaCap(), Message::quotaUsed($me->id));
    }

    public function test_query_budget_per_contact_action_stays_at_the_recorded_ceiling(): void
    {
        [$me, $peer, $ids] = $this->anchorThread(40);
        $component = null;

        $this->assertQueryBudget(
            ['mount' => 10, 'open_room' => 9, 'idle_tick' => 2, 'load_older' => 2, 'mark_read' => 1, 'send' => 8],
            [
                'mount' => function () use (&$component, $me) { $component = Livewire::actingAs($me)->test(Main::class); },
                'open_room' => function () use (&$component, $peer) { $component->call('selectContact', $peer->id); },
                '_prime_stamp' => function () use (&$component) { $component->call('refreshActive'); },
                'idle_tick' => function () use (&$component) { $component->call('pollDigest')->call('refreshActive'); },
                'load_older' => function () use (&$component) { $component->call('loadMoreMessages'); },
                '_incoming' => function () use ($me, $peer) { Message::create(['sender_id' => $peer->id, 'recipient_id' => $me->id, 'body' => 'new']); },
                'mark_read' => function () use (&$component, $peer) { $component->call('markRead', $peer->id); },
                '_reply' => function () use (&$component, $ids) { $component->set('composer.replyToId', $ids[38]); },
                '_type' => function () use (&$component) { $component->set('composer.body', 'hi'); },
                'send' => function () use (&$component) { $component->call('send'); },
            ],
        );
    }
}
