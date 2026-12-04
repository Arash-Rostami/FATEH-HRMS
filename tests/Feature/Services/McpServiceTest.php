<?php

namespace Tests\Feature\Services;

use App\Livewire\Dashboard\Contact\Actions\SearchMessagesAction;
use App\Livewire\Dashboard\Contact\Actions\SendMessageAction;
use App\Livewire\Dashboard\Contact\Main;
use App\Models\Channel;
use App\Models\ChannelMessage;
use App\Models\Event;
use App\Models\EventShare;
use App\Models\Message;
use App\Models\Post;
use App\Enums\TaskActivityType;
use App\Models\Department;
use Filament\Notifications\DatabaseNotification as FilamentDatabaseNotification;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Reminder;
use App\Enums\ReservationStatus;
use App\Livewire\Dashboard\Reservation\Actions\BookAction;
use App\Models\FAQ;
use App\Models\Reservation;
use App\Models\ReservationPolicy;
use App\Models\Resource;
use App\Models\Reply;
use App\Services\Reservation\ValidationService;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Mcp\AppServer;
use App\Services\Mcp\Modules\Announce\ListPostsTool as ListAnnouncePostsTool;
use App\Services\Mcp\Modules\Announce\ReadPostTool as ReadAnnouncePostTool;
use App\Services\Mcp\Modules\Calendar\CreateEventTool;
use App\Services\Mcp\Modules\Calendar\ListEventsTool;
use App\Services\Mcp\Modules\Contact\EditMessageTool;
use App\Services\Mcp\Modules\Contact\ListContactsTool;
use App\Services\Mcp\Modules\Contact\ReadThreadTool;
use App\Services\Mcp\Modules\Contact\SearchMessagesTool;
use App\Services\Mcp\Modules\Contact\SendMessageTool;
use App\Services\Mcp\Modules\Reminder\CreateReminderTool;
use App\Services\Mcp\Modules\Faq\ListFaqTool;
use App\Services\Mcp\Modules\Faq\ReadFaqTool;
use App\Services\Mcp\Modules\Notify\ListNotificationsTool;
use App\Services\Mcp\Modules\Reminder\ListRemindersTool;
use App\Services\Mcp\Modules\Projects\CreateTaskTool as CreateProjectTaskTool;
use App\Services\Mcp\Modules\Taskboard\AddCommentTool;
use App\Services\Mcp\Modules\Projects\ListProjectsTool;
use App\Services\Mcp\Modules\Projects\ListProjectTasksTool;
use App\Services\Mcp\Modules\Projects\ReadProjectTool;
use App\Services\Mcp\Modules\Reservation\CheckAvailabilityTool;
use App\Services\Mcp\Modules\Reservation\CreateReservationTool;
use App\Services\Mcp\Modules\Reservation\ListReservationsTool;
use App\Services\Mcp\Modules\Reservation\ReadReservationTool;
use App\Services\Mcp\Modules\Taskboard\CreateTaskTool;
use App\Services\Mcp\Modules\Taskboard\ListTasksTool;
use App\Services\Mcp\Modules\Taskboard\ListTodayTasksTool;
use App\Services\Mcp\Modules\Taskboard\ReadTaskTool;
use App\Services\Mcp\Modules\Taskboard\ReadTasksheetTool;
use App\Support\TicketAccessPolicy;
use App\Services\Mcp\Modules\Ths\CreateTicketTool;
use App\Services\Mcp\Modules\Ths\ListTicketOptionsTool;
use App\Services\Mcp\Modules\Ths\ListTicketsTool;
use App\Services\Mcp\Modules\Ths\ReadTicketTool;
use App\Services\McpService;
use App\Services\ProjectTask\EventSyncService as TaskEventSyncService;
use App\Services\Reservation\EventSyncService as ReservationEventSyncService;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Testing\TestListResponse;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Sanctum\TransientToken;
use Morilog\Jalali\Jalalian;
use ReflectionClassConstant;
use ReflectionProperty;
use RuntimeException;
use App\Services\Mcp\Modules\Channel\EditMessageTool as EditChannelMessageTool;
use App\Services\Mcp\Modules\Channel\ListChannelsTool;
use App\Services\Mcp\Modules\Channel\ReadMessagesTool as ReadChannelMessagesTool;
use App\Services\Mcp\Modules\Channel\SearchMessagesTool as SearchChannelMessagesTool;
use App\Services\Mcp\Modules\Channel\SendMessageTool as SendChannelMessageTool;
use Tests\TestCase;

class McpServiceTest extends TestCase
{
    private const READ_TOOLS = ['contact_list_contacts', 'contact_read_thread', 'contact_search_messages'];

    private const CHANNEL_READ_TOOLS = ['channel_list_channels', 'channel_read_messages', 'channel_search_messages'];

    private const ALL_TOOLS = ['contact_edit_message', 'contact_list_contacts', 'contact_read_thread', 'contact_search_messages', 'contact_send_message'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        DB::beginTransaction();
        config(['cache.default' => 'array', 'cache.limiter' => 'array']);
        $this->app->forgetInstance(CacheRateLimiter::class);
        Facade::clearResolvedInstance(CacheRateLimiter::class);
    }

    protected function tearDown(): void
    {
        config(['app.off' => [], 'app.debug' => false]);
        Carbon::setTestNow();
        DB::rollBack();
        parent::tearDown();
    }

