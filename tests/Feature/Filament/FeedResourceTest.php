<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\CreateRecord;
use App\Filament\Pages\EditRecord;
use App\Filament\Pages\ListRecords;
use App\Filament\RelationManagers\RelationManager;
use App\Filament\Resources\FeedResource\RelationManagers\CommentsRelationManager;
use App\Filament\Resources\FeedResource\RelationManagers\PollsRelationManager;
use App\Filament\Resources\FeedResource\RelationManagers\ReactionsRelationManager;
use App\Filament\Resources\FeedResource;
use App\Filament\Resources\FeedResource\Exports\FeedExporter;
use Filament\Actions\Exports\Models\Export;
use App\Filament\Resources\FeedResource\Pages\CreateFeed;
use App\Filament\Resources\FeedResource\Pages\EditFeed;
use App\Filament\Resources\FeedResource\Pages\ListFeeds;
use App\Filament\Resources\FeedResource\Schemas\FeedFormPresenter;
use App\Traits\Filament\HandlesActionExceptions;
use App\Traits\Filament\HandlesDroppedFiles;
use App\Traits\Filament\HandlesSaveExceptions;
use App\Models\Department;
use App\Models\Event;
use App\Models\Feed;
use App\Models\Permission;
use App\Models\Profile;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedResourceTest extends TestCase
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

    private function developer(): User
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'role' => 'developer']);
        Permission::create(['user_id' => $user->id, 'is_super_admin' => true]);

        return $user;
    }

    public function test_list_renders_and_shows_factory_feed_row()
    {
        $admin = $this->developer();

        $feed = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p>0-list-row</p>',
        ]);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$feed]);
    }

    public function test_create_feed_persists_content_category_and_user()
    {
        $admin = $this->developer();

        Livewire::actingAs($admin)->test(CreateFeed::class)
            ->fillForm([
                'content' => '<p>0-create-body</p>',
                'category' => 'General',
                'user_id' => $admin->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('feeds', [
            'user_id' => $admin->id,
            'category' => 'General',
        ]);

        $feed = Feed::where('user_id', $admin->id)->latest('id')->first();
        $this->assertNotNull($feed);
        $this->assertStringContainsString('0-create-body', (string) $feed->content);
    }

    public function test_non_poll_feed_create_drops_stale_poll_state()
    {
        $admin = $this->developer();

        Livewire::actingAs($admin)->test(CreateFeed::class)
            ->fillForm([
                'content' => '<p>0-non-poll-body</p>',
                'category' => 'General',
                'user_id' => $admin->id,
                'poll_mode' => 'multiple',
                'poll_options' => [['option' => '']],
                'poll_secret_enabled' => true,
                'poll_secret_until' => '2030-01-01 10:00:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $feed = Feed::where('user_id', $admin->id)->latest('id')->firstOrFail();
        $this->assertEmpty($feed->poll_options);
        $this->assertNull($feed->poll_secret);
        $this->assertSame('General', $feed->category);
    }

    public function test_video_upload_with_disallowed_mime_type_shows_farsi_message()
    {
        $this->app->setLocale('fa');
        $admin = $this->developer();

        $component = Livewire::actingAs($admin)->test(CreateFeed::class)
            ->fillForm([
                'content' => '<p>0-video-mime</p>',
                'category' => 'General',
                'user_id' => $admin->id,
                'media_videos' => UploadedFile::fake()->create('clip.mkv', 500, 'video/x-matroska'),
            ])
            ->call('create');

        $messages = $component->instance()->getErrorBag()->get('data.media_videos');

        $this->assertNotEmpty($messages);
        $this->assertStringStartsWith('ویدیوها باید فایلی از نوع', $messages[0]);
        foreach (['must', 'field', 'required', 'invalid'] as $englishWord) {
            $this->assertStringNotContainsStringIgnoringCase($englishWord, $messages[0]);
        }
    }

    public function test_oversized_upload_via_livewire_endpoint_shows_farsi_message()
    {
        $this->app->setLocale('fa');
        $admin = $this->developer();
        $this->withoutExceptionHandling();

        $signed = URL::signedRoute('livewire.upload-file');

        try {
            $this->actingAs($admin)->post($signed, [
                'files' => [UploadedFile::fake()->create('huge.mp4', 150000, 'video/mp4')],
            ]);
            $this->fail('Expected a ValidationException for the oversized upload.');
        } catch (ValidationException $exception) {
            $message = $exception->validator->errors()->first('files.0');

            $this->assertSame('فایل نباید بزرگ‌تر از 102400 کیلوبایت باشد.', $message);
            foreach (['must', 'field', 'required', 'invalid', 'files'] as $englishWord) {
                $this->assertStringNotContainsStringIgnoringCase($englishWord, $message);
            }
        }
    }

    public function test_create_feed_requires_content()
    {
        $admin = $this->developer();

        Livewire::actingAs($admin)->test(CreateFeed::class)
            ->fillForm([
                'category' => 'General',
                'user_id' => $admin->id,
            ])
            ->call('create')
            ->assertHasFormErrors(['content']);
    }

    public function test_edit_feed_updates_content()
    {
        $admin = $this->developer();

        $feed = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p>original</p>',
            'media_paths' => [],
            'poll_options' => [],
        ]);

        Livewire::actingAs($admin)->test(EditFeed::class, ['record' => $feed->getRouteKey()])
            ->assertSuccessful()
            ->fillForm(['content' => '<p>0-edited-body</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertStringContainsString('0-edited-body', (string) $feed->fresh()->content);
    }

    public function test_edit_heading_strips_html_tags_from_rich_content()
    {
        $this->app->setLocale('fa');
        $admin = $this->developer();
        $feed = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p><strong>☕️ محتوای html</strong></p>',
            'media_paths' => [],
            'poll_options' => [],
        ]);

        $heading = (string) Livewire::actingAs($admin)
            ->test(EditFeed::class, ['record' => $feed->getRouteKey()])
            ->assertSuccessful()
            ->instance()->getHeading();

        $this->assertStringContainsString('☕️ محتوای html', $heading);
        $this->assertStringNotContainsString('<p>', $heading);
        $this->assertStringNotContainsString('<strong>', $heading);
    }

    public function test_view_modal_heading_strips_html_tags_from_rich_content()
    {
        $this->app->setLocale('fa');
        $admin = $this->developer();
        $feed = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p><strong>☕️ محتوای html</strong></p>',
            'media_paths' => [],
            'poll_options' => [],
        ]);

        $component = Livewire::actingAs($admin)
            ->test(ListFeeds::class)
            ->assertSuccessful()
            ->mountTableAction('view', $feed);

        $action = $component->instance()->getMountedAction();
        $this->assertNotNull($action, 'view table action should mount');

        $heading = (string) $action->getModalHeading();

        $this->assertStringContainsString('نمایش', $heading);
        $this->assertStringContainsString('☕️ محتوای html', $heading);
        $this->assertStringNotContainsString('<p>', $heading);
        $this->assertStringNotContainsString('<strong>', $heading);
    }

    public function test_delete_action_removes_feed_record()
    {
        $admin = $this->developer();

        $feed = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p>0-delete-me</p>',
        ]);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->callTableAction(DeleteAction::class, $feed);

        $this->assertDatabaseMissing('feeds', ['id' => $feed->id]);
    }

    public function test_active_toggle_and_bulk_visibility_actions_set_active_and_inactive_rows_stay_listed()
    {
        $admin = $this->developer();
        $a = Feed::factory()->create(['user_id' => $admin->id, 'content' => '<p>0-vis-a</p>', 'active' => true]);
        $b = Feed::factory()->create(['user_id' => $admin->id, 'content' => '<p>0-vis-b</p>', 'active' => true]);

        $component = Livewire::actingAs($admin)->test(ListFeeds::class)
            ->call('updateTableColumnState', 'active', (string) $a->getKey(), false);

        $this->assertFalse((bool) $a->fresh()->active);
        $component->assertCanSeeTableRecords([$a->fresh(), $b]);

        $component->callTableBulkAction('bulk_deactivate', [$a, $b]);
        $this->assertFalse((bool) $a->fresh()->active);
        $this->assertFalse((bool) $b->fresh()->active);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->callTableBulkAction('bulk_activate', [$a, $b])
            ->filterTable('active', false)
            ->assertCanNotSeeTableRecords([$a, $b]);
        $this->assertTrue((bool) $a->fresh()->active);
        $this->assertTrue((bool) $b->fresh()->active);
    }

    public function test_audience_filter_scopes_list_to_feeds_shared_with_the_department()
    {
        $admin = $this->developer();
        $shared = Feed::factory()->create(['user_id' => $admin->id, 'content' => '<p>0-aud-shared</p>', 'departments' => ['ZZ-FA']]);
        $public = Feed::factory()->create(['user_id' => $admin->id, 'content' => '<p>0-aud-public</p>', 'departments' => null]);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->filterTable('audience', 'ZZ-FA')
            ->assertCanSeeTableRecords([$shared])
            ->assertCanNotSeeTableRecords([$public]);
    }

    public function test_category_filter_scopes_list_to_matching_feeds()
    {
        $admin = $this->developer();

        $general = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p>0-general</p>',
        ]);

        $event = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'Event',
            'content' => '<p>0-event</p>',
        ]);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->assertSuccessful()
            ->filterTable('category', 'General')
            ->assertCanSeeTableRecords([$general])
            ->assertCanNotSeeTableRecords([$event]);
    }

    public function test_has_media_filter_scopes_list_to_feeds_with_media()
    {
        $admin = $this->developer();

        $withMedia = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p>0-with-media</p>',
            'media_paths' => ['feed/image/0.jpg'],
        ]);

        $withoutMedia = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'General',
            'content' => '<p>0-no-media</p>',
            'media_paths' => [],
        ]);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->assertSuccessful()
            ->filterTable('has_media')
            ->assertCanSeeTableRecords([$withMedia])
            ->assertCanNotSeeTableRecords([$withoutMedia]);
    }

    public function test_user_filter_scopes_list_to_matching_user()
    {
        $admin = $this->developer();
        $otherUser = User::factory()->create();

        $adminFeed = Feed::factory()->create(['user_id' => $admin->id, 'category' => 'General', 'content' => '<p>0-admin-feed</p>']);
        $otherFeed = Feed::factory()->create(['user_id' => $otherUser->id, 'category' => 'General', 'content' => '<p>0-other-feed</p>']);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->assertSuccessful()
            ->filterTable('user_id', $admin->id)
            ->assertCanSeeTableRecords([$adminFeed])
            ->assertCanNotSeeTableRecords([$otherFeed]);
    }

    public function test_created_at_filter_scopes_to_the_given_date_range()
    {
        $admin = $this->developer();

        $inRange = Feed::factory()->create(['user_id' => $admin->id, 'category' => 'General', 'content' => '<p>0-in-range</p>']);
        $inRange->forceFill(['created_at' => now()->subDays(5)])->saveQuietly();

        $outOfRange = Feed::factory()->create(['user_id' => $admin->id, 'category' => 'General', 'content' => '<p>0-out-of-range</p>']);
        $outOfRange->forceFill(['created_at' => now()->subDays(60)])->saveQuietly();

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->assertSuccessful()
            ->filterTable('created_at', ['from' => now()->subDays(10)->toDateString(), 'until' => now()->toDateString()])
            ->assertCanSeeTableRecords([$inRange])
            ->assertCanNotSeeTableRecords([$outOfRange]);
    }

    public function test_sorting_by_category_id_created_at_and_user_orders_records_correctly()
    {
        $admin = $this->developer();
        $userA = User::factory()->create(['name' => '0-AAA-sort-user']);
        $userZ = User::factory()->create(['name' => '0-ZZZ-sort-user']);

        $first = Feed::factory()->create(['user_id' => $userA->id, 'category' => 'General', 'content' => '<p>0-sort-a</p>']);
        $first->forceFill(['created_at' => now()->subDays(60)])->saveQuietly();
        $second = Feed::factory()->create(['user_id' => $userZ->id, 'category' => 'Question', 'content' => '<p>0-sort-b</p>']);
        $second->forceFill(['created_at' => now()])->saveQuietly();

        $component = Livewire::actingAs($admin)->test(ListFeeds::class)
            ->set('tableRecordsPerPage', 1000)
            ->sortTable('category')
            ->assertSuccessful();

        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$first->id, $second->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('category', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$second->id, $first->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('id')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$first->id, $second->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('id', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$second->id, $first->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('created_at')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$first->id, $second->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('created_at', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$second->id, $first->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('user.name')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$first->id, $second->id], array_values(array_intersect($ids, [$first->id, $second->id])));

        $component->sortTable('user.name', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$second->id, $first->id], array_values(array_intersect($ids, [$first->id, $second->id])));
    }

    public function test_sorting_by_comments_reactions_and_polls_counts_orders_records_correctly()
    {
        $admin = $this->developer();
        $low = Feed::factory()->create(['user_id' => $admin->id, 'category' => 'General', 'content' => '<p>0-counts-low</p>']);
        $high = Feed::factory()->create(['user_id' => $admin->id, 'category' => 'General', 'content' => '<p>0-counts-high</p>']);
        $high->comments()->create(['user_id' => $admin->id, 'content' => 'test comment']);
        $high->reactions()->create(['user_id' => $admin->id, 'emoji' => '👍']);
        $high->polls()->create(['user_id' => $admin->id, 'option_index' => 0]);

        $component = Livewire::actingAs($admin)->test(ListFeeds::class)
            ->set('tableRecordsPerPage', 1000)
            ->sortTable('comments_count')
            ->assertSuccessful();

        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$low->id, $high->id], array_values(array_intersect($ids, [$low->id, $high->id])));

        $component->sortTable('comments_count', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$high->id, $low->id], array_values(array_intersect($ids, [$low->id, $high->id])));

        $component->sortTable('reactions_count')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$low->id, $high->id], array_values(array_intersect($ids, [$low->id, $high->id])));

        $component->sortTable('reactions_count', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$high->id, $low->id], array_values(array_intersect($ids, [$low->id, $high->id])));

        $component->sortTable('polls_count')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$low->id, $high->id], array_values(array_intersect($ids, [$low->id, $high->id])));

        $component->sortTable('polls_count', 'desc')->assertSuccessful();
        $ids = $component->instance()->getTableRecords()->pluck('id')->values()->all();
        $this->assertSame([$high->id, $low->id], array_values(array_intersect($ids, [$low->id, $high->id])));
    }

    public function test_all_table_groups_render_without_error()
    {
        $admin = $this->developer();
        Feed::factory()->create(['user_id' => $admin->id, 'category' => 'General', 'content' => '<p>0-group-row</p>']);

        Livewire::actingAs($admin)->test(ListFeeds::class)
            ->assertSuccessful()
            ->set('tableGrouping', 'category')
            ->assertSuccessful();
    }

    public function test_pages_are_reparented_and_wired_for_exception_presentation(): void
    {
        $bases = [
            CreateFeed::class => CreateRecord::class,
            EditFeed::class => EditRecord::class,
            ListFeeds::class => ListRecords::class,
        ];

        foreach ($bases as $page => $base) {
            $this->assertSame($base, get_parent_class($page));
        }

        $writers = [CreateFeed::class, EditFeed::class];

        foreach ($writers as $page) {
            $uses = class_uses_recursive($page);
            $this->assertArrayHasKey(HandlesActionExceptions::class, $uses);
            $this->assertArrayHasKey(HandlesSaveExceptions::class, $uses);
        }

        $managers = [CommentsRelationManager::class, PollsRelationManager::class, ReactionsRelationManager::class];

        foreach ($managers as $manager) {
            $this->assertSame(RelationManager::class, get_parent_class($manager));
            $this->assertArrayHasKey(HandlesActionExceptions::class, class_uses_recursive($manager));
        }
    }

    public function test_edit_tracked_file_columns_delete_only_the_dropped_media(): void
    {
        $probe = new class { use HandlesDroppedFiles { trackedFilePaths as public; deleteDroppedFiles as public; } };
        $tracked = (fn () => $this->trackedFileColumns())->call(new EditFeed());
        Storage::fake('public');
        foreach (['feed/image/old.jpg', 'feed/image/kept.jpg'] as $path) {
            Storage::disk('public')->put($path, 'x');
        }
        $record = Feed::factory()->create(['media_paths' => ['feed/image/old.jpg', 'feed/image/kept.jpg']]);
        $before = $probe->trackedFilePaths($record, $tracked);
        $this->assertEqualsCanonicalizing(['feed/image/old.jpg', 'feed/image/kept.jpg'], $before);

        $record->update(['media_paths' => ['feed/image/kept.jpg']]);
        $probe->deleteDroppedFiles($record, $before, $tracked);

        Storage::disk('public')->assertMissing('feed/image/old.jpg');
        Storage::disk('public')->assertExists('feed/image/kept.jpg');
    }

    public function test_pack_lottery_normalises_the_pool_and_freezes_a_closed_record(): void
    {
        $input = ['category' => 'Poll', 'lottery_enabled' => true, 'lottery_closes_at' => '2030-01-01 10:00:00', 'lottery_runners' => ['5']];
        $pool = fn (array $selected) => FeedFormPresenter::packLottery([...$input, 'lottery_pool' => $selected])['lottery']['pool'];

        $this->assertNull($pool(['all']));
        $this->assertNull($pool(['all', '1']));
        $this->assertNull($pool([]));
        $this->assertSame([1, 0], $pool(['1', '0']));
        $this->assertArrayNotHasKey('lottery_runners', FeedFormPresenter::packLottery($input));

        $closed = ['pool' => [0], 'closes_at' => '2020-01-01 10:00:00', 'prize' => 'old', 'runners' => [5]];
        $record = (new Feed())->forceFill(['category' => 'Poll', 'poll_options' => ['single', '1', '1', 'A', 'B'], 'lottery' => $closed]);

        $packed = FeedFormPresenter::packLottery([...$input, 'category' => 'General', 'poll_options' => null, 'lottery_pool' => ['all'], 'lottery_prize' => 'new', 'lottery_runners' => ['9']], $record);

        $this->assertSame('Poll', $packed['category']);
        $this->assertSame($record->poll_options, $packed['poll_options']);
        $this->assertSame([...$closed, 'prize' => 'new', 'runners' => [9], 'calendar' => false], $packed['lottery']);
    }

    public function test_lottery_calendar_switch_creates_and_removes_a_public_countdown_event(): void
    {
        $feed = Feed::factory()->create([
            'category' => 'Poll',
            'active' => true,
            'poll_options' => ['single', '1', '1', 'A', 'B'],
            'lottery' => ['calendar' => true, 'runners' => [], 'closes_at' => now()->addDays(2)->toDateTimeString()],
        ]);
        $event = fn () => Event::find($feed->lottery['event_id']);

        $this->assertFalse($event()->private);
        $this->assertTrue($event()->countdown['enabled']);

        $feed->update(['lottery' => [...$feed->lottery, 'calendar' => false]]);
        $this->assertNull($event());

        $feed->update(['lottery' => [...$feed->lottery, 'calendar' => true]]);
        $this->assertNotNull($event());
        $feed->polls()->create(['user_id' => $feed->user_id, 'option_index' => 0]);
        $feed->delete();

        $this->assertNull($event());
        $this->assertSame(0, $feed->polls()->count());
    }

    public function test_a_department_feeds_lottery_event_is_shared_with_that_department_and_follows_the_audience(): void
    {
        Department::firstOrCreate(['code' => 'ZL'], ['name' => 'ZL', 'description' => '']);
        $member = User::factory()->create(['status' => 'active', 'role' => 'user']);
        Profile::factory()->create(['user_id' => $member->id, 'department_id' => 'ZL']);

        $feed = Feed::factory()->create([
            'category' => 'Poll',
            'active' => true,
            'departments' => ['ZL'],
            'poll_options' => ['single', '1', '1', 'A', 'B'],
            'lottery' => ['calendar' => true, 'runners' => [], 'closes_at' => now()->addDays(2)->toDateTimeString()],
        ]);
        $event = fn () => Event::find($feed->lottery['event_id']);

        $this->assertTrue($event()->private);
        $this->assertContains($member->id, $event()->shares()->pluck('user_id')->all());

        Department::firstOrCreate(['code' => 'ZM'], ['name' => 'ZM', 'description' => '']);
        $member->profile->update(['department_id' => 'ZM']);
        $this->assertNotContains($member->id, $event()->shares()->pluck('user_id')->all());

        $this->travelTo(now()->addDays(3));
        $member->profile->update(['department_id' => 'ZL']);
        $this->assertNotContains($member->id, $event()->shares()->pluck('user_id')->all());
        $this->travelBack();

        $feed->update(['departments' => []]);

        $this->assertFalse($event()->private);
        $this->assertSame(0, $event()->shares()->count());
    }

    public function test_a_department_feed_refuses_organizers_who_are_all_outside_it(): void
    {
        Department::firstOrCreate(['code' => 'ZL'], ['name' => 'ZL', 'description' => '']);
        $outsider = User::factory()->create(['status' => 'active', 'role' => 'user']);

        Livewire::actingAs($this->developer())->test(CreateFeed::class)
            ->fillForm([
                'category' => 'Poll',
                'departments' => ['ZL'],
                'lottery_enabled' => true,
                'lottery_runners' => [$outsider->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['lottery_runners']);

        $insider = User::factory()->create(['status' => 'active', 'role' => 'user']);
        Profile::factory()->create(['user_id' => $insider->id, 'department_id' => 'ZL']);
        $gone = User::factory()->create(['status' => 'inactive', 'role' => 'user']);
        Profile::factory()->create(['user_id' => $gone->id, 'department_id' => 'ZL']);

        Livewire::actingAs($this->developer())->test(CreateFeed::class)
            ->fillForm(['category' => 'Poll', 'departments' => ['ZL'], 'lottery_enabled' => true, 'lottery_runners' => [$gone->id]])
            ->call('create')
            ->assertHasFormErrors(['lottery_runners']);

        Livewire::actingAs($this->developer())->test(CreateFeed::class)
            ->fillForm([
                'category' => 'Poll',
                'departments' => ['ZL'],
                'lottery_enabled' => true,
                'lottery_runners' => [$outsider->id, $insider->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors(['lottery_runners']);
    }

    public function test_removing_an_answer_clears_a_specific_eligible_selection(): void
    {
        $component = Livewire::actingAs($this->developer())->test(CreateFeed::class)
            ->fillForm([
                'category' => 'Poll',
                'poll_options' => [['option' => 'A'], ['option' => 'B'], ['option' => 'C']],
                'lottery_enabled' => true,
                'lottery_pool' => [1],
            ]);

        $component->callFormComponentAction('poll_options', 'delete', arguments: ['item' => array_key_first($component->get('data.poll_options'))])
            ->assertSet('data.lottery_pool', []);
    }

    public function test_a_hidden_poll_refuses_a_lottery_limited_to_one_answer(): void
    {
        $admin = $this->developer();
        $admin->update(['extra' => ['preferences' => ['persian_dates' => false]]]);

        Livewire::actingAs($admin)->test(CreateFeed::class)
            ->fillForm([
                'content' => '<p>0-lottery-secret</p>',
                'category' => 'Poll',
                'user_id' => $admin->id,
                'poll_options' => [['option' => 'A'], ['option' => 'B']],
                'poll_secret_enabled' => true,
                'lottery_enabled' => true,
                'lottery_pool' => [0],
                'lottery_runners' => [$admin->id],
                'lottery_closes_at' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->call('create')
            ->assertHasFormErrors(['lottery_pool']);
    }

    public function test_create_feed_persists_the_lottery_settings(): void
    {
        $admin = $this->developer();
        $admin->update(['extra' => ['preferences' => ['persian_dates' => false]]]);

        Livewire::actingAs($admin)->test(CreateFeed::class)
            ->fillForm([
                'content' => '<p>0-lottery-create</p>',
                'category' => 'Poll',
                'user_id' => $admin->id,
                'poll_options' => [['option' => 'A'], ['option' => 'B']],
                'lottery_enabled' => true,
                'lottery_pool' => ['all'],
                'lottery_runners' => [$admin->id],
                'lottery_closes_at' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lottery = Feed::where('user_id', $admin->id)->latest('id')->firstOrFail()->lottery;
        $this->assertNull($lottery['pool']);
        $this->assertSame([$admin->id], $lottery['runners']);
    }

    public function test_a_closed_lottery_stays_editable_for_the_prize_while_its_rules_and_votes_are_locked(): void
    {
        $admin = $this->developer();
        $admin->update(['extra' => ['preferences' => ['persian_dates' => false]]]);
        $closesAt = now()->subDay()->toDateTimeString();
        $feed = Feed::factory()->create([
            'user_id' => $admin->id,
            'category' => 'Poll',
            'content' => '<p>0-lottery-closed</p>',
            'poll_options' => ['single', '1', '1', 'A', 'B'],
            'lottery' => ['pool' => [0], 'runners' => [$admin->id], 'closes_at' => $closesAt],
        ]);
        $vote = $feed->polls()->create(['user_id' => $admin->id, 'option_index' => 0]);
        $runner = User::factory()->create(['status' => 'active', 'role' => 'user']);

        Livewire::actingAs($admin)->test(EditFeed::class, ['record' => $feed->getRouteKey()])
            ->assertFormFieldDisabled('category')
            ->assertFormFieldDisabled('poll_mode')
            ->assertFormFieldDisabled('poll_options')
            ->fillForm(['lottery_prize' => '0-prize', 'lottery_runners' => [$runner->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = $feed->fresh();
        $this->assertSame('Poll', $saved->category);
        $this->assertSame(['single', '1', '1', 'A', 'B'], $saved->poll_options);
        $this->assertSame('0-prize', $saved->lottery['prize']);
        $this->assertSame([$runner->id], $saved->lottery['runners']);
        $this->assertSame([0], $saved->lottery['pool']);
        $this->assertSame($closesAt, $saved->lottery['closes_at']);

        Livewire::actingAs($admin)->test(PollsRelationManager::class, ['ownerRecord' => $saved, 'pageClass' => EditFeed::class])
            ->assertTableActionHidden(DeleteAction::class, $vote);
    }

    public function test_export_carries_poll_results_and_lottery_winners(): void
    {
        $feed = Feed::factory()->create([
            'category' => 'Poll',
            'poll_options' => ['A', 'B'],
        ]);
        $feed->polls()->create(['user_id' => User::factory()->create()->id, 'option_index' => 1]);
        $feed->lottery = ['prize' => 'Gift', 'winners' => [
            ['user_id' => 1, 'name' => 'Present', 'absent_at' => null],
            ['user_id' => 2, 'name' => 'Gone', 'absent_at' => now()->toDateTimeString()],
        ]];

        $columns = ['poll_results', 'lottery_prize', 'lottery_winner_count', 'lottery_winners'];
        $export = new FeedExporter(new Export(), array_combine($columns, $columns), []);

        $this->assertEquals(
            ['A: 0، B: 1', 'Gift', 1, 'Present، Gone ' . __('resources/feed/strings.lottery.absent')],
            $export($feed),
        );
    }

    public function test_group_and_query_closures_use_correct_param_names(): void
    {
        $files = [
            base_path('app/Filament/Resources/FeedResource/Schemas/FeedTablePresenter.php'),
        ];

        $recordMethods = ['getTitleFromRecordUsing', 'getKeyFromRecordUsing', 'getDescriptionFromRecordUsing'];
        $queryMethods = ['modifyQueryUsing', 'groupQueryUsing', 'orderQueryUsing', 'scopeQueryByKeyUsing', 'scopeQueryUsing', 'query'];

        $offenders = [];

        foreach ([[$recordMethods, 'record'], [$queryMethods, 'query']] as [$methods, $expectedName]) {
            $pattern = '/\\b(' . implode('|', $methods) . ')\\s*\\(\\s*(?:static\\s+)?(?:function|fn)\\s*\\(([^)]*)\\)/s';

            foreach ($files as $path) {
                $contents = file_get_contents($path);

                if (!preg_match_all($pattern, $contents, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
                    continue;
                }

                foreach ($matches as $match) {
                    $method = $match[1][0];
                    $paramList = $match[2][0];
                    $offset = $match[0][1];

                    $firstParam = trim(explode(',', $paramList)[0] ?? '');

                    if ($firstParam === '') {
                        continue;
                    }

                    if (!preg_match('/^(?<type>[^$]*)\\$(?<name>[A-Za-z_][A-Za-z0-9_]*)/', $firstParam, $m)) {
                        continue;
                    }

                    $hasType = trim($m['type']) !== '';
                    $name = $m['name'];

                    if ($name === $expectedName || $hasType) {
                        continue;
                    }

                    $line = substr_count(substr($contents, 0, $offset), "\n") + 1;
                    $offenders[] = basename($path) . ":{$line} {$method}(fn(\${$name}) => ...)";
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "Closure param must be named \$record/\$query (or carry an explicit type hint) so Filament's by-name evaluate() injection binds correctly:\n" . implode("\n", $offenders),
        );
    }
}
