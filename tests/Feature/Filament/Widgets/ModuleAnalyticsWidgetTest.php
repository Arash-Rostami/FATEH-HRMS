<?php

namespace Tests\Feature\Filament\Widgets;

use App\Models\Task;
use App\Filament\Widgets\ModuleAnalyticsWidget;
use App\Livewire\Dashboard\AiReport\Presentation\AiReportPresenter;
use App\Models\AiReport;
use App\Models\Department;
use App\Models\EnergyTest;
use App\Models\KnowledgeProgress;
use App\Models\Media;
use App\Models\NotifyRule;
use App\Models\Permission;
use App\Models\Profile;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class ModuleAnalyticsWidgetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        DB::beginTransaction();
        Cache::flush();
        Once::flush();
    }

    protected function tearDown(): void
    {
        Cache::flush();
        Once::flush();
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

    private function widget(): ModuleAnalyticsWidget
    {
        return (new ReflectionClass(ModuleAnalyticsWidget::class))->newInstanceWithoutConstructor();
    }

    private function invoke(object $widget, string $method): array
    {
        $m = new ReflectionMethod($widget, $method);
        $m->setAccessible(true);

        return $m->invoke($widget);
    }

    public static function statMethodsProvider(): array
    {
        return [
            'usersData' => ['usersData'],
            'adsData' => ['adsData'],
            'aiReportsData' => ['aiReportsData'],
            'channelsData' => ['channelsData'],
            'contactsData' => ['contactsData'],
            'faqsData' => ['faqsData'],
            'formsData' => ['formsData'],
            'mediaData' => ['mediaData'],
            'linksData' => ['linksData'],
            'notifyData' => ['notifyData'],
            'permissionsData' => ['permissionsData'],
            'projectsData' => ['projectsData'],
            'remindersData' => ['remindersData'],
            'reservationPoliciesData' => ['reservationPoliciesData'],
            'resourcesData' => ['resourcesData'],
        ];
    }

    public function test_tabs_of_modules_the_tenant_switched_off_are_hidden_and_the_rest_stay(): void
    {
        $widget = (new ReflectionClass(ModuleAnalyticsWidget::class))->newInstanceWithoutConstructor();
        $keys = fn () => array_keys($widget->getAllTabs());

        $this->assertContains('notify', $keys());
        $this->assertContains('reservation_policies', $keys());

        config(['app.off' => ['notify', 'reservation', 'calendar']]);

        foreach (['notify', 'reservations', 'resources', 'reservation_policies', 'events'] as $hidden) {
            $this->assertNotContains($hidden, $keys());
        }

        $this->assertContains('users', $keys());
        $this->assertContains('tasks', $keys());
    }

    public function test_set_tab_ignores_a_tab_that_is_hidden_for_the_tenant_or_the_viewer(): void
    {
        $widget = $this->widget();
        $widget->activeTab = 'users';

        config(['app.off' => ['notify']]);
        $widget->setTab('notify');
        $this->assertSame('users', $widget->activeTab);

        $widget->setTab('media');
        $this->assertSame('users', $widget->activeTab);

        $widget->setTab('tasks');
        $this->assertSame('tasks', $widget->activeTab);
    }

    public function test_the_header_count_of_a_stale_hidden_forms_tab_runs_no_forms_query(): void
    {
        $widget = $this->widget();
        $widget->activeTab = 'forms';
        $queries = [];
        DB::listen(function ($query) use (&$queries) { $queries[] = $query->sql; });

        $this->assertSame(0, $widget->getActiveStatsCount());
        config(['app.off' => ['forms']]);
        $this->assertSame(0, $widget->getActiveStatsCount());
        $this->assertStringNotContainsString('form_submissions', implode(' ', $queries));
    }

    #[DataProvider('statMethodsProvider')]
    public function test_data_method_returns_array_of_stat_objects(string $method): void
    {
        $widget = $this->widget();
        $stats = $this->invoke($widget, $method);

        $this->assertIsArray($stats);
        $this->assertNotEmpty($stats);

        foreach ($stats as $stat) {
            $this->assertInstanceOf(Stat::class, $stat);
            $value = $stat->getValue();
            if (is_string($value) || is_numeric($value)) {
                $this->assertNotSame('', (string) $value);
            } else {
                $this->assertNotNull($value);
            }
        }
    }

    public function test_notify_data_ignores_one_off_rules_in_every_count(): void
    {
        $widget = $this->widget();
        $before = $this->invoke($widget, 'notifyData');

        NotifyRule::create(['name' => 'one off', 'model' => NotifyRule::ONE_OFF, 'events' => [], 'channels' => ['mail', 'sms'], 'subject' => 'one off', 'lines' => ['A line'], 'is_active' => true]);

        $after = $this->invoke($widget, 'notifyData');

        $this->assertSame(
            array_map(fn (Stat $s) => [$s->getValue(), $s->getDescription()], $before),
            array_map(fn (Stat $s) => [$s->getValue(), $s->getDescription()], $after),
        );
    }

    public function test_users_data_excludes_guest_but_includes_vip_in_total(): void
    {
        User::factory()->create(['status' => 'active', 'type' => 'guest']);
        $vip = User::factory()->create(['status' => 'active', 'type' => 'vip']);

        $widget = $this->widget();
        $stats = $this->invoke($widget, 'usersData');

        $expectedTotal = User::where('type', '!=', 'guest')->count();

        $this->assertSame($expectedTotal, $stats[0]->getValue());
        $this->assertContains($vip->id, User::where('type', '!=', 'guest')->pluck('id'), 'VIP must still be counted, only Guest is excluded');
    }

    public function test_users_data_splits_online_from_available_by_reachability(): void
    {
        $before = $this->invoke($this->widget(), 'usersData');

        User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'last_seen' => now()]);
        User::factory()->create(['status' => 'active', 'presence' => 'leave', 'last_seen' => now()]);
        User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'last_seen' => now()->subMinutes(User::ONLINE_MINUTES + 5)]);

        $after = $this->invoke($this->widget(), 'usersData');

        $this->assertSame($before[3]->getValue() + 2, $after[3]->getValue());
        $this->assertSame($before[4]->getValue() + 1, $after[4]->getValue());
    }

    public function test_ai_reports_data_has_five_cards_with_today_week_descriptions_and_the_heaviest_user(): void
    {
        $nums = fn (array $stats, int $card): array => array_map('intval', preg_split('/\D+/', (string) $stats[$card]->getDescription(), -1, PREG_SPLIT_NO_EMPTY));
        $before = $this->invoke($this->widget(), 'aiReportsData');
        $heavy = User::factory()->create(['status' => 'active', 'type' => 'employee', 'name' => 'Heavy ' . uniqid()]);
        $mk = fn (array $a) => AiReport::create(['user_id' => $heavy->id, 'status' => 'ready', 'active' => true, 'spec' => ['lang' => 'fa', 'title' => 't', 'pages' => []], 'versions' => [], 'tokens_total' => 0, ...$a]);
        $top = (int) (DB::table('ai_reports')->where('created_at', '>=', now()->subDays(7))->groupBy('user_id')->selectRaw('SUM(tokens_total) as s')->orderByDesc('s')->value('s') ?? 0);
        $tokens = $top + 50_000_000;
        $mk(['tokens_total' => $tokens]);
        $old = $mk(['tokens_total' => 5]);
        DB::table('ai_reports')->where('id', $old->id)->update(['created_at' => now()->subDays(10)]);
        $counts = DB::table('ai_reports')->where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->whereNotNull('fail_reason')->selectRaw('fail_reason, COUNT(*) as n')->groupBy('fail_reason')->pluck('n', 'fail_reason');
        $most = (int) ($counts->max() ?? 0);
        $mine = (int) ($counts->get('http_5xx', 0) ?? 0);
        for ($i = 0; $i <= $most; $i++) {
            $mk(['status' => 'failed', 'fail_reason' => 'http_5xx']);
        }

        $after = $this->invoke($this->widget(), 'aiReportsData');

        $this->assertCount(5, $after);
        $this->assertSame($nums($before, 0)[0] + $most + 2, $nums($after, 0)[0]);
        $this->assertSame($nums($before, 3)[0] + $tokens, $nums($after, 3)[0]);
        $this->assertSame($nums($before, 3)[1] + $tokens, $nums($after, 3)[1]);
        $this->assertSame((new AiReportPresenter)->failReason('http_5xx') . ' ×' . ($mine + $most + 1), (string) $after[2]->getDescription());
        $this->assertSame($heavy->name, $after[4]->getValue());
        $this->assertSame($tokens . ' ' . __('resources/ai_report/strings.stats.tokens_week'), (string) $after[4]->getDescription());
    }

    public function test_energy_data_excludes_guest_type_users_from_total(): void
    {
        $guest = User::factory()->create(['status' => 'active', 'type' => 'guest']);
        $employee = User::factory()->create(['status' => 'active']);
        EnergyTest::factory()->forUser($guest)->create();
        EnergyTest::factory()->forUser($employee)->create();

        $stats = $this->invoke($this->widget(), 'energyData');
        $expected = DB::table('energy_tests')
            ->whereIn('user_id', User::visibleOnBoard()->select('users.id'))
            ->count();

        $this->assertSame($expected, $stats[0]->getValue());
    }

    public function test_profiles_data_excludes_guest_type_users_from_total(): void
    {
        $department = Department::firstOrCreate(['code' => 'TSTP'], ['name' => 'TSTP', 'description' => 'TSTP']);
        $guest = User::factory()->create(['status' => 'active', 'type' => 'guest']);
        $employee = User::factory()->create(['status' => 'active']);
        Profile::factory()->create(['user_id' => $guest->id, 'department_id' => $department->code]);
        Profile::factory()->create(['user_id' => $employee->id, 'department_id' => $department->code]);

        $stats = $this->invoke($this->widget(), 'profilesData');
        $expected = User::currentStaff(DB::table('profiles')->join('users', 'profiles.user_id', '=', 'users.id'))->count();

        $this->assertSame($expected, $stats[0]->getValue());
    }

    public function test_media_data_separates_roots_from_episodes_and_windows_the_weekly_learners(): void
    {
        $nums = fn (array $stats, int $card): array => array_map('intval', preg_split('/\D+/', (string) $stats[$card]->getDescription(), -1, PREG_SPLIT_NO_EMPTY));
        $before = $this->invoke($this->widget(), 'mediaData');

        $series = Media::factory()->create(['kind' => 'series', 'title' => '0-Analytics Series']);
        $episodeA = Media::factory()->create(['kind' => 'audio', 'parent_id' => $series->id, 'title' => '0-Analytics Ep A']);
        $episodeB = Media::factory()->create(['kind' => 'audio', 'parent_id' => $series->id, 'title' => '0-Analytics Ep B']);
        Media::factory()->create(['kind' => 'audio', 'title' => '0-Analytics Solo']);

        $fresh = User::factory()->create(['status' => 'active', 'role' => 'user']);
        $stale = User::factory()->create(['status' => 'active', 'role' => 'user']);

        KnowledgeProgress::create(['user_id' => $fresh->id, 'media_id' => $episodeA->id, 'position' => 600, 'last_position' => 600, 'completed_at' => now(), 'last_seen_at' => now()]);
        KnowledgeProgress::create(['user_id' => $stale->id, 'media_id' => $episodeA->id, 'position' => 300, 'last_position' => 300, 'last_seen_at' => now()->subDays(8)]);
        KnowledgeProgress::create(['user_id' => $stale->id, 'media_id' => $episodeB->id, 'position' => 90, 'last_position' => 90, 'last_seen_at' => now()->subDays(8)]);

        $after = $this->invoke($this->widget(), 'mediaData');

        $this->assertCount(5, $after);
        $this->assertSame((int) $before[0]->getValue() + 2, (int) $after[0]->getValue());
        $this->assertSame($nums($before, 1)[0] + 2, $nums($after, 1)[0]);
        $this->assertSame((int) $before[2]->getValue() + 2, (int) $after[2]->getValue());
        $this->assertSame($nums($before, 2)[0] + 1, $nums($after, 2)[0]);
        $this->assertSame((int) $before[3]->getValue() + 1, (int) $after[3]->getValue());
    }

    public function test_active_tab_defaults_to_users_and_is_mutable(): void
    {
        $widget = $this->widget();

        $this->assertSame('users', $widget->activeTab);

        $prop = (new ReflectionClass($widget))->getProperty('activeTab');
        $prop->setAccessible(true);
        $prop->setValue($widget, 'ads');

        $this->assertSame('ads', $widget->activeTab);
    }

    public function test_departments_data_reflects_seeded_department_baseline_delta(): void
    {
        $widget = $this->widget();

        Cache::flush();
        Once::flush();
        $baselineTotal = Department::count();
        $baselineRanked = Department::withCount('currentUsers as users_count')
            ->orderByDesc('users_count')->orderBy('code')->get();
        $baselineWithUsers = $baselineRanked->where('users_count', '>', 0)->count();

        $department = Department::factory()->create([
            'code' => 'ZZ' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'name' => 'Test Department ' . uniqid(),
        ]);
        $user = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $user->id,
            'department_id' => $department->code,
        ]);

        Cache::flush();
        Once::flush();

        $stats = $this->invoke($widget, 'departmentsData');

        $this->assertIsArray($stats);
        $this->assertCount(3, $stats);
        foreach ($stats as $stat) {
            $this->assertInstanceOf(Stat::class, $stat);
        }

        $this->assertSame($baselineTotal + 1, (int) $stats[0]->getValue());

        $afterRanked = Department::withCount('currentUsers as users_count')
            ->orderByDesc('users_count')->orderBy('code')->get();
        $createdRow = $afterRanked->firstWhere('code', $department->code);
        $this->assertNotNull($createdRow);
        $this->assertSame(1, (int) $createdRow->users_count);

        $this->assertSame($baselineWithUsers + 1, (int) $stats[1]->getValue());
    }

    public function test_departments_data_excludes_guest_but_includes_vip_from_users_count(): void
    {
        $widget = $this->widget();

        $department = Department::factory()->create([
            'code' => 'ZZ' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'name' => 'Test Department ' . uniqid(),
        ]);
        $employee = User::factory()->create(['status' => 'active', 'type' => 'employee']);
        Profile::factory()->create(['user_id' => $employee->id, 'department_id' => $department->code]);
        $vip = User::factory()->create(['status' => 'active', 'type' => 'vip']);
        Profile::factory()->create(['user_id' => $vip->id, 'department_id' => $department->code]);
        $guest = User::factory()->create(['status' => 'active', 'type' => 'guest']);
        Profile::factory()->create(['user_id' => $guest->id, 'department_id' => $department->code]);

        Cache::flush();
        Once::flush();

        $this->invoke($widget, 'departmentsData');

        $ranked = Department::withCount('currentUsers as users_count')
            ->orderBy('code')->get();
        $createdRow = $ranked->firstWhere('code', $department->code);

        $this->assertSame(2, (int) $createdRow->users_count, 'employee + vip counted, guest excluded');
    }

    public function test_tasks_overdue_stat_follows_the_shared_task_metrics_definition(): void
    {
        $stat = fn() => (int) collect($this->invoke($this->widget(), 'tasksData'))->last()->getValue();
        $before = $stat();
        $owner = User::factory()->create(['status' => 'active']);
        $mk = fn(array $a) => Task::factory()->create(['assigned_to' => $owner->id, 'user_id' => $owner->id, 'deadline' => now()->subDays(3), ...$a]);

        $mk(['status' => 'in-progress']);
        $mk(['status' => 'pending']);
        $mk(['status' => 'done']);
        $mk(['status' => 'todo', 'archived_at' => now()]);
        $mk(['status' => 'todo', 'deadline' => now()->addDays(3)]);

        $this->assertSame($before + 1, $stat());
    }

    public function test_widget_renders_successfully_with_count_up_plugin(): void
    {
        $admin = User::factory()->create(['status' => 'active', 'presence' => 'onsite', 'role' => 'developer']);
        Permission::create(['user_id' => $admin->id, 'is_super_admin' => true]);

        Filament::bootCurrentPanel();

        Livewire::withoutLazyLoading();

        Livewire::actingAs($admin)->test(ModuleAnalyticsWidget::class)
            ->assertSuccessful()
            ->assertSee('fi-count-up', false);
    }
}