    private function useMysql(): void
    {
        $env = base_path('.env');
        if (is_file($env)) {
            $vals = [];
            foreach (explode("\n", (string)file_get_contents($env)) as $line) {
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

    private function member(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['status' => 'active', 'role' => 'user'], $attributes));
    }

    private function tokenFor(User $user, array $abilities, bool $expires = true): User
    {
        return $user->withAccessToken($user->createToken('agent-' . Str::random(6), $abilities, $expires ? now()->addDay() : null)->accessToken);
    }

    private function names(TestListResponse $list): array
    {
        $names = (fn () => Arr::pluck($this->items, 'name'))->call($list);
        sort($names);

        return $names;
    }

    private function raw(TestResponse $response): string
    {
        return (fn () => $this->content()[0] ?? 'null')->call($response);
    }

    private function payload(TestResponse $response): mixed
    {
        return json_decode($this->raw($response), true);
    }

    private function errors(TestResponse $response): array
    {
        return (fn () => $this->errors())->call($response);
    }

    private function plainToken(User $user, array $abilities, mixed $expiresAt = 'default'): string
    {
        return $user->createToken('agent-' . Str::random(6), $abilities, $expiresAt === 'default' ? now()->addDay() : $expiresAt)->plainTextToken;
    }

    private function rpc(string $method, array $params = [], ?string $token = null)
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], $token ? ['Authorization' => 'Bearer ' . $token] : []);
    }

    private function rpcSend(?string $token, int $peerId, string $body = 'over http')
    {
        return $this->rpc('tools/call', ['name' => 'contact_send_message', 'arguments' => ['peer_id' => $peerId, 'body' => $body]], $token);
    }

    private function message(User $from, User $to, string $body = 'hello'): Message
    {
        return Message::create(['sender_id' => $from->id, 'recipient_id' => $to->id, 'body' => $body]);
    }

    public function test_tool_visibility_follows_token_ability_user_state_and_tenant(): void
    {
        $this->assertSame(self::READ_TOOLS, $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['contact:read']))->tools()));
        $this->assertSame(self::ALL_TOOLS, $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['contact:read', 'contact:write']))->tools()));
        $this->assertSame(self::CHANNEL_READ_TOOLS, $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['channel:read']))->tools()));
        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['project:read']))->tools()));
        $inactive = $this->member(['status' => 'inactive']);
        $this->assertFalse($inactive->isActive());
        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($inactive, ['contact:read', 'contact:write']))->tools()));
        $this->assertSame([], $this->names(AppServer::actingAs($this->member()->withAccessToken(new TransientToken))->tools()));
        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['*']))->tools()));
        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['contact:read', 'contact:write'], false))->tools()));

        config(['app.off' => ['contact']]);

        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['contact:read', 'contact:write']))->tools()));
        $this->assertSame(['channel:read', 'channel:write', 'announce:read', 'reminder:read', 'reminder:write', 'calendar:read', 'calendar:write', 'projects:read', 'projects:write', 'taskboard:read', 'taskboard:write', 'ths:read', 'ths:write', 'reservation:read', 'reservation:write', 'faq:read', 'notify:read'], McpService::abilities());

        config(['app.off' => ['contact:mcp']]);

        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['contact:read', 'contact:write']))->tools()));
        $this->assertSame(['channel:read', 'channel:write', 'announce:read', 'reminder:read', 'reminder:write', 'calendar:read', 'calendar:write', 'projects:read', 'projects:write', 'taskboard:read', 'taskboard:write', 'ths:read', 'ths:write', 'reservation:read', 'reservation:write', 'faq:read', 'notify:read'], McpService::abilities());

        config(['app.off' => ['channel:mcp']]);

        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['channel:read', 'channel:write']))->tools()));
        $this->assertSame(['contact:read', 'contact:write', 'announce:read', 'reminder:read', 'reminder:write', 'calendar:read', 'calendar:write', 'projects:read', 'projects:write', 'taskboard:read', 'taskboard:write', 'ths:read', 'ths:write', 'reservation:read', 'reservation:write', 'faq:read', 'notify:read'], McpService::abilities());
    }

    public function test_service_exposes_the_contact_and_channel_tools_and_their_abilities(): void
    {
        $this->assertEqualsCanonicalizing([
            ListContactsTool::class,
            SearchMessagesTool::class,
            ReadThreadTool::class,
            SendMessageTool::class,
            EditMessageTool::class,
            ListChannelsTool::class,
            SearchChannelMessagesTool::class,
            ReadChannelMessagesTool::class,
            SendChannelMessageTool::class,
            EditChannelMessageTool::class,
            ListAnnouncePostsTool::class,
            ReadAnnouncePostTool::class,
            ListRemindersTool::class,
            CreateReminderTool::class,
            ListEventsTool::class,
            CreateEventTool::class,
            ListTasksTool::class,
            ListTodayTasksTool::class,
            ReadTaskTool::class,
            ReadTasksheetTool::class,
            CreateTaskTool::class,
            AddCommentTool::class,
            ListProjectsTool::class,
            ReadProjectTool::class,
            ListProjectTasksTool::class,
            CreateProjectTaskTool::class,
            ListTicketsTool::class,
            ReadTicketTool::class,
            ListTicketOptionsTool::class,
            CreateTicketTool::class,
            ListReservationsTool::class,
            ReadReservationTool::class,
            CheckAvailabilityTool::class,
            CreateReservationTool::class,
            ListFaqTool::class,
            ReadFaqTool::class,
            ListNotificationsTool::class,
        ], McpService::tools());
        $this->assertSame(['contact:read', 'contact:write', 'channel:read', 'channel:write', 'announce:read', 'reminder:read', 'reminder:write', 'calendar:read', 'calendar:write', 'projects:read', 'projects:write', 'taskboard:read', 'taskboard:write', 'ths:read', 'ths:write', 'reservation:read', 'reservation:write', 'faq:read', 'notify:read'], McpService::abilities());
        $this->assertEqualsCanonicalizing([
            'contact_list_contacts', 'contact_search_messages', 'contact_read_thread', 'contact_send_message', 'contact_edit_message',
            'channel_list_channels', 'channel_search_messages', 'channel_read_messages', 'channel_send_message', 'channel_edit_message',
            'announce_list_posts', 'announce_read_post', 'reminder_list_reminders', 'reminder_create_reminder',
            'calendar_list_events', 'calendar_create_event',
            'taskboard_list_tasks', 'taskboard_list_today_tasks', 'taskboard_read_task', 'taskboard_read_tasksheet', 'taskboard_create_task', 'taskboard_add_comment',
            'projects_list_projects', 'projects_read_project', 'projects_list_project_tasks', 'projects_create_task',
            'ths_list_tickets', 'ths_read_ticket', 'ths_list_ticket_options', 'ths_create_ticket',
            'reservation_list_reservations', 'reservation_read_reservation', 'reservation_check_availability', 'reservation_create_reservation',
            'faq_list_faq', 'faq_read_faq', 'notify_list_notifications',
        ], array_map(fn (string $tool): string => app($tool)->name(), McpService::tools()));
    }

    public function test_channel_tools_respect_membership_and_the_observer_role(): void
    {
        $owner = $this->member();
        $writer = $this->tokenFor($this->member(), ['channel:read', 'channel:write']);
        $observer = $this->tokenFor($this->member(), ['channel:read', 'channel:write']);
        $outsider = $this->tokenFor($this->member(), ['channel:read', 'channel:write']);
        $channel = Channel::factory()->create(['owner_id' => $owner->id]);
        $pivot = ['joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null, 'created_at' => now(), 'updated_at' => now()];
        $channel->memberUsers()->attach($writer->id, $pivot);
        $channel->memberUsers()->attach($observer->id, $pivot + ['role' => 'viewer']);

        $ownedByObserver = ChannelMessage::create(['channel_id' => $channel->id, 'sender_id' => $observer->id, 'body' => 'written before the silence']);

        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $channel->id, 'body' => 'hello group'])->assertOk();
        $message = ChannelMessage::where('channel_id', $channel->id)->where('sender_id', $writer->id)->firstOrFail();
        $this->assertSame('hello group', $message->body);
        $this->assertSame($message->id, (int) $channel->memberUsers()->where('users.id', $writer->id)->first()->pivot->last_read_message_id);

        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $channel->id, 'body' => "\u{200B}"])->assertHasErrors();
        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $channel->id, 'body' => "\u{200C}\u{200C} "])->assertHasErrors();
        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());

        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $channel->id, 'body' => 'reply', 'reply_to_id' => 999999999])->assertHasErrors();
        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());

        AppServer::actingAs($observer)->tool(SendChannelMessageTool::class, ['channel_id' => $channel->id, 'body' => 'muted'])->assertHasErrors()->assertSee('Not available.');
        AppServer::actingAs($outsider)->tool(SendChannelMessageTool::class, ['channel_id' => $channel->id, 'body' => 'intruder'])->assertHasErrors()->assertSee('Not available.');
        $this->assertSame(2, ChannelMessage::where('channel_id', $channel->id)->count());

        AppServer::actingAs($observer)->tool(ReadChannelMessagesTool::class, ['channel_id' => $channel->id])->assertOk()->assertSee('hello group');
        AppServer::actingAs($outsider)->tool(ReadChannelMessagesTool::class, ['channel_id' => $channel->id])->assertOk()->assertDontSee('hello group');

        $matchQueries = 0;
        DB::listen(function ($query) use (&$matchQueries) {
            if (stripos($query->sql, 'match(body)') !== false) {
                $matchQueries++;
            }
        });
        AppServer::actingAs($outsider)->tool(SearchChannelMessagesTool::class, ['channel_id' => $channel->id, 'query' => 'hello'])->assertOk();
        $this->assertSame(0, $matchQueries);
        AppServer::actingAs($observer)->tool(SearchChannelMessagesTool::class, ['channel_id' => $channel->id, 'query' => 'hello'])->assertOk();
        $this->assertGreaterThan(0, $matchQueries);

        AppServer::actingAs($observer)->tool(EditChannelMessageTool::class, ['message_id' => $ownedByObserver->id, 'body' => 'changed while silenced'])->assertOk();
        $this->assertSame('written before the silence', $ownedByObserver->fresh()->body);
        AppServer::actingAs($writer)->tool(EditChannelMessageTool::class, ['message_id' => $message->id, 'body' => 'edited group'])->assertOk();
        $this->assertSame('edited group', $message->fresh()->body);
    }

    public function test_contact_send_rejects_a_reply_target_outside_the_conversation(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read', 'contact:write']);
        $peer = $this->member();
        $stranger = $this->member();
        $foreign = $this->message($stranger, $peer, 'not yours');

        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'reply', 'reply_to_id' => $foreign->id])->assertHasErrors();
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_channel_tools_stay_inside_their_channel_and_skip_deleted_channels_and_receipts_do_not_cross_modules(): void
    {
        $owner = $this->member();
        $writer = $this->tokenFor($this->member(), ['channel:read', 'channel:write', 'contact:read', 'contact:write']);
        $peer = $this->member();
        $pivot = ['joined_at' => now(), 'entered_at' => now(), 'last_read_message_id' => null, 'created_at' => now(), 'updated_at' => now()];
        $first = Channel::factory()->create(['owner_id' => $owner->id]);
        $second = Channel::factory()->create(['owner_id' => $owner->id]);
        $first->memberUsers()->attach($writer->id, $pivot);
        $second->memberUsers()->attach($writer->id, $pivot);
        $inSecond = ChannelMessage::create(['channel_id' => $second->id, 'sender_id' => $owner->id, 'body' => 'only in second']);

        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $first->id, 'body' => 'cross reply', 'reply_to_id' => $inSecond->id])->assertHasErrors();
        $this->assertSame(0, ChannelMessage::where('channel_id', $first->id)->count());

        $one = ChannelMessage::create(['channel_id' => $first->id, 'sender_id' => $owner->id, 'body' => 'page one']);
        $two = ChannelMessage::create(['channel_id' => $first->id, 'sender_id' => $owner->id, 'body' => 'page two']);
        $three = ChannelMessage::create(['channel_id' => $first->id, 'sender_id' => $owner->id, 'body' => 'page three']);

        AppServer::actingAs($writer)->tool(ReadChannelMessagesTool::class, ['channel_id' => $first->id, 'before_id' => $three->id])->assertOk()->assertSee('page one')->assertSee('page two')->assertDontSee('page three')->assertDontSee('only in second');

        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $first->id, 'body' => 'same text', 'request_id' => 'shared-req-1'])->assertOk();
        AppServer::actingAs($writer)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'same text', 'request_id' => 'shared-req-1'])->assertHasErrors();
        $this->assertSame(0, Message::where('sender_id', $writer->id)->count());

        $first->delete();

        AppServer::actingAs($writer)->tool(ReadChannelMessagesTool::class, ['channel_id' => $first->id])->assertOk()->assertDontSee('page one');
        AppServer::actingAs($writer)->tool(SendChannelMessageTool::class, ['channel_id' => $first->id, 'body' => 'into a deleted channel'])->assertHasErrors();
        $this->assertSame(0, ChannelMessage::where('body', 'into a deleted channel')->count());
    }

    public function test_read_only_token_cannot_call_write_tools_directly(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $message = $this->message($me, $peer, 'original');

        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'nope'])->assertHasErrors();
        AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => $message->id, 'body' => 'changed'])->assertHasErrors();

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
        $this->assertSame('original', $message->fresh()->body);
    }

    public function test_deactivated_user_and_session_token_are_refused_on_direct_calls(): void
    {
        $peer = $this->member();
        $inactiveUser = $this->member(['status' => 'inactive']);
        $this->assertFalse($inactiveUser->isActive());
        $inactive = $this->tokenFor($inactiveUser, ['contact:read']);
        $session = $this->member()->withAccessToken(new TransientToken);

        AppServer::actingAs($inactive)->tool(ListContactsTool::class)->assertHasErrors();
        AppServer::actingAs($session)->tool(ListContactsTool::class)->assertHasErrors();
        AppServer::actingAs($session)->tool(ReadThreadTool::class, ['peer_id' => $peer->id])->assertHasErrors();
    }

    public function test_wildcard_and_non_expiring_tokens_are_refused_on_direct_calls(): void
    {
        $peer = $this->member();

        foreach ([$this->tokenFor($this->member(), ['*']), $this->tokenFor($this->member(), ['contact:read', 'contact:write'], false)] as $token) {
            AppServer::actingAs($token)->tool(ListContactsTool::class)->assertHasErrors();
            AppServer::actingAs($token)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'nope'])->assertHasErrors();
            $this->assertSame(0, Message::where('sender_id', $token->id)->count());
        }
    }

    public function test_list_contacts_returns_directory_rows_with_unread_counts(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $this->message($peer, $me);
        $this->message($peer, $me);

        $rows = collect($this->payload(AppServer::actingAs($me)->tool(ListContactsTool::class, ['filter' => 'unread'])))->keyBy('id');

        $this->assertSame(2, $rows[$peer->id]['unread_count']);
        $this->assertSame(['id', 'name', 'position', 'unread_count', 'last_message_id'], array_keys($rows[$peer->id]));
    }

    public function test_unfiltered_list_never_contains_the_token_owner_even_when_limited(): void
    {
        $me = $this->tokenFor($this->member(['name' => 'Zqxv Owner']), ['contact:read']);
        $peer = $this->member(['name' => 'Zqxv Peer']);
        $this->message($peer, $peer);
        $this->message($me, $me);

        $raw = $this->raw(AppServer::actingAs($me)->tool(ListContactsTool::class, ['search' => 'Zqxv', 'limit' => 1]));
        $unlimited = $this->payload(AppServer::actingAs($me)->tool(ListContactsTool::class, ['search' => 'Zqxv']));

        $this->assertStringStartsWith('[', $raw);
        $this->assertTrue(array_is_list(json_decode($raw, true)));
        $this->assertSame([$peer->id], array_column(json_decode($raw, true), 'id'));
        $this->assertSame([$peer->id], array_column($unlimited, 'id'));
    }

    public function test_threads_never_cross_between_other_users_and_self_peers_are_refused(): void
    {
        $a = $this->tokenFor($this->member(), ['contact:read']);
        $b = $this->member();
        $c = $this->member();
        $this->message($b, $c, 'secret between b and c');

        $this->assertSame([], $this->payload(AppServer::actingAs($a)->tool(ReadThreadTool::class, ['peer_id' => $b->id])));
        $this->assertSame([], $this->payload(AppServer::actingAs($a)->tool(ReadThreadTool::class, ['peer_id' => $c->id])));
        AppServer::actingAs($a)->tool(ReadThreadTool::class, ['peer_id' => $a->id])->assertHasErrors();
        AppServer::actingAs($a)->tool(SearchMessagesTool::class, ['peer_id' => $a->id, 'query' => 'secret'])->assertHasErrors();
    }

    public function test_search_caps_every_snippet_at_eighty_characters(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $this->mock(SearchMessagesAction::class, fn ($mock) => $mock->shouldReceive('execute')->once()->with($peer->id, 'secret', $me->id)->andReturn([
            ['id' => 1, 'body' => str_repeat('é', 77) . '...', 'time' => 'now', 'sender_name' => 'x', 'is_mine' => true],
            ['id' => 2, 'body' => str_repeat('b', 200), 'time' => 'now', 'sender_name' => 'x', 'is_mine' => false],
        ]));

        $rows = $this->payload(AppServer::actingAs($me)->tool(SearchMessagesTool::class, ['peer_id' => $peer->id, 'query' => 'secret']));

        $this->assertSame([80, 80], array_map(fn (array $row) => mb_strlen($row['body']), $rows));
        $this->assertSame(['id', 'body', 'time', 'sender_name', 'is_mine'], array_keys($rows[0]));
    }

    public function test_search_scopes_both_fulltext_queries_to_the_viewer_and_peer_in_both_directions(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            if (stripos($query->sql, 'match(body)') !== false) {
                $queries[] = $query;
            }
        });

        AppServer::actingAs($me)->tool(SearchMessagesTool::class, ['peer_id' => $peer->id, 'query' => 'secret'])->assertOk();

        $this->assertNotEmpty($queries);
        foreach ($queries as $query) {
            $this->assertStringContainsString('`sender_id` = ? and `recipient_id` = ? and MATCH(body) AGAINST(? IN BOOLEAN MODE)', $query->sql);
            $this->assertSame('+secret*', $query->bindings[2]);
        }
        $pairs = array_unique(array_map(fn ($query): string => $query->bindings[0] . '>' . $query->bindings[1], $queries));
        sort($pairs);
        $expected = [$me->id . '>' . $peer->id, $peer->id . '>' . $me->id];
        sort($expected);
        $this->assertSame($expected, $pairs);
    }

    public function test_read_thread_pages_back_with_before_id_without_overlap(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $ids = [];
        foreach (range(1, 6) as $i) {
            $ids[] = ($i % 2 ? $this->message($peer, $me, "m{$i}") : $this->message($me, $peer, "m{$i}"))->id;
        }

        $first = $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id, 'limit' => 3]));
        $second = $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id, 'limit' => 3, 'before_id' => $first[0]['id']]));

        $this->assertSame(array_slice($ids, 3, 3), array_column($first, 'id'));
        $this->assertSame(array_slice($ids, 0, 3), array_column($second, 'id'));
    }

    public function test_numeric_string_ids_and_limits_are_rejected(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read', 'contact:write']);
        $peer = $this->member();
        $message = $this->message($me, $peer, 'original');

        AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => (string) $peer->id])->assertHasErrors();
        AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id, 'before_id' => '5'])->assertHasErrors();
        AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id, 'limit' => '3'])->assertHasErrors();
        AppServer::actingAs($me)->tool(SearchMessagesTool::class, ['peer_id' => (string) $peer->id, 'query' => 'original'])->assertHasErrors();
        AppServer::actingAs($me)->tool(ListContactsTool::class, ['limit' => '3'])->assertHasErrors();
        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => (string) $peer->id, 'body' => 'nope'])->assertHasErrors();
        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'nope', 'reply_to_id' => (string) $message->id])->assertHasErrors();
        AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => (string) $message->id, 'body' => 'changed'])->assertHasErrors();

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
        $this->assertSame('original', $message->fresh()->body);
    }

    public function test_read_thread_caps_rows_maps_fields_and_never_marks_read(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        foreach (range(1, 30) as $i) {
            $this->message($i % 2 ? $peer : $me, $i % 2 ? $me : $peer, "note {$i}");
        }

        $rows = $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id]));

        $this->assertCount(25, $rows);
        $this->assertSame('note 30', $rows[24]['body']);
        $this->assertSame('me', $rows[24]['from']);
        $this->assertSame('peer', $rows[23]['from']);
        $this->assertSame(['id', 'from', 'body', 'created_at', 'is_edited', 'reply_to_id', 'attachment_count'], array_keys($rows[0]));
        $this->assertSame(0, Message::where('recipient_id', $me->id)->whereNotNull('read_at')->count());
        $this->assertCount(3, $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id, 'limit' => 3])));
    }

    public function test_read_thread_cuts_an_oversized_multibyte_body_at_two_thousand_characters(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $this->message($peer, $me, str_repeat('ب', 2100));

        $rows = $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id]));

        $this->assertSame(2000, mb_strlen($rows[0]['body']));
        $this->assertSame(str_repeat('ب', 2000), $rows[0]['body']);
    }

    public function test_send_creates_one_message_and_refuses_self_and_bad_bodies(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();

        $result = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => '  hi there ']));

        $message = Message::findOrFail($result['id']);
        $this->assertSame($me->id, $message->sender_id);
        $this->assertSame($peer->id, $message->recipient_id);
        $this->assertSame('hi there', $message->body);
        $this->assertSame(1, Message::where('sender_id', $me->id)->count());

        foreach ([['peer_id' => $me->id, 'body' => 'self'], ['peer_id' => $peer->id, 'body' => '   '],['peer_id' => $peer->id, 'body' => str_repeat('a', 2001)]] as $arguments) {
            AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments)->assertHasErrors();
        }

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
    }

    public function test_blank_string_arguments_behave_like_omitted_ones_and_never_store_a_receipt(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write', 'contact:read']);
        $peer = $this->member();
        $send = fn (string $body) => $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => $body, 'request_id' => '']));

        $first = $send('one');
        $second = $send('two');

        $this->assertNotSame($first['id'], $second['id']);
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
        $this->assertSame(0, DB::table('mcp_send_receipts')->where('user_id', $me->id)->count());
        $this->assertIsArray($this->payload(AppServer::actingAs($me)->tool(ListContactsTool::class, ['limit' => '', 'search' => ''])));
    }

    public function test_send_with_a_repeated_request_id_returns_the_original_message_and_sends_once(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $call = fn (string $requestId) => $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => $requestId]));

        $first = $call('retry-key-0001');
        $replay = $call('retry-key-0001');
        $other = $call('retry-key-0002');

        $this->assertSame($first, $replay);
        $this->assertNotSame($first['id'], $other['id']);
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'x', 'request_id' => 'short'])->assertHasErrors();
        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'x', 'request_id' => 'bad key with spaces'])->assertHasErrors();
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
    }

    public function test_replay_after_the_message_was_deleted_returns_the_receipt_and_never_recreates_it(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $arguments = ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => 'retry-key-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments));
        Message::findOrFail($first['id'])->delete();
        $replay = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments));

        $this->assertSame($first, $replay);
        $this->assertSame(1, Message::withTrashed()->where('sender_id', $me->id)->count());
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_replay_after_the_peer_was_archived_returns_the_receipt_without_a_new_write(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $arguments = ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => 'retry-key-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments));
        $peer->forceFill(['status' => 'inactive'])->save();
        $this->assertFalse($peer->fresh()->isActive());
        $replay = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments));

        $this->assertSame($first, $replay);
        $this->assertSame(1, Message::withTrashed()->where('sender_id', $me->id)->count());
    }

    public function test_request_id_reused_for_a_different_peer_body_or_reply_target_is_rejected(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $otherPeer = $this->member();
        $original = ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => 'retry-key-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $original));

        foreach ([['peer_id' => $otherPeer->id], ['body' => 'a different body'], ['reply_to_id' => $first['id']]] as $change) {
            $response = AppServer::actingAs($me)->tool(SendMessageTool::class, array_merge($original, $change));
            $this->assertSame(['This request_id was already used for a different message.'], $this->errors($response));
        }

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
        $this->assertSame($first, $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $original)));
    }

    public function test_the_same_request_id_from_two_senders_keeps_independent_receipts(): void
    {
        $a = $this->tokenFor($this->member(), ['contact:write']);
        $b = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $arguments = ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => 'retry-key-0001'];

        $fromA = $this->payload(AppServer::actingAs($a)->tool(SendMessageTool::class, $arguments));
        $fromB = $this->payload(AppServer::actingAs($b)->tool(SendMessageTool::class, $arguments));

        $this->assertNotSame($fromA['id'], $fromB['id']);
        $this->assertSame($a->id, Message::findOrFail($fromA['id'])->sender_id);
        $this->assertSame($b->id, Message::findOrFail($fromB['id'])->sender_id);
        $this->assertSame($fromA, $this->payload(AppServer::actingAs($a)->tool(SendMessageTool::class, $arguments)));
    }

    public function test_request_ids_that_differ_only_in_case_are_different_sends(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $call = fn (string $requestId) => $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'same text', 'request_id' => $requestId]));

        $upper = $call('Send-0001');
        $lower = $call('send-0001');

        $this->assertNotSame($upper['id'], $lower['id']);
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
        $this->assertSame($upper, $call('Send-0001'));
        $this->assertSame($lower, $call('send-0001'));
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
    }

    public function test_a_failed_send_leaves_no_receipt_and_the_same_request_id_then_sends_fresh(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $archived = $this->member(['status' => 'inactive']);

        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $archived->id, 'body' => 'once', 'request_id' => 'retry-key-0001'])->assertHasErrors(['Not available.']);

        $this->assertSame(0, DB::table('mcp_send_receipts')->where('user_id', $me->id)->count());
        $this->assertSame(0, Message::where('sender_id', $me->id)->count());

        $retry = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => 'retry-key-0001']));

        $this->assertSame([$retry['id']], Message::where('sender_id', $me->id)->pluck('id')->all());
        $this->assertSame(1, DB::table('mcp_send_receipts')->where('user_id', $me->id)->where('message_id', $retry['id'])->count());
    }

    public function test_a_receipt_older_than_a_day_is_pruned_and_the_request_id_sends_a_new_message(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $arguments = ['peer_id' => $peer->id, 'body' => 'once', 'request_id' => 'retry-key-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments));
        Carbon::setTestNow(now()->addHours(25));
        $second = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, $arguments));

        $this->assertNotSame($first['id'], $second['id']);
        $this->assertSame(2, Message::where('sender_id', $me->id)->count());
        $this->assertSame([$second['id']], DB::table('mcp_send_receipts')->where('user_id', $me->id)->pluck('message_id')->all());
    }

    public function test_send_to_missing_and_archived_recipients_returns_the_same_error_and_creates_nothing(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $archived = $this->member(['status' => 'inactive']);
        $this->assertFalse($archived->isActive());

        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => User::max('id') + 1000, 'body' => 'hello'])->assertHasErrors(['Not available.']);
        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $archived->id, 'body' => 'hello'])->assertHasErrors(['Not available.']);

        $this->assertSame(0, Message::where('sender_id', $me->id)->count());
    }

    public function test_plain_text_with_angle_brackets_is_stored_and_read_back_unchanged(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read', 'contact:write']);
        $peer = $this->member();
        $text = 'price <5000 and a<b ok';

        $sent = $this->payload(AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => $text]));
        $rows = $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id]));

        $this->assertSame($text, Message::findOrFail($sent['id'])->body);
        $this->assertSame([$text], array_column($rows, 'body'));
    }

    public function test_a_viewer_never_sees_a_third_party_thread_even_when_sharing_a_peer_with_it(): void
    {
        $a = $this->tokenFor($this->member(), ['contact:read']);
        $b = $this->member();
        $c = $this->member();
        $own = $this->message($a, $c, 'a to c');
        $this->message($c, $a, 'c to a');
        $this->message($b, $c, 'b to c');
        $this->message($c, $b, 'c to b');

        $rows = $this->payload(AppServer::actingAs($a)->tool(ReadThreadTool::class, ['peer_id' => $b->id]));

        $this->assertSame([], $rows);
        $this->assertSame(['a to c', 'c to a'], array_column($this->payload(AppServer::actingAs($a)->tool(ReadThreadTool::class, ['peer_id' => $c->id])), 'body'));
        $this->assertNotContains($own->id, array_column($rows, 'id'));
    }

    public function test_a_soft_deleted_message_is_absent_from_read_thread(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:read']);
        $peer = $this->member();
        $kept = $this->message($me, $peer, 'kept');
        $gone = $this->message($peer, $me, 'gone');
        $gone->delete();

        $rows = $this->payload(AppServer::actingAs($me)->tool(ReadThreadTool::class, ['peer_id' => $peer->id]));

        $this->assertSame([$kept->id], array_column($rows, 'id'));
    }

    public function test_every_tool_ability_starts_with_its_module_key(): void
    {
        foreach (McpService::modules() as $module) {
            foreach ($module->tools() as $class) {
                $this->assertStringStartsWith($module->key() . ':', app($class)->ability());
            }
        }
    }

    public function test_the_thirty_first_authenticated_call_within_a_minute_is_throttled(): void
    {
        Carbon::setTestNow(now());
        $token = $this->plainToken($this->member(), ['contact:read']);

        foreach (range(1, 30) as $ignored) {
            $this->rpc('tools/list', [], $token)->assertOk();
        }

        $this->rpc('tools/list', [], $token)->assertStatus(429);
    }

    public function test_oversized_raw_bodies_are_refused(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $own = $this->message($me, $peer, 'original');
        $body = '<b>' . str_repeat('a', 1998) . '</b>';

        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => $body])->assertHasErrors();
        AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => $own->id, 'body' => $body])->assertHasErrors();

        $this->assertSame(1, Message::where('sender_id', $me->id)->count());
        $this->assertSame('original', $own->fresh()->body);
    }

    public function test_write_budget_is_ten_per_minute_across_tools_and_tokens_of_one_user(): void
    {
        $user = $this->member();
        $a = $this->tokenFor(User::find($user->id), ['contact:write']);
        $b = $this->tokenFor(User::find($user->id), ['contact:write']);
        $peer = $this->member();
        $own = $this->message($user, $peer, 'original');
        $send = fn (User $token) => AppServer::actingAs($token)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'ping']);

        foreach (range(1, 4) as $ignored) {
            $send($a)->assertOk();
        }
        foreach (range(1, 3) as $ignored) {
            AppServer::actingAs($a)->tool(EditMessageTool::class, ['message_id' => $own->id, 'body' => 'edited'])->assertOk();
        }
        foreach (range(1, 3) as $ignored) {
            $send($b)->assertOk();
        }

        $send($b)->assertHasErrors();
        $send($a)->assertHasErrors();
        AppServer::actingAs($a)->tool(EditMessageTool::class, ['message_id' => $own->id, 'body' => 'blocked'])->assertHasErrors();

        $this->assertSame(8, Message::where('sender_id', $user->id)->count());
        $this->assertSame('edited', $own->fresh()->body);
    }

    public function test_edit_window_matches_the_contact_ui_default(): void
    {
        $this->assertSame(
            (new ReflectionProperty(Main::class, 'editTimeLimit'))->getDefaultValue(),
            (new ReflectionClassConstant(EditMessageTool::class, 'EDIT_WINDOW_SECONDS'))->getValue()
        );
    }

    public function test_edit_window_closes_at_six_hundred_seconds(): void
    {
        Carbon::setTestNow(Carbon::parse('2030-01-01 12:00:00'));
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $inside = $this->message($me, $peer, 'inside');
        $outside = $this->message($me, $peer, 'outside');
        Message::whereKey($inside->id)->update(['created_at' => now()->subSeconds(599)]);
        Message::whereKey($outside->id)->update(['created_at' => now()->subSeconds(601)]);
        $edit = fn (Message $m) => $this->payload(AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => $m->id, 'body' => 'changed']));

        $this->assertSame(['ok' => true], $edit($inside));
        $this->assertSame(['ok' => false], $edit($outside));
        $this->assertSame('changed', $inside->fresh()->body);
        $this->assertSame('outside', $outside->fresh()->body);
    }

    public function test_public_error_strings_are_exact_and_unchanged_by_debug_mode(): void
    {
        $reader = $this->tokenFor($this->member(), ['contact:read']);
        $writer = $this->tokenFor($this->member(), ['contact:write']);

        foreach ([false, true] as $debug) {
            config(['app.debug' => $debug]);

            $this->assertSame(['Not available.'], $this->errors(AppServer::actingAs($writer)->tool(SendMessageTool::class, ['peer_id' => User::max('id') + 1000, 'body' => 'hello'])));
            $this->assertSame(['Tool [contact_send_message] not found.'], $this->errors(AppServer::actingAs($reader)->tool(SendMessageTool::class, ['peer_id' => 5, 'body' => 'hello'])));
            $this->assertSame(['Tool [contact_edit_message] not found.'], $this->errors(AppServer::actingAs($reader)->tool(EditMessageTool::class, ['message_id' => 5, 'body' => 'hello'])));
        }

        $this->actingAs($reader);
        $denied = app(SendMessageTool::class)->handle(new Request(['peer_id' => 5, 'body' => 'hello']));

        $this->assertTrue($denied->isError());
        $this->assertSame('Tool unavailable.', (string) $denied->content());

        $this->mock(SendMessageAction::class, fn ($mock) => $mock->shouldReceive('create')->andThrow(new RuntimeException('leak-secret-text')));

        foreach ([false, true] as $debug) {
            config(['app.debug' => $debug]);

            $this->assertSame(['Something went wrong.'], $this->errors(AppServer::actingAs($writer)->tool(SendMessageTool::class, ['peer_id' => 123456789, 'body' => 'boom'])));
        }
    }

    public function test_audit_line_holds_only_metadata_and_a_failure_logs_only_the_exception_class(): void
    {
        Log::spy();
        $me = $this->tokenFor($this->member(), ['contact:read', 'contact:write']);
        $peer = $this->member();
        $this->mock(SearchMessagesAction::class, fn ($mock) => $mock->shouldReceive('execute')->once()->andReturn([]));

        AppServer::actingAs($me)->tool(SearchMessagesTool::class, ['peer_id' => $peer->id, 'query' => 'confidential-query'])->assertOk();

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context = []) use ($me, $peer): bool {
            return $message === 'mcp.tool'
                && array_keys($context) === ['user_id', 'token_id', 'tool', 'outcome', 'target', 'rows', 'ms']
                && $context['user_id'] === $me->id
                && $context['token_id'] === $me->currentAccessToken()->id
                && $context['tool'] === 'contact_search_messages'
                && $context['outcome'] === 'ok'
                && $context['target'] === ['peer_id' => $peer->id]
                && $context['rows'] === 0
                && !str_contains(json_encode($context), 'confidential-query');
        })->once();

        $this->mock(SendMessageAction::class, fn ($mock) => $mock->shouldReceive('create')->andThrow(new RuntimeException('leak-secret-text')));
        AppServer::actingAs($me)->tool(SendMessageTool::class, ['peer_id' => $peer->id, 'body' => 'private-body'])->assertHasErrors(['Something went wrong.']);

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context = []) use ($me): bool {
            return $message === 'mcp.tool.failed'
                && array_keys($context) === ['user_id', 'token_id', 'tool', 'exception']
                && $context['user_id'] === $me->id
                && $context['exception'] === RuntimeException::class
                && !str_contains(json_encode($context), 'leak-secret-text')
                && !str_contains(json_encode($context), 'private-body');
        })->once();
        Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context = []) => $message === 'mcp.tool'
            && $context['outcome'] === 'failed'
            && !str_contains(json_encode($context), 'private-body'))->once();
    }

    public function test_http_route_serves_a_valid_token_and_refuses_expired_revoked_and_missing_tokens(): void
    {
        $user = $this->member();
        $peer = $this->member();
        $this->message($peer, $user);
        $read = $this->plainToken($user, ['contact:read']);
        $write = $this->plainToken($user, ['contact:read', 'contact:write']);

        $list = $this->rpc('tools/list', [], $read);
        $call = $this->rpc('tools/call', ['name' => 'contact_list_contacts', 'arguments' => ['filter' => 'unread']], $read);

        $list->assertOk();
        $this->assertEqualsCanonicalizing(self::READ_TOOLS, $list->json('result.tools.*.name'));
        $call->assertOk();
        $this->assertNotTrue($call->json('result.isError'));
        $this->assertSame([$peer->id], array_column(json_decode($call->json('result.content.0.text'), true), 'id'));
        $this->rpcSend($write, $peer->id)->assertOk();
        $this->assertSame(1, Message::where('sender_id', $user->id)->count());

        $expired = $this->plainToken($user, ['contact:read', 'contact:write'], now()->subMinute());
        $revoked = $this->plainToken($user, ['contact:read', 'contact:write']);
        $user->tokens()->where('id', (int) Str::before($revoked, '|'))->delete();

        $this->rpc('tools/list', [], $expired)->assertUnauthorized();
        $this->rpcSend($expired, $peer->id)->assertUnauthorized();
        $this->rpc('tools/list', [], $revoked)->assertUnauthorized();
        $this->rpcSend($revoked, $peer->id)->assertUnauthorized();
        $this->rpc('tools/list')->assertUnauthorized();
        $this->rpcSend(null, $peer->id)->assertUnauthorized();
        $this->assertSame(1, Message::where('sender_id', $user->id)->count());
    }

    public function test_server_display_name_falls_back_to_the_tenant_key_when_the_english_name_is_blank(): void
    {
        $token = $this->plainToken($this->member(), ['contact:read']);

        config(['app.name_en' => 'WinterrA']);
        $this->assertSame('WinterrA Agent Access', $this->rpc('initialize', [], $token)->json('result.serverInfo.name'));

        config(['app.name_en' => '', 'app.tenant' => 'persol']);
        $this->assertSame('persol Agent Access', $this->rpc('initialize', [], $token)->json('result.serverInfo.name'));

        config(['app.version' => 'β.test']);
        $this->assertSame('β.test', $this->rpc('initialize', [], $token)->json('result.serverInfo.version'));
    }

    public function test_http_route_is_blocked_when_the_mcp_module_is_off_for_the_tenant(): void
    {
        $user = $this->member();
        $peer = $this->member();
        $write = $this->plainToken($user, ['contact:read', 'contact:write']);
        config(['app.off' => ['mcp']]);

        $this->rpc('tools/list', [], $write)->assertNotFound();
        $this->rpcSend($write, $peer->id)->assertNotFound();
        $this->assertSame(0, Message::where('sender_id', $user->id)->count());
    }

    public function test_http_write_token_cannot_call_a_tool_of_a_tenant_disabled_module(): void
    {
        $user = $this->member();
        $peer = $this->member();
        $write = $this->plainToken($user, ['contact:read', 'contact:write']);
        config(['app.off' => ['contact']]);

        $response = $this->rpcSend($write, $peer->id);

        $response->assertStatus(400);
        $this->assertSame(-32602, $response->json('error.code'));
        $this->assertSame('Tool [contact_send_message] not found.', $response->json('error.message'));
        $this->assertNull($response->json('result'));
        $this->assertSame(0, Message::where('sender_id', $user->id)->count());
    }

    public function test_edit_to_an_archived_peer_is_refused(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $archived = $this->member(['status' => 'inactive']);
        $this->assertFalse($archived->isActive());
        $own = $this->message($me, $archived, 'original');

        $this->assertSame(['ok' => false], $this->payload(AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => $own->id, 'body' => 'changed'])));
        $this->assertSame('original', $own->fresh()->body);
    }

    public function test_edit_changes_only_own_in_window_messages(): void
    {
        $me = $this->tokenFor($this->member(), ['contact:write']);
        $peer = $this->member();
        $own = $this->message($me, $peer, 'mine');
        $theirs = $this->message($peer, $me, 'theirs');
        $deleted = $this->message($me, $peer, 'gone');
        $deleted->delete();
        $expired = $this->message($me, $peer, 'old');
        Message::whereKey($expired->id)->update(['created_at' => now()->subSeconds(700)]);

        $edit = fn (Message $m) => $this->payload(AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => $m->id, 'body' => 'changed']));

        $this->assertSame(['ok' => true], $edit($own));
        $this->assertSame('changed', $own->fresh()->body);
        $this->assertTrue((bool) $own->fresh()->is_edited);

        foreach ([$theirs, $deleted, $expired] as $untouched) {
            $this->assertSame(['ok' => false], $edit($untouched));
        }

        $this->assertSame('theirs', $theirs->fresh()->body);
        $this->assertSame('old', $expired->fresh()->body);
        AppServer::actingAs($me)->tool(EditMessageTool::class, ['message_id' => $own->id, 'body' => ' '])->assertHasErrors();
    }

    public function test_new_modules_register_their_tools_and_only_verbs_they_own(): void
    {
        $this->assertSame(['contact:read', 'contact:write', 'channel:read', 'channel:write', 'announce:read', 'reminder:read', 'reminder:write', 'calendar:read', 'calendar:write', 'projects:read', 'projects:write', 'taskboard:read', 'taskboard:write', 'ths:read', 'ths:write', 'reservation:read', 'reservation:write', 'faq:read', 'notify:read'], McpService::abilities());
        $this->assertNotContains('announce:write', McpService::abilities());
        $this->assertSame(['announce_list_posts', 'announce_read_post'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['announce:read']))->tools()));
        $this->assertSame(['reminder_create_reminder', 'reminder_list_reminders'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['reminder:read', 'reminder:write']))->tools()));
        $this->assertSame(['calendar_create_event', 'calendar_list_events'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['calendar:read', 'calendar:write']))->tools()));
        $this->assertSame(['projects_create_task', 'projects_list_project_tasks', 'projects_list_projects', 'projects_read_project'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['projects:read', 'projects:write']))->tools()));
        $this->assertSame(['taskboard_add_comment', 'taskboard_create_task', 'taskboard_list_tasks', 'taskboard_list_today_tasks', 'taskboard_read_task', 'taskboard_read_tasksheet'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['taskboard:read', 'taskboard:write']))->tools()));
        $this->assertSame(['taskboard_list_tasks', 'taskboard_list_today_tasks', 'taskboard_read_task', 'taskboard_read_tasksheet'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['taskboard:read']))->tools()));
        $this->assertSame(['ths_create_ticket', 'ths_list_ticket_options', 'ths_list_tickets', 'ths_read_ticket'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['ths:read', 'ths:write']))->tools()));
        $this->assertSame(['reservation_check_availability', 'reservation_create_reservation', 'reservation_list_reservations', 'reservation_read_reservation'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['reservation:read', 'reservation:write']))->tools()));
        $this->assertSame(['reservation_check_availability', 'reservation_list_reservations', 'reservation_read_reservation'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['reservation:read']))->tools()));
        $this->assertSame(['faq_list_faq', 'faq_read_faq'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['faq:read']))->tools()));
        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['faq:write']))->tools()));
        $this->assertNotContains('faq:write', McpService::abilities());
        $this->assertNotContains('notify:write', McpService::abilities());
        $this->assertSame(['notify_list_notifications'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['notify:read']))->tools()));
        $this->assertSame(['ths_list_ticket_options', 'ths_list_tickets', 'ths_read_ticket'], $this->names(AppServer::actingAs($this->tokenFor($this->member(), ['ths:read']))->tools()));
        $contactToken = $this->tokenFor($this->member(), ['contact:read']);
        $this->assertSame([], array_values(array_filter($this->names(AppServer::actingAs($contactToken)->tools()), fn (string $name): bool => str_starts_with($name, 'announce'))));
    }

    public function test_module_switches_and_module_offs_gate_the_new_modules_discovery_and_direct_calls(): void
    {
        foreach ([
            ['announce', ['announce:read'], ListAnnouncePostsTool::class],
            ['reminder', ['reminder:read', 'reminder:write'], ListRemindersTool::class],
            ['calendar', ['calendar:read', 'calendar:write'], ListEventsTool::class],
            ['taskboard', ['taskboard:read', 'taskboard:write'], ListTasksTool::class],
            ['ths', ['ths:read', 'ths:write'], ListTicketsTool::class],
            ['reservation', ['reservation:read', 'reservation:write'], ListReservationsTool::class],
            ['faq', ['faq:read'], ListFaqTool::class],
            ['notify', ['notify:read'], ListNotificationsTool::class],
        ] as [$key, $abilities, $tool]) {
            $token = $this->tokenFor($this->member(), $abilities);

            config(['app.off' => [$key]]);
            $this->assertSame([], $this->names(AppServer::actingAs($token)->tools()));
            AppServer::actingAs($token)->tool($tool)->assertHasErrors();

            config(['app.off' => [$key . ':mcp']]);
            $this->assertSame([], $this->names(AppServer::actingAs($token)->tools()));
            AppServer::actingAs($token)->tool($tool)->assertHasErrors();
        }
    }

    public function test_reminder_list_shows_only_the_owners_active_rows(): void
    {
        $mine = $this->tokenFor($this->member(), ['reminder:read']);
        Reminder::factory()->count(2)->create(['user_id' => $mine->id]);
        Reminder::factory()->completed()->create(['user_id' => $mine->id]);
        Reminder::factory()->snoozed()->create(['user_id' => $mine->id]);
        Reminder::factory()->count(2)->create(['user_id' => $this->member()]);

        $rows = $this->payload(AppServer::actingAs($mine)->tool(ListRemindersTool::class, ['limit' => 30]));

        $this->assertCount(2, $rows);
        $this->assertSame(['id', 'title', 'notes', 'notes_truncated', 'due_at', 'standalone'], array_keys($rows[0]));
        $this->assertTrue($rows[0]['standalone']);
    }

    public function test_reminder_create_builds_one_standalone_inapp_reminder_and_replays_the_receipt(): void
    {
        $me = $this->tokenFor($this->member(), ['reminder:write']);
        $args = ['title' => 'یادآور جلسه', 'notes' => 'بررسی گزارش', 'date' => '1404/09/15', 'time' => '08:30', 'request_id' => 'reminder-retry-01'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateReminderTool::class, $args));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateReminderTool::class, $args));

        $reminder = Reminder::where('user_id', $me->id)->sole();
        $this->assertSame($reminder->id, (int) $first['id']);
        $this->assertSame(['id' => $first['id'], 'created_at' => $first['created_at']], $replay);
        $this->assertSame(array_keys($first), array_keys($replay));
        $this->assertSame(1, Reminder::where('user_id', $me->id)->count());
        $this->assertNull($reminder->remindable_type);
        $this->assertNull($reminder->remindable_id);
        $this->assertSame(['inapp:edge,nudge'], $reminder->channels);
        $this->assertSame('08:30', $reminder->due_at->format('H:i'));
        $signals = DatabaseNotification::where('notifiable_id', $me->id)->count();

        $this->payload(AppServer::actingAs($me)->tool(CreateReminderTool::class, ['request_id' => 'reminder-retry-02'] + $args));
        $this->assertSame(2, Reminder::where('user_id', $me->id)->count());
        $this->assertSame($signals, DatabaseNotification::where('notifiable_id', $me->id)->count());

        AppServer::actingAs($me)->tool(CreateReminderTool::class, ['title' => 'گزارش متفاوت دیگری است'] + $args)->assertHasErrors();
        $this->assertSame(2, Reminder::where('user_id', $me->id)->count());

        $bare = ['title' => 'بدون یادداشت', 'date' => '1404/09/16', 'time' => '09:00', 'request_id' => 'reminder-bare-001'];
        $this->assertArrayHasKey('id', $this->payload(AppServer::actingAs($me)->tool(CreateReminderTool::class, $bare)));
        $this->assertNull(Reminder::where('title', 'بدون یادداشت')->sole()->notes);

        $join = ['date' => '1404/09/17', 'time' => '09:00', 'request_id' => 'reminder-join-001'];
        $this->payload(AppServer::actingAs($me)->tool(CreateReminderTool::class, ['title' => 'Plan|Q4', 'notes' => 'Budget'] + $join));
        AppServer::actingAs($me)->tool(CreateReminderTool::class, ['title' => 'Plan', 'notes' => 'Q4|Budget'] + $join)->assertHasErrors();
    }

    public function test_reminder_create_rejects_invalid_jalali_dates_and_short_titles_without_a_record(): void
    {
        $me = $this->tokenFor($this->member(), ['reminder:write']);
        $base = ['title' => 'یادآور معتبر', 'notes' => 'یادداشت', 'time' => '08:00', 'request_id' => 'date-guard-0001'];

        foreach (['1404/13/01', '1404/09/31', '1250/05/01', '2026/11/30', 'abcd/ef/gh'] as $date) {
            AppServer::actingAs($me)->tool(CreateReminderTool::class, ['date' => $date] + $base)->assertHasErrors();
        }

        AppServer::actingAs($me)->tool(CreateReminderTool::class, ['title' => 'آ', 'date' => '1404/09/15'] + $base)->assertHasErrors();
        $this->assertSame(0, Reminder::where('user_id', $me->id)->count());
    }

    public function test_post_reads_stay_inside_the_audience_and_never_touch_the_read_state(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['announce:read']);
        $author = $this->member();
        $visible = Post::factory()->notPinned()->ownedBy($author)->create(['title' => 'پیام عمومی همه', 'departments' => null]);
        $hidden = Post::factory()->notPinned()->ownedBy($author)->create(['title' => 'محرمانه واحد دیگر', 'departments' => ['no-such-dept']]);
        $inactive = Post::factory()->notPinned()->ownedBy($author)->create(['title' => 'غیرفعال', 'active' => false]);
        $nudge = DatabaseNotification::create([
            'id' => Str::uuid()->toString(),
            'type' => Post::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['menu_key' => Post::NUDGE_KEY, 'item_id' => $visible->id],
        ]);

        $list = $this->payload(AppServer::actingAs($me)->tool(ListAnnouncePostsTool::class));
        $this->assertContains($visible->id, array_column($list, 'id'));
        $this->assertNotContains($hidden->id, array_column($list, 'id'));
        $this->assertNotContains($inactive->id, array_column($list, 'id'));

        foreach ([['post_id' => $hidden->id], ['post_id' => $inactive->id], ['post_id' => 999999999]] as $denied) {
            AppServer::actingAs($me)->tool(ReadAnnouncePostTool::class, $denied)->assertHasErrors();
        }

        $unread = $this->payload(AppServer::actingAs($me)->tool(ListAnnouncePostsTool::class, ['unread' => true]));
        $this->assertSame([$visible->id], array_column($unread, 'id'));

        AppServer::actingAs($me)->tool(ReadAnnouncePostTool::class, ['post_id' => $visible->id])->assertOk();

        $this->assertNull($nudge->fresh()->read_at);
        $row = collect($this->payload(AppServer::actingAs($me)->tool(ListAnnouncePostsTool::class)))->firstWhere('id', $visible->id);
        $this->assertTrue($row['unread']);
        $this->assertSame(['id', 'title', 'body', 'truncated', 'pinned', 'unread', 'created_at', 'updated_at'], array_keys($row));
    }

    public function test_post_pagination_keeps_the_id_cursor_deterministic_with_pinned_as_a_field(): void
    {
        $me = $this->tokenFor($this->member(), ['announce:read']);
        $first = Post::factory()->pinned()->create(['body' => 'سنجاق بالای فهرست']);
        $second = Post::factory()->notPinned()->create(['body' => str_repeat('متن', 60)]);
        $third = Post::factory()->notPinned()->create(['body' => 'تازه']);

        $paged = $this->payload(AppServer::actingAs($me)->tool(ListAnnouncePostsTool::class, ['limit' => 2, 'before_id' => $third->id]));
        $this->assertSame([$second->id, $first->id], array_column($paged, 'id'));
        $this->assertSame(['id', 'title', 'body', 'truncated', 'pinned', 'unread', 'created_at', 'updated_at'], array_keys($paged[0]));
        $this->assertFalse($paged[0]['pinned']);
        $this->assertTrue($paged[1]['pinned']);
        $this->assertSame(150, mb_strlen($paged[0]['body']));
        $this->assertTrue($paged[0]['truncated']);
        $this->assertFalse($paged[1]['truncated']);

        AppServer::actingAs($me)->tool(ReadAnnouncePostTool::class, ['post_id' => $second->id])->assertOk();
        AppServer::actingAs($me)->tool(ReadAnnouncePostTool::class, ['post_id' => $second->id])->assertOk();
        $this->assertSame(0, DatabaseNotification::where('data->item_id', $second->id)->count());
    }

    public function test_calendar_list_shows_own_public_and_shared_hides_others_private_and_off_synced(): void
    {
        Carbon::setTestNow('2026-12-01 10:00:00');

        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['calendar:read']);
        $other = $this->member();
        $year = Jalalian::now()->format('Y');
        $range = fn () => ['from_date' => $year . '/09/01', 'to_date' => $year . '/09/29'];

        $own = Event::factory()->create(['user_id' => $viewer->id, 'private' => true, 'date' => now()->setTime(9, 0)]);
        $public = Event::factory()->create(['user_id' => $other->id, 'private' => false, 'date' => now()->addDays(2)->setTime(11, 0)]);
        $shared = Event::factory()->create(['user_id' => $other->id, 'private' => true, 'date' => now()->addDays(3)->setTime(15, 0)]);
        EventShare::create(['event_id' => $shared->id, 'user_id' => $viewer->id, 'shared_by' => $other->id]);
        $secret = Event::factory()->create(['user_id' => $other->id, 'private' => true, 'date' => now()->addDays(4)]);
        $linked = Event::factory()->create([
            'user_id' => $other->id, 'private' => false, 'date' => now()->addDays(5),
            'description' => ReservationEventSyncService::DESCRIPTION_PREFIX . '12',
        ]);

        config(['app.off' => ['reservation']]);
        $rows = collect($this->payload(AppServer::actingAs($me)->tool(ListEventsTool::class, $range())));
        $this->assertContains($own->id, $rows->pluck('id'));
        $this->assertContains($public->id, $rows->pluck('id'));
        $this->assertContains($shared->id, $rows->pluck('id'));
        $this->assertNotContains($secret->id, $rows->pluck('id'));
        $this->assertNotContains($linked->id, $rows->pluck('id'));
        $this->assertSame('own', $rows->firstWhere('id', $own->id)['origin']);
        $this->assertSame('shared', $rows->firstWhere('id', $shared->id)['origin']);
        $this->assertSame('public', $rows->firstWhere('id', $public->id)['origin']);
        $this->assertArrayNotHasKey('shares', $rows->first());

        config(['app.off' => []]);
        $rows = collect($this->payload(AppServer::actingAs($me)->tool(ListEventsTool::class, $range())));
        $this->assertNotContains($linked->id, $rows->pluck('id'));

        $withSource = $this->tokenFor($viewer, ['calendar:read', 'reservation:read']);
        $rows = collect($this->payload(AppServer::actingAs($withSource)->tool(ListEventsTool::class, $range())));
        $this->assertContains($linked->id, $rows->pluck('id'));

        config(['app.off' => ['reservation:mcp']]);
        $rows = collect($this->payload(AppServer::actingAs($withSource)->tool(ListEventsTool::class, $range())));
        $this->assertNotContains($linked->id, $rows->pluck('id'));

        config(['app.off' => []]);
        Carbon::setTestNow();
    }

    public function test_calendar_create_makes_a_private_personal_event_with_the_prefix_guard_and_receipt(): void
    {
        $me = $this->tokenFor($this->member(), ['calendar:write']);
        $args = ['title' => 'یادبود تیم', 'date' => '1404/09/20', 'time' => '14:00', 'description' => 'جمع سالانهٔ تیم', 'duration' => 60, 'request_id' => 'event-retry-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateEventTool::class, $args));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateEventTool::class, $args));

        $event = Event::where('title', 'یادبود تیم')->sole();
        $this->assertSame($event->id, (int) $first['id']);
        $this->assertSame(['id' => $first['id'], 'created_at' => $first['created_at']], $replay);
        $this->assertSame(1, Event::where('user_id', $me->id)->count());
        $this->assertTrue($event->private);
        $this->assertSame(60, $event->duration_minutes);
        $this->assertSame('14:00', $event->date->format('H:i'));
        $this->assertNull($event->remind_hours);

        AppServer::actingAs($me)->tool(CreateEventTool::class, ['title' => 'جلسهٔ رزرو ساختگی', 'description' => ReservationEventSyncService::DESCRIPTION_PREFIX . '5', 'request_id' => 'event-resv-00001'] + $args)->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateEventTool::class, ['title' => 'تسک ساختگی', 'description' => TaskEventSyncService::descriptionPrefix() . '8', 'request_id' => 'event-task-00001'] + $args)->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateEventTool::class, ['title' => 'عنوان دیگری که متفاوت است'] + $args)->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateEventTool::class, ['date' => '1404/13/40', 'request_id' => 'event-fresh-0001'] + $args)->assertHasErrors();
        $this->assertSame(1, Event::where('user_id', $me->id)->count());

        $signals = DatabaseNotification::where('notifiable_id', $me->id)->count();
        $second = $this->payload(AppServer::actingAs($me)->tool(CreateEventTool::class, ['request_id' => 'event-second-0001'] + $args));
        $this->assertNotSame($first['id'], $second['id']);
        $this->assertSame(2, Event::where('user_id', $me->id)->count());
        $this->assertSame($signals, DatabaseNotification::where('notifiable_id', $me->id)->count());
    }

    public function test_task_list_follows_the_board_tabs_and_hides_archived_deleted_and_foreign_rows(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['taskboard:read']);
        $other = $this->member();
        $own = Task::factory()->ownedBy($viewer)->create();
        $assigned = Task::factory()->delegatedBy($other, $viewer)->create();
        $delegated = Task::factory()->delegatedBy($viewer, $other)->create();
        $doing = Task::factory()->ownedBy($viewer)->withStatus('in-progress')->create();
        Task::factory()->ownedBy($viewer)->archived()->create();
        Task::factory()->ownedBy($viewer)->create()->delete();
        Task::factory()->ownedBy($other)->create();

        $mine = $this->payload(AppServer::actingAs($me)->tool(ListTasksTool::class));
        $this->assertSame([$doing->id, $assigned->id, $own->id], array_column($mine, 'id'));
        $this->assertSame(['id', 'title', 'status', 'priority', 'deadline', 'assignee', 'in_project', 'created_at'], array_keys($mine[0]));

        $this->assertSame([$delegated->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListTasksTool::class, ['tab' => 'assigned-tasks'])), 'id'));
        $this->assertSame([$doing->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListTasksTool::class, ['status' => 'in-progress'])), 'id'));
        $this->assertSame([$assigned->id, $own->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListTasksTool::class, ['before_id' => $doing->id, 'limit' => 5])), 'id'));
        AppServer::actingAs($me)->tool(ListTasksTool::class, ['tab' => 'everyone'])->assertHasErrors();
        AppServer::actingAs($me)->tool(ListTasksTool::class, ['limit' => 31])->assertHasErrors();
    }

    public function test_list_today_tasks_follow_the_board_queue_order_and_skip_done_pending_and_foreign_rows(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['taskboard:read']);
        $soon = Task::factory()->ownedBy($viewer)->create(['deadline' => now()->addDay()]);
        $late = Task::factory()->ownedBy($viewer)->withStatus('in-progress')->create(['deadline' => now()->subDays(2)]);
        $undated = Task::factory()->ownedBy($viewer)->create(['deadline' => null]);
        Task::factory()->ownedBy($viewer)->withStatus('done')->create(['deadline' => now()->subDays(9)]);
        Task::factory()->ownedBy($viewer)->withStatus('pending')->create(['deadline' => now()->subDays(9)]);
        Task::factory()->ownedBy($this->member())->create(['deadline' => now()->subDays(9)]);

        $rows = $this->payload(AppServer::actingAs($me)->tool(ListTodayTasksTool::class));

        $this->assertSame([$late->id, $soon->id, $undated->id], array_column($rows, 'id'));
        $this->assertSame(['id', 'title', 'status', 'priority', 'deadline', 'assignee', 'in_project', 'created_at'], array_keys($rows[0]));
    }

    public function test_task_read_follows_the_panel_view_policy_and_never_changes_read_state(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['taskboard:read']);
        $other = $this->member();
        $own = Task::factory()->ownedBy($viewer)->create();
        $foreign = Task::factory()->ownedBy($other)->create();
        $deleted = Task::factory()->ownedBy($viewer)->create();
        $shared = Task::factory()->ownedBy($other)->create();
        $shared->detail()->updateOrCreate([], ['collaborators' => [$viewer->id], 'checklist' => [['text' => 'گام نخست', 'done' => true]]]);
        Reply::factory()->create(['repliable_type' => Task::class, 'repliable_id' => $own->id, 'user_id' => $other->id, 'type' => TaskActivityType::Comment, 'body' => 'نظر آزمایشی']);
        Reply::factory()->create(['repliable_type' => Task::class, 'repliable_id' => $own->id, 'user_id' => $other->id, 'type' => TaskActivityType::StatusChange, 'body' => 'رویداد سیستمی']);
        $deleted->delete();
        $signals = DatabaseNotification::where('notifiable_id', $viewer->id)->count();
        $unread = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => FilamentDatabaseNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['menu_key' => 'tasks-controller:nudge', 'item_id' => (string) $own->id],
            'read_at' => null,
        ]);
        $signals++;

        $read = $this->payload(AppServer::actingAs($me)->tool(ReadTaskTool::class, ['task_id' => $own->id]));
        $this->assertSame($own->id, $read['id']);
        $this->assertCount(1, $read['comments']);
        $this->assertSame('نظر آزمایشی', $read['comments'][0]['body']);
        $this->assertSame([['text' => 'گام نخست', 'done' => true]], $this->payload(AppServer::actingAs($me)->tool(ReadTaskTool::class, ['task_id' => $shared->id]))['checklist']);

        foreach ([$foreign->id, $deleted->id, 999999999] as $denied) {
            AppServer::actingAs($me)->tool(ReadTaskTool::class, ['task_id' => $denied])->assertHasErrors()->assertSee('Not available.');
        }

        $this->assertSame($signals, DatabaseNotification::where('notifiable_id', $viewer->id)->count());
        $this->assertNull($unread->fresh()->read_at);
    }

    public function test_task_read_returns_the_description_as_plain_text(): void
    {
        $viewer = $this->member();
        $task = Task::factory()->ownedBy($viewer)->create(['description' => '<b>پررنگ</b><script>alert(1)</script> متن']);

        $read = $this->payload(AppServer::actingAs($this->tokenFor($viewer, ['taskboard:read']))->tool(ReadTaskTool::class, ['task_id' => $task->id]));

        $this->assertStringNotContainsString('<', $read['description']);
        $this->assertStringContainsString('پررنگ', $read['description']);
    }

    public function test_tasksheet_is_the_owners_own_report_with_a_validated_window_and_no_writes(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['taskboard:read']);
        $other = $this->member();
        Task::factory()->ownedBy($viewer)->withStatus('in-progress')->create();
        Task::factory()->ownedBy($other)->withStatus('in-progress')->count(2)->create();
        $from = Jalalian::fromCarbon(now()->subDays(20))->format('Y/m/d');
        $to = Jalalian::fromCarbon(now())->format('Y/m/d');
        $tasks = Task::count();
        $replies = Reply::count();

        $report = $this->payload(AppServer::actingAs($me)->tool(ReadTasksheetTool::class, ['from_date' => $from, 'to_date' => $to, 'user_id' => $other->id]));

        $this->assertSame(21, $report['window']['days']);
        $this->assertSame(['window', 'completed', 'completed_previous', 'on_time_percent', 'on_time_sample', 'on_time_percent_previous', 'typical_completion_days', 'average_completion_days', 'approvals_received', 'still_overdue', 'in_progress', 'upcoming_deadline', 'weekly_completions', 'summary', 'highlights', 'projects', 'projects_truncated', 'standalone'], array_keys($report));
        $this->assertSame(1, $report['in_progress']);
        $this->assertIsArray($this->payload(AppServer::actingAs($me)->tool(ReadTasksheetTool::class)));

        foreach ([
            ['from_date' => $from],
            ['to_date' => $to],
            ['from_date' => $to, 'to_date' => $from],
            ['from_date' => '1404/01/01', 'to_date' => '1405/06/01'],
            ['from_date' => '1405/13/01', 'to_date' => '1405/13/02'],
        ] as $bad) {
            AppServer::actingAs($me)->tool(ReadTasksheetTool::class, $bad)->assertHasErrors();
        }

        $this->assertSame($tasks, Task::count());
        $this->assertSame($replies, Reply::count());

        config(['app.off' => ['tasksheet']]);
        $this->assertSame(['taskboard_list_tasks', 'taskboard_list_today_tasks', 'taskboard_read_task'], $this->names(AppServer::actingAs($me)->tools()));
        AppServer::actingAs($me)->tool(ReadTasksheetTool::class)->assertHasErrors();
    }

    public function test_task_create_builds_a_personal_todo_task_with_receipt_replay_and_validation(): void
    {
        $me = $this->tokenFor($this->member(), ['taskboard:write']);
        $date = Jalalian::fromCarbon(now()->addDays(10))->format('Y/m/d');
        $args = ['title' => 'گزارش هفتگی را بنویس', 'description' => ' جزئیات گزارش ', 'deadline_date' => $date, 'priority' => 'high', 'request_id' => 'task-retry-00001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, $args));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, $args));

        $task = Task::where('user_id', $me->id)->sole();
        $this->assertSame(['id', 'created_at'], array_keys($first));
        $this->assertSame($task->id, (int) $first['id']);
        $this->assertSame(['id' => $first['id'], 'created_at' => $first['created_at']], $replay);
        $this->assertSame('todo', $task->status);
        $this->assertNull($task->assigned_to);
        $this->assertNull($task->project_id);
        $this->assertSame('جزئیات گزارش', $task->description);
        $this->assertSame('high', $task->priority->value);
        $this->assertSame('12:00', $task->deadline->format('H:i'));
        $this->assertNotNull($task->detail);

        AppServer::actingAs($me)->tool(CreateTaskTool::class, ['title' => 'عنوان دیگری متفاوت است'] + $args)->assertHasErrors();

        $join = ['request_id' => 'task-join-000001'];
        $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, ['title' => 'Plan|Q4', 'description' => 'Budget'] + $join));
        AppServer::actingAs($me)->tool(CreateTaskTool::class, ['title' => 'Plan', 'description' => 'Q4|Budget'] + $join)->assertHasErrors();
        $this->assertSame(2, Task::where('user_id', $me->id)->count());

        foreach ([['deadline_date' => '1404/01/01'], ['deadline_date' => '1405/13/01'], ['priority' => 'critical'], ['title' => 'آ'], ['request_id' => 'short']] as $bad) {
            AppServer::actingAs($me)->tool(CreateTaskTool::class, $bad + ['title' => 'عنوان معتبر', 'request_id' => 'task-bad-0000001'])->assertHasErrors();
        }

        $this->assertSame(2, Task::where('user_id', $me->id)->count());
    }

    public function test_ticket_list_shows_only_the_requesters_rows_with_status_filter_and_cursor(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['ths:read']);
        $first = Ticket::factory()->create(['requester_id' => $viewer->id]);
        $second = Ticket::factory()->create(['requester_id' => $viewer->id, 'status' => 'closed']);
        Ticket::factory()->create(['requester_id' => $this->member()->id]);

        $rows = $this->payload(AppServer::actingAs($me)->tool(ListTicketsTool::class));
        $this->assertSame([$second->id, $first->id], array_column($rows, 'id'));
        $this->assertSame(['id', 'subject', 'status', 'priority', 'type', 'area', 'assignee', 'created_at'], array_keys($rows[0]));
        $this->assertSame([$second->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListTicketsTool::class, ['status' => 'closed'])), 'id'));
        $this->assertSame([$first->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListTicketsTool::class, ['before_id' => $second->id])), 'id'));
        AppServer::actingAs($me)->tool(ListTicketsTool::class, ['status' => 'deleted'])->assertHasErrors();
    }

    public function test_ticket_read_follows_the_panel_view_policy_and_never_rates_or_marks_read(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['ths:read']);
        $own = Ticket::factory()->create(['requester_id' => $viewer->id, 'status' => 'closed']);
        $foreign = Ticket::factory()->create(['requester_id' => $this->member()->id]);
        $reply = Reply::factory()->create(['repliable_type' => Ticket::class, 'repliable_id' => $own->id, 'user_id' => $viewer->id, 'body' => 'پاسخ آزمایشی']);
        $unread = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => FilamentDatabaseNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['menu_key' => 'ths-controller:reply-nudge', 'item_id' => (string) $reply->id],
            'read_at' => null,
        ]);
        $signals = DatabaseNotification::where('notifiable_id', $viewer->id)->count();

        $read = $this->payload(AppServer::actingAs($me)->tool(ReadTicketTool::class, ['ticket_id' => $own->id]));
        $this->assertSame($own->id, $read['id']);
        $this->assertSame('پاسخ آزمایشی', $read['replies'][0]['body']);

        foreach ([$foreign->id, 999999999] as $denied) {
            AppServer::actingAs($me)->tool(ReadTicketTool::class, ['ticket_id' => $denied])->assertHasErrors()->assertSee('Not available.');
        }

        $this->assertNull($own->fresh()->satisfaction_score);
        $this->assertSame($signals, DatabaseNotification::where('notifiable_id', $viewer->id)->count());
        $this->assertNull($unread->fresh()->read_at);

        $admin = $this->member(['role' => 'admin']);
        $adminToken = $this->tokenFor($admin, ['ths:read']);
        $adminOwn = Ticket::factory()->create(['requester_id' => $admin->id]);

        $this->assertSame($adminOwn->id, $this->payload(AppServer::actingAs($adminToken)->tool(ReadTicketTool::class, ['ticket_id' => $adminOwn->id]))['id']);
        AppServer::actingAs($adminToken)->tool(ReadTicketTool::class, ['ticket_id' => $foreign->id])->assertHasErrors()->assertSee('Not available.');
        $this->assertTrue(TicketAccessPolicy::canView($foreign, $admin));
    }

    public function test_ticket_create_uses_the_panel_options_and_duplicate_guard_with_receipt_replay(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['ths:read', 'ths:write']);
        $options = $this->payload(AppServer::actingAs($me)->tool(ListTicketOptionsTool::class));
        $type = $options['types'][0];
        $area = $type['areas'][0]['key'];
        $args = ['subject' => 'مشکل اتصال شبکه', 'description' => ' جزئیات مشکل ', 'request_type' => $type['key'], 'request_area' => $area, 'priority' => 'medium', 'request_id' => 'ticket-retry-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateTicketTool::class, $args));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateTicketTool::class, $args));

        $ticket = Ticket::where('requester_id', $viewer->id)->sole();
        $this->assertSame(['id', 'created_at'], array_keys($first));
        $this->assertSame($ticket->id, (int) $first['id']);
        $this->assertSame(['id' => $first['id'], 'created_at' => $first['created_at']], $replay);
        $this->assertSame('open', $ticket->status);
        $this->assertSame('medium', $ticket->priority);
        $this->assertSame('جزئیات مشکل', $ticket->description);
        $this->assertNull($ticket->assigned_to);

        AppServer::actingAs($me)->tool(CreateTicketTool::class, ['subject' => 'موضوع کاملاً متفاوت'] + $args)->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateTicketTool::class, ['request_id' => 'ticket-retry-0002'] + $args)->assertHasErrors();
        $this->assertSame(1, Ticket::where('requester_id', $viewer->id)->count());

        foreach ([['request_type' => 'nonexistent'], ['request_area' => 'nonexistent'], ['target_department' => 'NOPE-DEPT'], ['priority' => 'urgent'], ['description' => ' ']] as $bad) {
            AppServer::actingAs($me)->tool(CreateTicketTool::class, $bad + ['subject' => 'موضوع نامعتبر آزمایشی', 'request_id' => 'ticket-bad-000001'] + $args)->assertHasErrors();
        }

        $this->assertSame(1, Ticket::where('requester_id', $viewer->id)->count());
    }

    public function test_ticket_fingerprint_does_not_collide_on_joined_free_text_and_array_input_is_a_field_error(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['ths:read', 'ths:write']);
        $type = $this->payload(AppServer::actingAs($me)->tool(ListTicketOptionsTool::class))['types'][0];
        $join = ['request_type' => $type['key'], 'request_area' => $type['areas'][0]['key'], 'request_id' => 'ticket-join-00001'];

        $this->payload(AppServer::actingAs($me)->tool(CreateTicketTool::class, ['subject' => 'Plan|Q4', 'description' => 'Budget'] + $join));
        AppServer::actingAs($me)->tool(CreateTicketTool::class, ['subject' => 'Plan', 'description' => 'Q4|Budget'] + $join)->assertHasErrors()->assertSee('different message');
        $this->assertSame(1, Ticket::where('requester_id', $viewer->id)->count());

        AppServer::actingAs($me)->tool(CreateTicketTool::class, ['target_department' => ['x'], 'subject' => 'آرایهٔ نامعتبر', 'request_id' => 'ticket-array-0001'] + $join)->assertHasErrors()->assertDontSee('Something went wrong.');
        AppServer::actingAs($me)->tool(ListTicketOptionsTool::class, ['target_department' => ['x']])->assertHasErrors()->assertDontSee('Something went wrong.');
    }

    public function test_titles_and_subjects_follow_the_191_character_storage_limit_as_a_field_error(): void
    {
        $me = $this->tokenFor($this->member(), ['taskboard:write', 'calendar:write', 'ths:read', 'ths:write']);
        $type = $this->payload(AppServer::actingAs($me)->tool(ListTicketOptionsTool::class))['types'][0];
        $long = str_repeat('ا', 192);
        $fit = str_repeat('ا', 191);
        $ticket = ['description' => 'جزئیات', 'request_type' => $type['key'], 'request_area' => $type['areas'][0]['key']];

        AppServer::actingAs($me)->tool(CreateTaskTool::class, ['title' => $long, 'request_id' => 'long-task-00001'])->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateEventTool::class, ['title' => $long, 'date' => '1404/09/20', 'time' => '10:00', 'request_id' => 'long-event-0001'])->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateTicketTool::class, ['subject' => $long, 'request_id' => 'long-ticket-001'] + $ticket)->assertHasErrors();

        $this->assertArrayHasKey('id', $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, ['title' => $fit, 'request_id' => 'fit-task-000001'])));
        $this->assertArrayHasKey('id', $this->payload(AppServer::actingAs($me)->tool(CreateEventTool::class, ['title' => $fit, 'date' => '1404/09/20', 'time' => '10:00', 'request_id' => 'fit-event-00001'])));
        $this->assertArrayHasKey('id', $this->payload(AppServer::actingAs($me)->tool(CreateTicketTool::class, ['subject' => $fit, 'request_id' => 'fit-ticket-0001'] + $ticket)));
    }

    public function test_agent_keys_work_only_while_the_users_email_is_trusted_and_changing_the_email_revokes_the_trust(): void
    {
        $user = $this->member(['email_verified_at' => null]);
        $abilities = ['reminder:read', 'announce:read'];

        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($user, $abilities))->tools()));
        AppServer::actingAs($this->tokenFor($user, $abilities))->tool(ListRemindersTool::class)->assertHasErrors();

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->assertSame(['announce_list_posts', 'announce_read_post', 'reminder_list_reminders'], $this->names(AppServer::actingAs($this->tokenFor($user->fresh(), $abilities))->tools()));

        $user->update(['email' => 'changed-' . Str::random(6) . '@example.test']);

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame([], $this->names(AppServer::actingAs($this->tokenFor($user->fresh(), $abilities))->tools()));
    }

    public function test_task_read_covers_project_members_responsible_users_and_denies_outsiders_and_admins(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['taskboard:read']);
        $other = $this->member();
        $memberProject = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [$viewer->id], 'departments' => []]);
        $closedProject = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [], 'departments' => []]);
        $inMemberProject = Task::factory()->ownedBy($other)->forProject($memberProject)->create();
        $inClosedProject = Task::factory()->ownedBy($other)->forProject($closedProject)->create();
        $responsible = Task::factory()->ownedBy($other)->create();
        $responsible->detail()->updateOrCreate([], ['responsible_user_id' => $viewer->id]);
        $read = fn (User $user, Task $task) => AppServer::actingAs($this->tokenFor($user, ['taskboard:read']))->tool(ReadTaskTool::class, ['task_id' => $task->id]);

        $this->assertSame($inMemberProject->id, $this->payload($read($viewer, $inMemberProject))['id']);
        $this->assertSame($responsible->id, $this->payload($read($viewer, $responsible))['id']);

        $read($viewer, $inClosedProject)->assertHasErrors()->assertSee('Not available.');
        $read($this->member(['role' => 'admin']), $responsible)->assertHasErrors()->assertSee('Not available.');
        $read($this->member(), $inMemberProject)->assertHasErrors()->assertSee('Not available.');
    }

    public function test_reservation_create_gives_one_opaque_answer_for_missing_forbidden_and_hourly_forbidden_resources(): void
    {
        $this->clearSeatPolicies();
        $seat = $this->seatResource('opaque-seat');
        $room = Resource::factory()->create(['name' => 'opaque-room', 'type' => 'meeting', 'status' => 'active', 'metadata' => []]);
        $nobody = $this->tokenFor($this->member(['booking' => []]), ['reservation:write']);

        foreach ([$seat->id, $room->id, 999999999] as $i => $id) {
            $this->assertSame(['Not available.'], $this->errors(AppServer::actingAs($nobody)->tool(CreateReservationTool::class, ['resource_id' => $id, 'date' => $this->jalaliDay(3), 'request_id' => 'opaque-req-0' . $i])));
        }

        $this->assertSame(0, Reservation::whereIn('resource_id', [$seat->id, $room->id])->count());
    }

    public function test_reservation_create_ignores_times_for_a_full_day_type_and_needs_both_for_an_hourly_type(): void
    {
        $this->clearSeatPolicies();
        $this->clearSeatPolicies('meeting');
        $booker = $this->member(['booking' => ['all' => true]]);
        $me = $this->tokenFor($booker, ['reservation:write']);
        $seat = $this->seatResource('times-seat');
        $room = Resource::factory()->create(['name' => 'times-room', 'type' => 'meeting', 'status' => 'active', 'metadata' => []]);

        $this->assertArrayHasKey('id', $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, ['resource_id' => $seat->id, 'date' => $this->jalaliDay(2), 'start_time' => '09:00', 'request_id' => 'times-req-0001'])));

        $this->assertStringContainsString('both start_time and end_time', implode(' ', $this->errors(AppServer::actingAs($me)->tool(CreateReservationTool::class, ['resource_id' => $room->id, 'date' => $this->jalaliDay(2), 'start_time' => '09:00', 'request_id' => 'times-req-0002']))));
        $this->assertSame(0, Reservation::where('resource_id', $room->id)->count());
    }

    public function test_reservation_list_and_read_survive_a_legacy_row_without_times(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['reservation:read']);
        $legacy = $this->seatReservation($viewer, $this->seatResource('legacy-seat'), -3, 'cancelled_user', ['cancelled_at' => now(), 'cancel_reason' => '<b>free text</b> reason']);
        Reservation::whereKey($legacy->id)->update(['start_time' => null, 'end_time' => null]);

        $read = $this->payload(AppServer::actingAs($me)->tool(ReadReservationTool::class, ['reservation_id' => $legacy->id]));

        $this->assertNull($read['start']);
        $this->assertNull($read['end']);
        $this->assertStringNotContainsString('<', (string) $read['cancel_reason']);
        $rows = collect($this->payload(AppServer::actingAs($me)->tool(ListReservationsTool::class, ['status' => 'cancelled'])))->keyBy('id');

        $this->assertTrue($rows->has($legacy->id));
        $this->assertNull($rows[$legacy->id]['start']);
        $this->assertNull($rows[$legacy->id]['end']);
    }

    public function test_notification_list_includes_bare_badge_rows_and_hides_events_synced_by_a_switched_off_module(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['notify:read', 'contact:read', 'calendar:read']);
        $row = fn (array $data, int $age): DatabaseNotification => tap(DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => FilamentDatabaseNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['format' => 'filament', 'title' => 'عنوان', 'body' => 'متن'] + $data,
            'read_at' => null,
        ]), fn (DatabaseNotification $n) => $n->forceFill(['created_at' => now()->subMinutes($age)])->saveQuietly());

        $bare = $row(['menu_key' => 'contacts-controller'], 50);
        $plain = Event::factory()->create(['user_id' => $viewer->id, 'description' => 'عادی']);
        $visible = $row(['menu_key' => 'shared-events:nudge', 'item_id' => (string) $plain->id], 40);

        $hiddenRows = [];

        foreach (range(1, 4) as $i) {
            $synced = Event::factory()->create(['user_id' => $viewer->id, 'description' => ReservationEventSyncService::DESCRIPTION_PREFIX . $i]);
            $hiddenRows[] = $row(['menu_key' => 'shared-events:nudge', 'item_id' => (string) $synced->id], $i);
        }

        $ids = fn (array $args = []) => array_column($this->payload(AppServer::actingAs($me)->tool(ListNotificationsTool::class, $args)), 'id');

        $this->assertEqualsCanonicalizing([$bare->id, $visible->id], $ids(['limit' => 30]));
        $this->assertCount(4, $hiddenRows);

        config(['app.off' => ['reservation']]);

        $this->assertSame([$visible->id, $bare->id], $ids(['limit' => 2]));
        $this->assertSame([$visible->id, $bare->id], $ids(['limit' => 30]));
        $this->assertNull($bare->fresh()->read_at);
    }

    public function test_notification_list_scans_past_many_hidden_rows_and_applies_source_grants_share_revocation_and_the_bare_badge(): void
    {
        $viewer = $this->member();
        $other = $this->member();
        $row = fn (array $data, int $age): DatabaseNotification => tap(DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => FilamentDatabaseNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['format' => 'filament', 'title' => 'عنوان', 'body' => 'متن'] + $data,
            'read_at' => null,
        ]), fn (DatabaseNotification $n) => $n->forceFill(['created_at' => now()->subMinutes($age)])->saveQuietly());
        $list = fn (array $abilities, array $args = []) => array_column($this->payload(AppServer::actingAs($this->tokenFor($viewer, $abilities))->tool(ListNotificationsTool::class, $args)), 'id');

        $plain = Event::factory()->create(['user_id' => $viewer->id, 'description' => 'عادی']);
        $visible = $row(['menu_key' => 'shared-events:nudge', 'item_id' => (string) $plain->id], 500);
        $badge = $row(['menu_key' => 'shared-events'], 400);
        $synced = Event::factory()->create(['user_id' => $viewer->id, 'description' => ReservationEventSyncService::DESCRIPTION_PREFIX . '9']);

        foreach (range(1, 65) as $i) {
            $row(['menu_key' => 'shared-events:nudge', 'item_id' => (string) $synced->id], $i);
        }

        $this->assertSame([$badge->id, $visible->id], $list(['notify:read', 'calendar:read'], ['limit' => 2]));
        $this->assertCount(30, $list(['notify:read', 'calendar:read', 'reservation:read'], ['limit' => 30]));

        config(['app.off' => ['reservation:mcp']]);

        $this->assertSame([$badge->id, $visible->id], $list(['notify:read', 'calendar:read', 'reservation:read'], ['limit' => 2]));

        config(['app.off' => []]);

        $privateEvent = Event::factory()->create(['user_id' => $other->id, 'private' => true, 'description' => 'خصوصی']);
        $share = EventShare::create(['event_id' => $privateEvent->id, 'user_id' => $viewer->id, 'shared_by' => $other->id]);
        $sharedRow = $row(['menu_key' => 'shared-events:nudge', 'item_id' => (string) $privateEvent->id], 0);

        $this->assertContains($sharedRow->id, $list(['notify:read', 'calendar:read'], ['limit' => 3]));

        $share->delete();

        $this->assertNotContains($sharedRow->id, $list(['notify:read', 'calendar:read'], ['limit' => 3]));
        $this->assertNull($visible->fresh()->read_at);
    }

    private function ticketDepartment(bool $free, ?array $options = null): Department
    {
        $code = 'M' . Str::upper(Str::random(4));

        return Department::create(['code' => $code, 'name' => $code, 'description' => $code, 'free_assignment' => $free, 'ticket_options' => $options]);
    }

    private function memberOfDepartment(string $code, string $position): User
    {
        $user = $this->member(['presence' => 'onsite', 'type' => 'employee']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => $code, 'position' => $position]);

        return $user;
    }

    public function test_ticket_create_retry_replays_after_the_department_option_was_removed(): void
    {
        $dept = $this->ticketDepartment(true, [['request_type' => 'support', 'area_key' => 'x', 'area_label' => 'X', 'icon' => 'heroicon-o-wrench']]);
        $me = $this->tokenFor($this->member(), ['ths:read', 'ths:write']);
        $args = ['subject' => 'مسیر موقت', 'description' => 'جزئیات', 'request_type' => 'support', 'request_area' => 'x', 'target_department' => $dept->code, 'request_id' => 'ticket-route-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateTicketTool::class, $args));

        $dept->update(['ticket_options' => [['request_type' => 'support', 'area_key' => 'y', 'area_label' => 'Y', 'icon' => 'heroicon-o-wrench']]]);
        $areas = collect($this->payload(AppServer::actingAs($me)->tool(ListTicketOptionsTool::class, ['target_department' => $dept->code]))['types'])->firstWhere('key', 'support')['areas'];
        $this->assertSame(['y'], array_column($areas, 'key'));

        $this->assertSame($first, $this->payload(AppServer::actingAs($me)->tool(CreateTicketTool::class, $args)));
        $this->assertSame(1, Ticket::where('requester_id', $me->id)->where('request_subject', 'مسیر موقت')->count());

        AppServer::actingAs($me)->tool(CreateTicketTool::class, ['request_id' => 'ticket-route-0002', 'subject' => 'مسیر موقت دوم'] + $args)->assertHasErrors();
    }

    public function test_ticket_read_follows_department_head_free_assignment_and_denies_outsiders_and_admins(): void
    {
        $headed = $this->ticketDepartment(false);
        $head = $this->memberOfDepartment($headed->code, 'employee');
        $colleague = $this->memberOfDepartment($headed->code, 'intern');
        $requester = $this->member();
        $ticket = Ticket::factory()->create(['requester_id' => $requester->id, 'status' => 'open', 'extra' => ['target_department' => $headed->code]]);
        $read = fn (User $user, Ticket $t) => AppServer::actingAs($this->tokenFor($user, ['ths:read']))->tool(ReadTicketTool::class, ['ticket_id' => $t->id]);

        $this->assertSame($ticket->id, $this->payload($read($head, $ticket))['id']);

        foreach ([$colleague, $this->member(), $this->member(['role' => 'admin'])] as $denied) {
            $read($denied, $ticket)->assertHasErrors()->assertSee('Not available.');
        }

        $free = $this->ticketDepartment(true, [['request_type' => 'support', 'area_key' => 'x', 'area_label' => 'X', 'icon' => 'heroicon-o-wrench']]);
        $freeMember = $this->memberOfDepartment($free->code, 'intern');
        $freeAssignee = $this->memberOfDepartment($free->code, 'employee');
        $freeTicket = Ticket::factory()->create(['requester_id' => $requester->id, 'status' => 'open', 'extra' => ['target_department' => $free->code]]);

        $this->assertSame($freeTicket->id, $this->payload($read($freeMember, $freeTicket))['id']);

        $freeTicket->update(['status' => 'in-progress', 'assigned_to' => $freeAssignee->id]);

        $read($freeMember, $freeTicket->fresh())->assertHasErrors()->assertSee('Not available.');
    }

    public function test_task_create_retry_after_midnight_replays_the_receipt_instead_of_rejecting_the_past_deadline(): void
    {
        $me = $this->tokenFor($this->member(), ['taskboard:write']);
        $today = Jalalian::now()->format('Y/m/d');
        $args = ['title' => 'کار پایان روز', 'deadline_date' => $today, 'request_id' => 'task-midnight-001'];

        $this->travelTo(now()->setTime(23, 59));
        $first = $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, $args));

        $this->travelTo(now()->addMinutes(3));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, $args));

        $this->assertSame($first, $replay);
        $this->assertSame(1, Task::where('user_id', $me->id)->where('title', 'کار پایان روز')->count());
        $this->travelBack();
    }

    private function seatResource(string $name = 'mcp-seat', string $status = 'active'): Resource
    {
        return Resource::factory()->create(['name' => $name, 'type' => 'seat', 'status' => $status, 'metadata' => []]);
    }

    private function clearSeatPolicies(string $type = 'seat'): void
    {
        ReservationPolicy::where('resource_type', $type)->delete();
        app(ValidationService::class)->flushPolicyCache();
    }

    private function jalaliDay(int $offset): string
    {
        return Jalalian::fromCarbon(now()->addDays($offset))->format('Y/m/d');
    }

    private function seatReservation(User $user, Resource $resource, int $offset, string $status = 'active', array $extra = []): Reservation
    {
        return Reservation::create([
            'user_id' => $user->id,
            'resource_id' => $resource->id,
            'start_time' => now()->addDays($offset)->startOfDay(),
            'end_time' => now()->addDays($offset)->endOfDay(),
            'is_full_day' => true,
            'status' => $status,
        ] + $extra);
    }

    public function test_reservation_list_and_read_cover_only_the_owners_rows_and_never_touch_read_state(): void
    {
        $viewer = $this->member(['booking' => ['all' => true]]);
        $me = $this->tokenFor($viewer, ['reservation:read']);
        $other = $this->member();
        $resource = $this->seatResource();
        $upcoming = $this->seatReservation($viewer, $resource, 2);
        $previous = $this->seatReservation($viewer, $resource, -3);
        $cancelled = $this->seatReservation($viewer, $resource, 5, ReservationStatus::CancelledUser->value, ['cancelled_at' => now()]);
        $foreign = $this->seatReservation($other, $resource, 3);
        $nudge = DatabaseNotification::create([
            'id' => Str::uuid()->toString(),
            'type' => 'reservation-test',
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['format' => 'filament', 'title' => 'x'],
        ]);

        $ids = fn (array $args = []) => array_column($this->payload(AppServer::actingAs($me)->tool(ListReservationsTool::class, $args)), 'id');

        $this->assertSame([$upcoming->id], $ids());
        $this->assertSame([$previous->id], $ids(['status' => 'previous']));
        $this->assertSame([$cancelled->id], $ids(['status' => 'cancelled']));
        $this->assertSame([], $ids(['status' => 'upcoming', 'from_date' => $this->jalaliDay(10), 'to_date' => $this->jalaliDay(12)]));
        $this->assertSame([$upcoming->id], $ids(['from_date' => $this->jalaliDay(1), 'to_date' => $this->jalaliDay(3)]));

        foreach ([['status' => 'deleted'], ['from_date' => $this->jalaliDay(1)], ['from_date' => $this->jalaliDay(3), 'to_date' => $this->jalaliDay(1)], ['limit' => 31], ['status' => ['upcoming']]] as $bad) {
            AppServer::actingAs($me)->tool(ListReservationsTool::class, $bad)->assertHasErrors();
        }

        $read = $this->payload(AppServer::actingAs($me)->tool(ReadReservationTool::class, ['reservation_id' => $upcoming->id]));
        $this->assertSame($upcoming->id, $read['id']);
        $this->assertSame($resource->name, $read['resource']['name']);

        foreach ([$foreign->id, 999999999] as $denied) {
            AppServer::actingAs($me)->tool(ReadReservationTool::class, ['reservation_id' => $denied])->assertHasErrors()->assertSee('Not available.');
        }

        $this->assertNull($nudge->fresh()->read_at);
        $this->assertSame(4, Reservation::where('resource_id', $resource->id)->count());
    }

    public function test_reservation_availability_follows_booking_permission_activity_and_overlap(): void
    {
        $this->clearSeatPolicies();
        $name = 'mcp' . Str::lower(Str::random(8));
        $viewer = $this->member(['booking' => ['seat' => true]]);
        $me = $this->tokenFor($viewer, ['reservation:read']);
        $free = $this->seatResource($name . '-free');
        $taken = $this->seatResource($name . '-taken');
        $this->seatResource($name . '-off', 'inactive');
        $this->seatReservation($this->member(), $taken, 1);
        $date = $this->jalaliDay(1);

        $rows = $this->payload(AppServer::actingAs($me)->tool(CheckAvailabilityTool::class, ['type' => 'seat', 'date' => $date, 'search' => $name]));
        $this->assertSame([$free->id], array_column($rows, 'id'));
        $this->assertSame(['id', 'name', 'type'], array_keys($rows[0]));

        $nobody = $this->tokenFor($this->member(['booking' => []]), ['reservation:read']);
        AppServer::actingAs($nobody)->tool(CheckAvailabilityTool::class, ['type' => 'seat', 'date' => $date])->assertHasErrors()->assertSee('Not available.');

        foreach ([['type' => 'no-such-type', 'date' => $date], ['type' => ['seat'], 'date' => $date], ['type' => 'seat', 'date' => ['x']], ['type' => 'seat', 'date' => '1405/13/40']] as $bad) {
            AppServer::actingAs($me)->tool(CheckAvailabilityTool::class, $bad)->assertHasErrors();
        }

        $this->assertSame([$free->id], array_column($this->payload(AppServer::actingAs($me)->tool(CheckAvailabilityTool::class, ['type' => 'seat', 'date' => $date, 'search' => $name, 'start_time' => '09:00'])), 'id'));
    }

    public function test_reservation_create_books_through_the_panel_action_with_receipt_replay_and_no_admin_bypass(): void
    {
        $this->clearSeatPolicies();
        $booker = $this->member(['booking' => ['all' => true]]);
        $me = $this->tokenFor($booker, ['reservation:write']);
        $resource = $this->seatResource('mcp-booking-seat');
        $args = ['resource_id' => $resource->id, 'date' => $this->jalaliDay(1), 'request_id' => 'resv-retry-000001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));

        $reservation = Reservation::where('user_id', $booker->id)->sole();
        $this->assertSame(['id', 'created_at'], array_keys($first));
        $this->assertSame($reservation->id, (int) $first['id']);
        $this->assertSame(['id' => $first['id'], 'created_at' => $first['created_at']], $replay);
        $this->assertSame('active', $reservation->status);
        $this->assertTrue($reservation->is_full_day);
        $this->assertSame($resource->id, $reservation->resource_id);

        AppServer::actingAs($me)->tool(CreateReservationTool::class, ['date' => $this->jalaliDay(2)] + $args)->assertHasErrors();
        AppServer::actingAs($me)->tool(CreateReservationTool::class, ['request_id' => 'resv-retry-000002'] + $args)->assertHasErrors();
        $this->assertSame(1, Reservation::where('user_id', $booker->id)->count());

        $rival = $this->tokenFor($this->member(['booking' => ['all' => true]]), ['reservation:write']);
        AppServer::actingAs($rival)->tool(CreateReservationTool::class, ['request_id' => 'resv-rival-000001'] + $args)->assertHasErrors();

        $nobody = $this->tokenFor($this->member(['booking' => []]), ['reservation:write']);
        AppServer::actingAs($nobody)->tool(CreateReservationTool::class, ['request_id' => 'resv-nobody-00001'] + $args)->assertHasErrors();
        $this->assertSame(1, Reservation::where('resource_id', $resource->id)->count());

        $shape = $this->tokenFor($this->member(['booking' => ['all' => true]]), ['reservation:write']);

        foreach ([['resource_id' => [$resource->id]], ['date' => ['x']], ['start_time' => ['09:00']], ['date' => '1405/13/40']] as $bad) {
            $messages = $this->errors(AppServer::actingAs($shape)->tool(CreateReservationTool::class, $bad + ['request_id' => 'resv-shape-000001'] + $args));

            $this->assertNotEmpty($messages);
            $this->assertNotContains('Something went wrong.', $messages);
            $this->assertNotContains('Not available.', $messages);
        }

        $this->assertSame(['Not available.'], $this->errors(AppServer::actingAs($shape)->tool(CreateReservationTool::class, ['resource_id' => 999999999, 'request_id' => 'resv-shape-000002'] + $args)));

        $this->assertSame(1, Reservation::where('resource_id', $resource->id)->count());

        $weekday = strtolower(now()->addDay()->englishDayOfWeek);
        $now = now();
        ReservationPolicy::upsert([[
            'resource_type' => 'seat',
            'key' => 'allowed_days',
            'value' => json_encode(array_values(array_diff(['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'], [$weekday]))),
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['resource_type', 'key'], ['value', 'updated_at']);
        app(ValidationService::class)->flushPolicyCache();

        $admin = $this->member(['role' => 'admin', 'booking' => ['all' => true]]);
        $adminToken = $this->tokenFor($admin, ['reservation:write']);
        $adminSeat = $this->seatResource('mcp-admin-seat');
        AppServer::actingAs($adminToken)->tool(CreateReservationTool::class, ['resource_id' => $adminSeat->id, 'request_id' => 'resv-admin-000001', 'date' => $this->jalaliDay(1)])->assertHasErrors();
        $this->assertSame(0, Reservation::where('user_id', $admin->id)->count());

        $start = now()->addDay()->startOfDay();
        app(BookAction::class)->execute($admin, $adminSeat, $start, $start->copy()->endOfDay(), true);
        $this->assertSame(1, Reservation::where('user_id', $admin->id)->count());
    }

    public function test_reservation_create_replays_its_receipt_after_the_clock_passed_the_booking(): void
    {
        $this->clearSeatPolicies();
        $this->travelTo(now()->startOfDay()->addHours(9));
        $me = $this->tokenFor($this->member(['booking' => ['all' => true]]), ['reservation:write']);
        $resource = $this->seatResource('mcp-clock-seat');
        $args = ['resource_id' => $resource->id, 'date' => $this->jalaliDay(0), 'request_id' => 'resv-clock-000001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));

        $this->travelTo(now()->addHours(16));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));
        AppServer::actingAs($me)->tool(CreateReservationTool::class, ['request_id' => 'resv-clock-000002'] + $args)->assertHasErrors();

        $this->assertSame($first, $replay);
        $this->assertSame(1, Reservation::where('resource_id', $resource->id)->count());
        $this->travelBack();
    }

    public function test_faq_tools_return_plain_text_and_the_module_has_no_write_ability(): void
    {
        $me = $this->tokenFor($this->member(), ['faq:read']);
        $category = 'mcp' . Str::lower(Str::random(8));
        $first = FAQ::factory()->create(['department_id' => null, 'user_id' => null, 'category' => $category, 'question' => '<b>پرسش نخست</b>', 'answer' => '<p>پاسخ <i>کوتاه</i></p>']);
        $second = FAQ::factory()->create(['department_id' => null, 'user_id' => null, 'category' => $category, 'question' => 'پرسش دوم', 'answer' => str_repeat('پاسخ بلند ', 40)]);

        $rows = $this->payload(AppServer::actingAs($me)->tool(ListFaqTool::class, ['category' => $category]));
        $this->assertSame([$second->id, $first->id], array_column($rows, 'id'));
        $this->assertStringNotContainsString('<', $rows[1]['question']);
        $this->assertStringNotContainsString('<', $rows[1]['answer']);
        $this->assertTrue($rows[0]['truncated']);
        $this->assertSame(150, mb_strlen($rows[0]['answer']));
        $this->assertSame([$first->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListFaqTool::class, ['category' => $category, 'before_id' => $second->id])), 'id'));
        $this->assertSame([$first->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListFaqTool::class, ['category' => $category, 'search' => 'نخست'])), 'id'));

        $read = $this->payload(AppServer::actingAs($me)->tool(ReadFaqTool::class, ['faq_id' => $first->id]));
        $this->assertSame('پرسش نخست', $read['question']);
        $this->assertStringNotContainsString('<', $read['answer']);

        AppServer::actingAs($me)->tool(ReadFaqTool::class, ['faq_id' => 999999999])->assertHasErrors()->assertSee('Not available.');
        AppServer::actingAs($me)->tool(ListFaqTool::class, ['search' => ['x']])->assertHasErrors();
        $this->assertNotContains('faq:write', McpService::abilities());
    }

    public function test_project_read_tools_expose_only_visible_projects_and_the_panels_own_numbers(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['projects:read']);
        $other = $this->member();
        $open = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [$viewer->id], 'departments' => []]);
        $closed = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [], 'departments' => []]);
        $task = Task::factory()->ownedBy($other)->forProject($open)->create();
        Task::factory()->ownedBy($other)->forProject($closed)->create();

        $rows = $this->payload(AppServer::actingAs($me)->tool(ListProjectsTool::class));
        $this->assertContains($open->id, array_column($rows, 'id'));
        $this->assertNotContains($closed->id, array_column($rows, 'id'));
        $this->assertSame(1, collect($rows)->firstWhere('id', $open->id)['task_total']);
        $this->assertContains($open->id, array_column($this->payload(AppServer::actingAs($me)->tool(ListProjectsTool::class, ['search' => $open->name])), 'id'));

        $read = $this->payload(AppServer::actingAs($me)->tool(ReadProjectTool::class, ['project_id' => $open->id]));
        $this->assertSame(1, $read['task_total']);
        $this->assertSame(0, $read['at_risk']);
        $this->assertSame([$task->id], array_column($this->payload(AppServer::actingAs($me)->tool(ListProjectTasksTool::class, ['project_id' => $open->id])), 'id'));
        $this->assertSame([], $this->payload(AppServer::actingAs($me)->tool(ListProjectTasksTool::class, ['project_id' => $open->id, 'filter' => 'mine'])));

        AppServer::actingAs($me)->tool(ReadProjectTool::class, ['project_id' => $closed->id])->assertHasErrors()->assertSee('Not available.');
        AppServer::actingAs($me)->tool(ListProjectTasksTool::class, ['project_id' => $closed->id])->assertHasErrors()->assertSee('Not available.');
    }

    public function test_project_write_tools_create_in_visible_projects_only_and_comment_through_the_task_policy(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['projects:write', 'taskboard:write']);
        $other = $this->member();
        $open = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [$viewer->id], 'departments' => [], 'settings' => ['deadline' => now()->addDays(2)->toDateString()]]);
        $closed = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [], 'departments' => []]);
        $archived = Project::factory()->create(['owner_id' => $other->id, 'member_ids' => [$viewer->id], 'departments' => [], 'archived_at' => now()]);
        $args = ['project_id' => $open->id, 'title' => 'ثبت از دستیار', 'request_id' => 'proj-task-000001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateProjectTaskTool::class, $args));
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateProjectTaskTool::class, $args));
        $created = Task::findOrFail($first['id']);

        $this->assertSame($first, $replay);
        $this->assertSame([$open->id, $viewer->id, null], [$created->project_id, $created->user_id, $created->assigned_to]);
        $this->assertSame(1, Task::where('project_id', $open->id)->where('title', 'ثبت از دستیار')->count());

        foreach ([$closed, $archived] as $index => $project) {
            AppServer::actingAs($me)->tool(CreateProjectTaskTool::class, ['project_id' => $project->id, 'request_id' => 'proj-task-00000' . ($index + 2)] + $args)->assertHasErrors()->assertSee('Not available.');
        }
        AppServer::actingAs($me)->tool(CreateProjectTaskTool::class, ['deadline_date' => $this->jalaliDay(10), 'request_id' => 'proj-task-000004'] + $args)->assertHasErrors();
        $this->assertSame(0, Task::where('project_id', $closed->id)->where('user_id', $viewer->id)->count());

        $comment = ['task_id' => $created->id, 'body' => 'نظر از دستیار', 'request_id' => 'task-comment-0001'];
        $reply = $this->payload(AppServer::actingAs($me)->tool(AddCommentTool::class, $comment));
        $this->assertSame($reply, $this->payload(AppServer::actingAs($me)->tool(AddCommentTool::class, $comment)));
        $this->assertSame(1, Reply::where('repliable_type', Task::class)->where('repliable_id', $created->id)->where('type', TaskActivityType::Comment->value)->count());

        AppServer::actingAs($me)->tool(AddCommentTool::class, ['body' => str_repeat('ا', 4001), 'request_id' => 'task-comment-0003'] + $comment)->assertHasErrors();

        $outsider = $this->tokenFor($this->member(), ['taskboard:write']);
        AppServer::actingAs($outsider)->tool(AddCommentTool::class, ['request_id' => 'task-comment-0002'] + $comment)->assertHasErrors()->assertSee('Not available.');
        $this->assertSame(1, Reply::where('repliable_type', Task::class)->where('repliable_id', $created->id)->where('type', TaskActivityType::Comment->value)->count());
        $this->assertContains('projects:write', McpService::abilities());
    }

    public function test_project_task_tools_follow_the_task_board_switch_and_never_share_a_request_id_with_personal_tasks(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['projects:read', 'projects:write', 'taskboard:write']);
        $project = Project::factory()->create(['owner_id' => $viewer->id, 'member_ids' => [], 'departments' => []]);
        $shared = ['title' => 'همان عنوان', 'request_id' => 'shared-req-000001'];

        $this->assertSame(['projects_create_task', 'projects_list_project_tasks', 'projects_list_projects', 'projects_read_project', 'taskboard_add_comment', 'taskboard_create_task'], $this->names(AppServer::actingAs($me)->tools()));

        $this->payload(AppServer::actingAs($me)->tool(CreateTaskTool::class, $shared));
        AppServer::actingAs($me)->tool(CreateProjectTaskTool::class, ['project_id' => $project->id] + $shared)->assertHasErrors();

        $project->delete();
        AppServer::actingAs($me)->tool(CreateProjectTaskTool::class, ['project_id' => $project->id, 'title' => 'پس از حذف', 'request_id' => 'shared-req-000002'])->assertHasErrors()->assertSee('Not available.');

        config(['app.off' => ['taskboard:mcp']]);
        $this->assertSame(['projects_list_projects', 'projects_read_project'], $this->names(AppServer::actingAs($me)->tools()));
        config(['app.off' => []]);
    }

    public function test_notification_list_shows_only_the_owners_bell_rows_and_never_changes_state(): void
    {
        $viewer = $this->member();
        $me = $this->tokenFor($viewer, ['notify:read', 'taskboard:read', 'ths:read']);
        $other = $this->member();
        $admin = $this->member(['role' => 'admin']);
        $make = fn (User $user, array $data, $read = null): DatabaseNotification => DatabaseNotification::create([
            'id' => Str::uuid()->toString(),
            'type' => 'Filament\Notifications\DatabaseNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => $data + ['format' => 'filament'],
            'read_at' => $read,
        ]);
        $unread = $make($viewer, ['title' => '<b>عنوان</b>', 'body' => 'متن اعلان', 'menu_key' => 'tasks-controller:nudge', 'actions' => [['name' => 'view', 'url' => 'https://example.test/tasks?open=5'], ['name' => 'read', 'url' => null]]]);
        $hidden = $make($viewer, ['title' => 'تیکت', 'body' => 'متن', 'menu_key' => 'ths-controller:nudge']);
        $read = $make($viewer, ['title' => 'خوانده', 'body' => 'متن', 'menu_key' => 'tasks-controller:nudge'], now());
        $make($viewer, ['title' => 'بدون قالب', 'format' => 'plain']);
        $foreign = $make($other, ['title' => 'دیگری', 'body' => 'متن']);
        $make($admin, ['title' => 'مدیر', 'body' => 'متن', 'menu_key' => 'tasks-controller:nudge']);
        $make($viewer, ['title' => 'بدون بخش', 'body' => 'متن']);
        $make($viewer, ['title' => 'بخش بدون ابزار', 'body' => 'متن', 'menu_key' => 'dms-controller:nudge']);
        $before = DatabaseNotification::count();
        $ids = fn (array $args = []) => collect($this->payload(AppServer::actingAs($me)->tool(ListNotificationsTool::class, $args)))->pluck('id')->sort()->values()->all();

        $this->assertSame(collect([$unread->id, $hidden->id])->sort()->values()->all(), $ids());
        $this->assertSame(collect([$unread->id, $hidden->id, $read->id])->sort()->values()->all(), $ids(['unread_only' => false]));

        $row = collect($this->payload(AppServer::actingAs($me)->tool(ListNotificationsTool::class)))->firstWhere('id', $unread->id);
        $this->assertSame(['id', 'title', 'body', 'truncated', 'path', 'read', 'created_at'], array_keys($row));
        $this->assertSame('عنوان', $row['title']);
        $this->assertSame('/tasks', $row['path']);
        $this->assertFalse($row['read']);

        config(['app.off' => ['ths']]);
        $this->assertSame([$unread->id], $ids());
        config(['app.off' => []]);

        AppServer::actingAs($me)->tool(ListNotificationsTool::class, ['unread_only' => ['yes']])->assertHasErrors();
        AppServer::actingAs($me)->tool(ListNotificationsTool::class, ['limit' => 31])->assertHasErrors();

        $adminIds = collect($this->payload(AppServer::actingAs($this->tokenFor($admin, ['notify:read', 'taskboard:read']))->tool(ListNotificationsTool::class)))->pluck('title')->all();
        $this->assertSame(['مدیر'], $adminIds);
        $this->assertNull($unread->fresh()->read_at);
        $this->assertNull($hidden->fresh()->read_at);
        $this->assertNull($foreign->fresh()->read_at);
        $this->assertSame($before, DatabaseNotification::count());
    }

    public function test_notification_list_discloses_only_modules_the_key_may_read(): void
    {
        $viewer = $this->member();
        $make = fn (string $key, string $title): DatabaseNotification => DatabaseNotification::create([
            'id' => Str::uuid()->toString(),
            'type' => 'Filament\Notifications\DatabaseNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $viewer->id,
            'data' => ['format' => 'filament', 'title' => $title, 'body' => 'متن', 'menu_key' => $key],
        ]);
        $rows = [$make('contacts-controller:nudge', 'پیام'), $make('ths-controller:nudge', 'تیکت'), $make('tasks-controller:nudge', 'وظیفه'), $make('dms-controller:nudge', 'سند')];
        $titles = fn (array $abilities) => collect($this->payload(AppServer::actingAs($this->tokenFor($viewer, $abilities))->tool(ListNotificationsTool::class)))->pluck('title')->sort()->values()->all();

        $this->assertSame([], $titles(['notify:read']));
        $this->assertSame(['تیکت'], $titles(['notify:read', 'ths:read']));
        $this->assertSame(collect(['تیکت', 'وظیفه'])->sort()->values()->all(), $titles(['notify:read', 'ths:read', 'taskboard:read']));
        $this->assertSame(collect(['پیام', 'تیکت'])->sort()->values()->all(), $titles(['notify:read', 'ths:read', 'contact:read']));

        config(['app.off' => ['contact:mcp']]);
        $this->assertSame(['تیکت'], $titles(['notify:read', 'ths:read', 'contact:read']));
        config(['app.off' => ['ths']]);
        $this->assertSame([], $titles(['notify:read', 'ths:read']));
        config(['app.off' => []]);

        foreach ($rows as $row) {
            $this->assertNull($row->fresh()->read_at);
        }

        $this->assertSame(4, DatabaseNotification::where('notifiable_id', $viewer->id)->count());
    }

    public function test_reservation_create_replays_its_receipt_after_the_booking_permission_was_revoked(): void
    {
        $this->clearSeatPolicies();
        $booker = $this->member(['booking' => ['all' => true]]);
        $me = $this->tokenFor($booker, ['reservation:write']);
        $resource = $this->seatResource('mcp-revoke-seat');
        $args = ['resource_id' => $resource->id, 'date' => $this->jalaliDay(1), 'request_id' => 'resv-revoke-00001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));
        $booker->update(['booking' => []]);
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));
        $free = $this->seatResource('mcp-revoke-seat-free');

        $this->assertSame(['Not available.'], $this->errors(AppServer::actingAs($me)->tool(CreateReservationTool::class, ['resource_id' => $free->id, 'request_id' => 'resv-revoke-00002'] + $args)));
        $this->assertSame($first, $replay);
        $this->assertSame(1, Reservation::where('resource_id', $resource->id)->count());
        $this->assertSame(0, Reservation::where('resource_id', $free->id)->count());
    }

    public function test_reservation_create_replays_its_receipt_after_the_resource_was_archived(): void
    {
        $this->clearSeatPolicies();
        $me = $this->tokenFor($this->member(['booking' => ['all' => true]]), ['reservation:write']);
        $resource = $this->seatResource('mcp-archive-seat');
        $args = ['resource_id' => $resource->id, 'date' => $this->jalaliDay(1), 'request_id' => 'resv-archive-0001'];

        $first = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));
        $resource->update(['status' => 'inactive']);
        $replay = $this->payload(AppServer::actingAs($me)->tool(CreateReservationTool::class, $args));
        AppServer::actingAs($me)->tool(CreateReservationTool::class, ['request_id' => 'resv-archive-0002'] + $args)->assertHasErrors();

        $this->assertSame($first, $replay);
        $this->assertSame(1, Reservation::where('resource_id', $resource->id)->count());
    }
}
