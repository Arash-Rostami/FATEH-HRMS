<?php

namespace Tests\Feature\Services;

use App\Livewire\Dashboard\Profile\Actions\RevokeAgentTokenAction;
use App\Models\Concerns\HasMenuState;
use App\Models\EnergyTest;
use App\Models\Event;
use App\Models\Reminder;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Reservation;
use App\Models\Task;
use App\Models\User;
use App\Models\Ticket;
use App\Services\Reservation\EventSyncService;
use App\Services\Menu\Indicators\ThsBadge;
use App\Services\Menu\Indicators\UnseenAiReports;
use App\Services\Menu\Indicators\UnseenLaunchpads;
use App\Services\Menu\StateService;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class StateServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        DB::beginTransaction();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        Cache::flush();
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

    public function test_query_budget_per_menu_rebuild_stays_at_the_recorded_ceiling(): void
    {
        $this->actingAs(User::factory()->create(['status' => 'active', 'role' => 'user']));
        app(StateService::class)->get();

        $this->assertQueryBudget(['menu_rebuild' => 18], [
            '_flush' => fn () => StateService::flush(),
            'menu_rebuild' => fn () => app(StateService::class)->get(),
        ]);
    }

    public function test_one_persons_private_change_does_not_refresh_everyone(): void
    {
        Bus::fake();
        $user = User::factory()->create(['status' => 'active', 'role' => 'user']);
        $this->actingAs($user);
        $task = Task::factory()->ownedBy($user)->withStatus('todo')->create();
        $project = Project::factory()->create(['owner_id' => $user->id]);
        $profile = Profile::factory()->create(['user_id' => $user->id]);
        $reservation = Reservation::factory()->create(['user_id' => $user->id, 'status' => 'cancelled']);
        $user->createToken('budget', ['read'], now()->addDay());

        $everyone = fn (callable $write): bool => $this->bumpsGlobalVersion($write);

        $result = [
            'taskDelete' => $everyone(fn () => $task->delete()),
            'projectRename' => $everyone(fn () => $project->update(['name' => 'renamed ' . $project->id])),
            'profileAboutMe' => $everyone(fn () => $profile->fresh()->update(['about_me' => ['bio' => 'x']])),
            'energyTest' => $everyone(fn () => EnergyTest::factory()->create(['user_id' => $user->id])),
            'reservationPurge' => $everyone(fn () => app(EventSyncService::class)->purge($reservation->fresh())),
            'overdueSweep' => $everyone(fn () => Artisan::call('tasks:sweep-overdue')),
            'tokenRevoke' => $everyone(fn () => app(RevokeAgentTokenAction::class)->all($user)),
        ];

        $this->assertSame(array_fill_keys(array_keys($result), false), $result);
        $this->assertTrue($everyone(fn () => $profile->fresh()->update(['position' => 'head of ' . $profile->id])));
    }

    public function test_a_host_delete_and_an_owner_change_name_everyone_whose_count_moves(): void
    {
        Bus::fake();
        [$owner, $watcher, $next] = User::factory()->count(3)->create(['status' => 'active'])->all();
        $task = Task::factory()->ownedBy($owner)->create();
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $task->reminders()->save(Reminder::factory()->make(['user_id' => $watcher->id]));
        $project->reminders()->save(Reminder::factory()->make(['user_id' => $watcher->id]));
        $event = Event::factory()->create(['user_id' => $owner->id, 'private' => true]);
        $event->user_id = $next->id;

        $this->assertContains($owner->id, $event->stateParticipants('updated'));
        $this->assertContains($watcher->id, $task->fresh()->stateParticipants('deleted'));
        $this->assertContains($watcher->id, $project->fresh()->stateParticipants('deleted'));
        $this->assertNotContains($watcher->id, $project->fresh()->stateParticipants('updated'));
    }

    public function test_only_the_listed_places_may_refresh_everyone(): void
    {
        $flushing = collect(File::allFiles(app_path()))
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.php') && str_contains($file->getContents(), 'StateService::flush('))
            ->map(fn ($file) => $file->getBasename('.php'))
            ->sort()->values()->all();

        $global = collect(File::files(app_path('Models')))
            ->filter(fn ($file) => $file->getExtension() === 'php')
            ->map(fn ($file) => 'App\\Models\\' . $file->getBasename('.php'))
            ->filter(fn (string $class) => in_array(HasMenuState::class, class_uses_recursive($class), true) && ! method_exists($class, 'stateParticipants'))
            ->map(fn (string $class) => class_basename($class))
            ->sort()->values()->all();

        $this->assertSame([
            'ActivateLaunchpadAction', 'ArchiveStaleDoneTasks', 'BackfillLegacyTaskProjects', 'CreateLaunchpadAction',
            'CreateSuggestionAction', 'DeactivateLaunchpadAction', 'Department', 'HasLaunchpadHooks', 'HasMenuState',
            'LaunchpadTablePresenter', 'MarkImplementationCompleteAction', 'MarkMessagesAsReadAction',
            'SubmitDecisionAction', 'SubmitFeedbackAction', 'UpdateLaunchpadAction',
        ], $flushing, 'a new global flush needs a reason: name the people with refreshUsersOrFlush instead');
        $this->assertSame(['Ad', 'Feed', 'Media', 'Photo', 'Post', 'Suggestion'], $global, 'a new HasMenuState model must define stateParticipants');
    }

    private function bumpsGlobalVersion(callable $write): bool
    {
        $version = StateService::version();
        DB::connection()->setTransactionManager(new class extends DatabaseTransactionsManager {
            public function afterCommitCallbacksShouldBeExecuted($level)
            {
                return $level <= 1;
            }
        });

        $write();

        DB::connection()->setTransactionManager(app('db.transactions'));

        return StateService::version() !== $version;
    }

    public function test_lit_peeks_the_cached_map_and_defaults_to_true_when_unknown(): void
    {
        $this->assertTrue(StateService::lit(7, 'media-controller'));

        $version = StateService::version();
        $this->assertTrue(StateService::lit(7, 'media-controller'));

        Cache::forever('menu_state:ugen:7', 'gen7');
        Cache::put("menu_state:v{$version}:ggen7:u7", ['map' => ['media-controller' => false, 'ths-controller' => true], 'revs' => []], 60);
        $this->assertFalse(StateService::lit(7, 'media-controller'));
        $this->assertTrue(StateService::lit(7, 'ths-controller'));
        $this->assertTrue(StateService::lit(7, 'unknown-key'));
        $this->assertTrue(StateService::lit(8, 'media-controller'));

        Cache::put("menu_state:v{$version}:ggen7:u7", ['map' => ['media-controller' => true], 'revs' => []], 60);
        $this->assertTrue(StateService::lit(7, 'media-controller'));
    }

    public function test_an_old_flat_cached_entry_is_discarded_and_rebuilt(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($user);
        $state = app(StateService::class);
        $state->get();
        $key = 'menu_state:v' . StateService::version() . ':g' . StateService::generation($user->id) . ":u{$user->id}";
        Cache::put($key, ['ths-controller' => false], 60);

        $this->assertArrayHasKey('ths-controller', $state->get());
        $this->assertIsArray($state->revs());
        $this->assertArrayHasKey('map', Cache::get($key));
        $this->assertArrayHasKey('revs', Cache::get($key));
    }

    private function assigneeWithTicket(array $overrides = []): array
    {
        $assignee = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($assignee);
        $ticket = Ticket::factory()->create(['assigned_to' => $assignee->id, 'status' => 'in-progress', ...$overrides]);

        return [$assignee, $ticket];
    }

    public function test_revs_hold_only_lit_rows_that_define_a_rev(): void
    {
        $this->assigneeWithTicket();

        $state = app(StateService::class);
        $map = $state->get();
        $revs = $state->revs();

        $this->assertTrue($map['ths-controller']);
        $this->assertArrayHasKey('ths-controller', $revs);
        $this->assertMatchesRegularExpression('/^\d+\|/', $revs['ths-controller']);
        $this->assertArrayNotHasKey('contacts-controller', $revs);
        $this->assertArrayNotHasKey('energy-controller', $revs);
        foreach (array_keys($revs) as $key) {
            $this->assertTrue($map[$key]);
        }
    }

    public function test_revs_are_empty_for_a_guest(): void
    {
        $this->assertSame([], app(StateService::class)->revs());
    }

    public function test_snapshot_returns_the_map_and_revs_of_the_same_cached_entry(): void
    {
        $this->assigneeWithTicket();
        $state = app(StateService::class);

        $snapshot = $state->snapshot();

        $this->assertSame($state->get(), $snapshot['map']);
        $this->assertSame($state->revs(), $snapshot['revs']);
        $this->assertSame(Cache::get('menu_state:v' . StateService::version() . ':g' . StateService::generation(auth()->id()) . ':u' . auth()->id()), $snapshot);
    }

    public function test_a_second_alert_on_a_lit_row_changes_that_rows_rev_after_a_flush(): void
    {
        [$assignee] = $this->assigneeWithTicket();
        $before = app(StateService::class)->revs()['ths-controller'];

        Ticket::factory()->create(['assigned_to' => $assignee->id, 'status' => 'in-progress']);
        StateService::flush();

        $this->assertNotSame($before, app(StateService::class)->revs()['ths-controller']);
    }

    public function test_an_unrelated_flush_leaves_every_rev_unchanged(): void
    {
        $this->assigneeWithTicket();
        $before = app(StateService::class)->revs();

        StateService::flush();
        StateService::flush();

        $this->assertSame($before, app(StateService::class)->revs());
    }

    public function test_a_throwing_rev_is_omitted_while_other_rows_survive(): void
    {
        $this->assigneeWithTicket();
        app()->bind(UnseenAiReports::class, fn () => new class extends UnseenAiReports {
            public function isActive(): bool
            {
                return true;
            }

            public function rev(): ?string
            {
                throw new RuntimeException('boom');
            }
        });

        $revs = app(StateService::class)->revs();

        $this->assertArrayNotHasKey('ai-report-controller', $revs);
        $this->assertArrayHasKey('ths-controller', $revs);
    }

    public function test_a_same_count_replacement_changes_the_count_and_max_marker_of_a_timestamp_row(): void
    {
        [, $ticket] = $this->assigneeWithTicket(['updated_at' => now()->subDays(2)]);
        $before = app(StateService::class)->revs()['ths-controller'];

        $ticket->delete();
        Ticket::factory()->create(['assigned_to' => auth()->id(), 'status' => 'in-progress', 'updated_at' => now()]);
        StateService::flush();
        $after = app(StateService::class)->revs()['ths-controller'];

        $this->assertNotSame($before, $after);
        $this->assertSame(explode('|', $before)[0], explode('|', $after)[0]);
    }

    public function test_viewed_today_is_false_for_guest_and_before_marking(): void
    {
        $this->assertFalse(StateService::viewedToday('home'));

        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        $this->assertFalse(StateService::viewedToday('home'));
    }

    public function test_mark_viewed_makes_tab_viewed_today_for_authed_user(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        StateService::markViewed('home');

        $this->assertTrue(StateService::viewedToday('home'));
    }

    public function test_mark_viewed_is_idempotent_and_does_not_overwrite_the_cached_date(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        StateService::markViewed('home');
        $key = "tab_viewed:home:{$user->id}";
        $first = Cache::get($key);

        StateService::markViewed('home');
        $this->assertSame($first, Cache::get($key));
    }

    public function test_mark_viewed_refreshes_only_the_acting_user_under_targeted_flush(): void
    {
        config(['menu.targeted_state_flush' => true]);
        $user = User::factory()->create(['status' => 'active']);
        $bystander = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        StateService::refreshFor($bystander->id);
        $version = StateService::version();
        $bystanderGeneration = (string) Cache::get("menu_state:ugen:{$bystander->id}");

        StateService::markViewed('calendar');

        $this->assertNotSame('0', (string) Cache::get("menu_state:ugen:{$user->id}"), 'the acting user generation is refreshed');
        $this->assertSame($bystanderGeneration, (string) Cache::get("menu_state:ugen:{$bystander->id}"), 'a bystander generation must stay untouched');
        $this->assertSame($version, StateService::version(), 'markViewed must not bump the global version');
    }

    public function test_flush_bumps_version_cache_key_to_a_new_precise_timestamp(): void
    {
        Cache::forever('menu_state:version', 1000);

        StateService::flush();

        $this->assertNotSame(1000, Cache::get('menu_state:version'));
    }

    public function test_viewed_today_is_per_tab_and_per_user(): void
    {
        $user1 = User::factory()->create(['status' => 'active']);
        $user2 = User::factory()->create(['status' => 'active']);

        $this->actingAs($user1);
        StateService::markViewed('home');
        $this->assertTrue(StateService::viewedToday('home'));
        $this->assertFalse(StateService::viewedToday('links'));

        $this->actingAs($user2);
        $this->assertFalse(StateService::viewedToday('home'));
    }

    public function test_ths_and_ai_report_indicators_are_registered_in_the_menu_state_map(): void
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'active']);
        $this->actingAs($user);

        $state = app(StateService::class)->get();

        $this->assertArrayHasKey('ths-controller', $state);
        $this->assertArrayHasKey('ai-report-controller', $state);
        $this->assertArrayHasKey('launchpad-controller', $state);
        $this->assertSame('ths-controller', (new ThsBadge())->getKey());
        $this->assertSame('ai-report-controller', (new UnseenAiReports())->getKey());
        $this->assertSame('launchpad-controller', (new UnseenLaunchpads())->getKey());
    }
}
