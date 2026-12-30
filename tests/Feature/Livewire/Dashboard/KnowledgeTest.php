<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Livewire\Dashboard\Knowledge\Actions\SaveNoteAction;
use App\Livewire\Dashboard\Knowledge\Actions\SaveProgressAction;
use App\Livewire\Dashboard\Knowledge\Library;
use App\Livewire\Dashboard\Knowledge\Main as Knowledge;
use App\Livewire\Dashboard\Knowledge\Presentation\MediaPresenter;
use App\Livewire\Dashboard\Knowledge\Reports;
use App\Models\Department;
use App\Models\KnowledgeProgress;
use App\Models\Media;
use App\Models\MediaNote;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Services\Cache\ModelCacheVersion;
use App\Services\Menu\StateService;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Livewire\Livewire;
use Tests\TestCase;

class KnowledgeTest extends TestCase
{
    private User $viewer;

    private Media $episode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        DB::beginTransaction();
        config(['app.off' => []]);
        Livewire::withoutLazyLoading();
    }

    protected function tearDown(): void
    {
        config(['app.off' => []]);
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

    private function user(): User
    {
        return User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
    }

    private function makeDepartment(string $code): Department
    {
        return Department::factory()->create(['code' => $code, 'name' => $code, 'description' => $code]);
    }

    public function test_query_budget_per_reports_action_stays_at_the_recorded_ceiling(): void
    {
        $user = $this->user();
        $dept = $this->makeDepartment('DQB' . substr(uniqid(), -5));
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => $dept->code]);
        $report = Report::factory()->count(12)->create(['user_id' => $user->id, 'active' => true, 'pinned' => true, 'department_id' => $dept->code, 'departments' => null, 'expires_at' => null])->first();
        $component = null;

        $this->assertQueryBudget(
            ['mount' => 5, 'load_more' => 2, 'description' => 1, 'toggle_view' => 0],
            [
                'mount' => function () use (&$component, $user) {
                    $component = Livewire::actingAs($user)->test(Reports::class);
                },
                'load_more' => function () use (&$component) { $component->call('loadMore'); },
                'description' => function () use (&$component, $report) { $component->call('reportDescription', $report->id); },
                'toggle_view' => function () use (&$component) { $component->call('toggleView', 'card'); },
            ],
        );

        Livewire::withoutLazyLoading();
        $html = Livewire::actingAs($user)->test(Reports::class)->html();
        $this->assertSame(10, substr_count($html, 'loading="lazy"'));
        $this->assertStringContainsString('x-on:scroll.passive="onTimelineScroll()"', $html);
    }

    public function test_reports_pane_uses_the_shared_history_panel_and_the_post_slideover_cover_close(): void
    {
        Livewire::withoutLazyLoading();

        Livewire::actingAs($this->user())->test(Reports::class)
            ->assertSeeHtml('گزارش‌های اخیر')
            ->assertSeeHtml('x-show="recent.length"')
            ->assertSeeHtml('x-on:click="showModal = false"')
            ->assertSeeHtml('absolute right-4 top-4 z-20 sm:right-6 sm:top-6')
            ->assertSeeHtml('x-ref="zoom"');
    }

    public function test_the_reports_pane_title_has_no_media_or_self_link_and_the_media_pane_links_back(): void
    {
        Livewire::actingAs($this->user())->test(Knowledge::class)
            ->assertSet('activeTab', 'reports')
            ->assertSeeHtml('wire:key="knowledge-reports-pane"')
            ->assertDontSeeHtml('wire:key="knowledge-library-pane"')
            ->assertSeeHtml('کتابخانه (گزارشات)</span></h2>')
            ->assertDontSeeHtml('href="' . route('knowledge', ['tab' => 'media']) . '"')
            ->assertDontSeeHtml('href="' . route('knowledge', ['tab' => 'reports']) . '"');

        Livewire::withoutLazyLoading();

        Livewire::actingAs($this->user())->withQueryParams(['tab' => 'media'])->test(Knowledge::class)
            ->assertSeeHtml('href="' . route('knowledge', ['tab' => 'reports']) . '"');
    }

    public function test_the_tab_query_param_opens_the_media_pane_and_updates_move_between_panes(): void
    {
        $user = $this->user();

        Livewire::actingAs($user)->withQueryParams(['tab' => 'media'])->test(Knowledge::class)
            ->assertSet('activeTab', 'media')
            ->assertSeeHtml('wire:key="knowledge-library-pane"')
            ->assertDontSeeHtml('wire:key="knowledge-reports-pane"')
            ->assertSeeHtml('>رسانه</span></h2>');

        Livewire::actingAs($user)->test(Knowledge::class)
            ->set('activeTab', 'media')
            ->assertSet('activeTab', 'media')
            ->assertSeeHtml('wire:key="knowledge-library-pane"')
            ->set('activeTab', 'reports')
            ->assertSet('activeTab', 'reports')
            ->assertSeeHtml('wire:key="knowledge-reports-pane"');
    }

    public function test_an_unknown_tab_value_falls_back_to_reports_on_mount_and_on_update(): void
    {
        Livewire::actingAs($this->user())->withQueryParams(['tab' => 'nope'])->test(Knowledge::class)
            ->assertSet('activeTab', 'reports')
            ->set('activeTab', 'nope')
            ->assertSet('activeTab', 'reports');
    }

    public function test_the_media_view_off_clamps_the_shell_to_reports_and_hides_the_media_link(): void
    {
        config(['app.off' => ['knowledge:media']]);

        Livewire::actingAs($this->user())->withQueryParams(['tab' => 'media'])->test(Knowledge::class)
            ->assertSet('activeTab', 'reports')
            ->assertDontSeeHtml('href="' . route('knowledge', ['tab' => 'media']) . '"')
            ->set('activeTab', 'media')
            ->assertSet('activeTab', 'reports')
            ->assertDontSeeHtml('wire:key="knowledge-library-pane"');
    }

    public function test_a_tab_update_clears_the_stale_open_id_so_the_next_pane_never_focuses_it(): void
    {
        Livewire::actingAs($this->user())->withQueryParams(['open' => 5])->test(Knowledge::class)
            ->assertSet('open', 5)
            ->set('activeTab', 'media')
            ->assertSet('open', null)
            ->assertSet('activeTab', 'media');
    }

    public function test_the_whole_module_off_is_a_404_on_the_page_and_the_player_endpoints(): void
    {
        $user = $this->user();
        config(['app.off' => ['knowledge']]);

        $this->actingAs($user)->get(route('knowledge'))->assertNotFound();
        $this->actingAs($user)->postJson(route('media.progress'), ['items' => []])->assertNotFound();
        $this->actingAs($user)->postJson(route('media.notes'), [])->assertNotFound();
    }

    public function test_the_media_view_off_keeps_the_page_and_404s_only_the_player_endpoints(): void
    {
        $user = $this->user();
        config(['app.off' => ['knowledge:media']]);

        $this->actingAs($user)->get(route('knowledge'))->assertOk();
        $this->actingAs($user)->postJson(route('media.progress'), ['items' => []])->assertNotFound();
        $this->actingAs($user)->postJson(route('media.notes'), [])->assertNotFound();
    }

    public function test_the_old_media_url_redirects_permanently_and_keeps_the_deep_link_params(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get('/media')
            ->assertStatus(302)
            ->assertRedirect(route('knowledge', ['tab' => 'media']));

        $this->actingAs($user)->get('/media?open=3&t=9&junk=1')
            ->assertStatus(302)
            ->assertRedirect(route('knowledge', ['tab' => 'media', 'open' => 3, 't' => 9]));
    }

    public function test_the_media_route_name_is_gone_so_the_old_slot_is_not_reclaimed(): void
    {
        $this->assertFalse(app('router')->has('media'));
        $this->assertTrue(app('router')->has('knowledge'));
    }

    public function test_reports_carry_the_bookmark_button_and_saved_only_toggle()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create(['user_id' => $user->id, 'active' => true]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->assertSeeHtml("togglePin({$report->id}, 'report')")
            ->assertSeeHtml('onlySaved')
            ->assertSeeHtml("isEmpty('report')")
            ->assertSee('هنوز موردی نشان نکرده‌اید');
    }

    public function test_admin_pinned_report_badge_uses_the_keep_icon_not_the_bookmark(): void
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->create(['user_id' => $user->id, 'active' => true, 'pinned' => true]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->assertSeeHtml('leading-none font-fill rotate-45">keep</span>');
    }

    public function test_reports_render_and_toggle()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->create([
            'user_id' => $user->id,
            'active' => true,
        ]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->assertHasNoErrors()
            ->call('toggleView', 'list')
            ->assertHasNoErrors()
            ->call('loadMore')
            ->assertHasNoErrors();
    }

    public function test_report_thumbnail_resolves_cover_image_to_public_url()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create([
            'user_id' => $user->id,
            'cover_image' => 'reports/covers/cover.jpg',
            'file_path' => 'report.pdf',
        ]);

        $thumbnail = $report->thumbnail;

        $this->assertStringStartsWith('http', $thumbnail);
        $this->assertNotEquals('reports/covers/cover.jpg', $thumbnail);
    }

    public function test_report_thumbnail_falls_back_to_file_type_asset()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create([
            'user_id' => $user->id,
            'cover_image' => null,
            'file_path' => 'report.pdf',
        ]);

        $this->assertStringEndsWith('build/assets/img/pdf.png', $report->thumbnail);
    }

    public function test_mount_restores_view_mode_from_session()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Session::put('reports_view_mode', 'card');

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class);

        $this->assertSame('card', $component->instance()->view);
    }

    public function test_mount_defaults_to_list_view_when_session_unset()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class);

        $this->assertSame('list', $component->instance()->view);
    }

    public function test_toggle_view_to_list_sets_view_and_persists_to_session()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Session::put('reports_view_mode', 'card');

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)
            ->call('toggleView', 'list');

        $this->assertSame('list', $component->instance()->view);
        $this->assertSame('list', session('reports_view_mode'));
    }

    public function test_toggle_view_to_card_sets_view_and_persists_to_session()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)
            ->call('toggleView', 'card');

        $this->assertSame('card', $component->instance()->view);
        $this->assertSame('card', session('reports_view_mode'));
    }

    public function test_toggle_view_with_invalid_value_is_ignored()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)
            ->call('toggleView', 'grid');

        $this->assertSame('list', $component->instance()->view);
        $this->assertNull(session('reports_view_mode'));
    }

    public function test_search_filters_reports_by_title()
    {
        $marker = 'TTL' . uniqid();
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $match = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'گزارش ' . $marker]);
        $other = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'بدون نشانگر', 'description' => 'بدون نشانگر']);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->set('search', $marker)->instance()->reports;

        $this->assertTrue($reports->contains('id', $match->id));
        $this->assertFalse($reports->contains('id', $other->id));
    }

    public function test_search_filters_reports_by_description()
    {
        $marker = 'DSC' . uniqid();
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $match = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'بدون نشانگر', 'description' => 'تحلیل ' . $marker]);
        $other = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'بدون نشانگر', 'description' => 'بدون نشانگر']);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->set('search', $marker)->instance()->reports;

        $this->assertTrue($reports->contains('id', $match->id));
        $this->assertFalse($reports->contains('id', $other->id));
    }

    public function test_search_with_single_zero_character_still_filters()
    {
        $marker = 'ZR' . uniqid();
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $match = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => '0' . $marker, 'description' => 'بدون رقم']);
        $other = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'گزارش بدون رقم', 'description' => 'بدون رقم هیچ']);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->set('search', '0')->instance()->reports;

        $this->assertTrue($reports->contains('id', $match->id));
        $this->assertFalse($reports->contains('id', $other->id));
    }

    public function test_empty_search_string_returns_all_active_reports()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $r1 = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'M1' . uniqid()]);
        $r2 = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'M2' . uniqid()]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)
            ->set('search', '')
            ->call('loadMore')
            ->instance()->reports;

        $this->assertTrue($reports->contains('id', $r1->id));
        $this->assertTrue($reports->contains('id', $r2->id));
    }

    public function test_search_excludes_inactive_reports()
    {
        $marker = 'INV' . uniqid();
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->create(['user_id' => $user->id, 'active' => false, 'title' => $marker, 'description' => $marker]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->set('search', $marker)->instance()->reports;

        $this->assertCount(0, $reports);
    }

    public function test_active_filter_scopes_reports_to_selected_department()
    {
        $codeA = 'DPA' . substr(uniqid(), -5);
        $codeB = 'DPB' . substr(uniqid(), -5);
        $this->makeDepartment($codeA);
        $this->makeDepartment($codeB);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $inDept = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'department_id' => $codeA]);
        $outDept = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'department_id' => $codeB]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->set('activeFilter', $codeA)->instance()->reports;

        $this->assertTrue($reports->contains('id', $inDept->id));
        $this->assertFalse($reports->contains('id', $outDept->id));
    }

    public function test_active_filter_all_returns_reports_from_every_department()
    {
        $codeA = 'DPA' . substr(uniqid(), -5);
        $codeB = 'DPB' . substr(uniqid(), -5);
        $this->makeDepartment($codeA);
        $this->makeDepartment($codeB);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $r1 = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'department_id' => $codeA]);
        $r2 = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'department_id' => $codeB]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)
            ->set('activeFilter', 'all')
            ->call('loadMore')
            ->instance()->reports;

        $this->assertTrue($reports->contains('id', $r1->id));
        $this->assertTrue($reports->contains('id', $r2->id));
    }

    public function test_departments_computed_returns_only_depts_with_active_reports()
    {
        $withReports = 'DWA' . substr(uniqid(), -5);
        $withoutReports = 'DWO' . substr(uniqid(), -5);
        $this->makeDepartment($withReports);
        $this->makeDepartment($withoutReports);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->create(['user_id' => $user->id, 'active' => true, 'department_id' => $withReports]);
        Report::factory()->create(['user_id' => $user->id, 'active' => false, 'department_id' => $withoutReports]);

        Livewire::withoutLazyLoading();
        $codes = Livewire::actingAs($user)->test(Reports::class)->instance()->departments->pluck('code')->all();

        $this->assertContains($withReports, $codes);
        $this->assertNotContains($withoutReports, $codes);
    }

    public function test_total_reports_counts_only_active_reports()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Livewire::withoutLazyLoading();
        $baseline = Livewire::actingAs($user)->test(Reports::class)->instance()->totalReports;
        Report::factory()->count(3)->create(['user_id' => $user->id, 'active' => true, 'departments' => null, 'expires_at' => null]);
        Report::factory()->count(2)->create(['user_id' => $user->id, 'active' => false, 'departments' => null, 'expires_at' => null]);

        Livewire::withoutLazyLoading();
        $total = Livewire::actingAs($user)->test(Reports::class)->instance()->totalReports;

        $this->assertSame($baseline + 3, $total);
    }

    public function test_has_more_pages_true_when_count_exceeds_per_page()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->count(6)->create(['user_id' => $user->id, 'active' => true]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class);

        $this->assertTrue($component->instance()->hasMorePages);
    }

    public function test_has_more_pages_false_when_scoped_count_within_per_page()
    {
        $code = 'DLO' . substr(uniqid(), -5);
        $this->makeDepartment($code);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->count(2)->create(['user_id' => $user->id, 'active' => true, 'department_id' => $code]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)->set('activeFilter', $code);

        $this->assertFalse($component->instance()->hasMorePages);
    }

    public function test_has_more_pages_reflects_search_scope()
    {
        $marker = 'SRC' . uniqid();
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Report::factory()->count(6)->create(['user_id' => $user->id, 'active' => true, 'title' => $marker, 'description' => $marker]);
        $other = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'title' => 'بدون نشانگر', 'description' => 'بدون نشانگر']);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class);
        $this->assertTrue($component->instance()->hasMorePages);

        $component->set('search', $marker);
        $this->assertTrue($component->instance()->hasMorePages);

        $component->set('search', 'بدون نشانگر');
        $this->assertFalse($component->instance()->hasMorePages);
    }

    public function test_load_more_increases_per_page_and_reveals_more_reports()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $mine = Report::factory()->count(6)->create(['user_id' => $user->id, 'active' => true]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class);
        $this->assertSame(5, $component->instance()->perPage);
        $beforeCount = $component->instance()->reports->count();

        $component->call('loadMore');
        $this->assertSame(15, $component->instance()->perPage);
        $after = $component->instance()->reports;

        $this->assertGreaterThan($beforeCount, $after->count());
        foreach ($mine as $r) {
            $this->assertTrue($after->contains('id', $r->id), "Report {$r->id} missing after loadMore");
        }
    }

    public function test_focus_record_opens_modal_for_active_report()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create(['user_id' => $user->id, 'active' => true]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)
            ->call('focusRecord', $report->id)
            ->assertDispatched('open-knowledge-report', report: $report->preview());

        $this->assertTrue($component->instance()->showModal);
        $this->assertSame($report->id, $component->instance()->activeReportId);
    }

    public function test_report_summary_omits_the_description_and_the_description_is_fetched_only_for_visible_reports()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'description' => '<p>متن کامل</p>']);
        $expired = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'expires_at' => now()->subDay()->toDateString()]);

        $this->assertArrayNotHasKey('description', $report->summary());
        $this->assertArrayHasKey('description', $report->preview());

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class);

        $this->assertSame($report->description, $component->instance()->reportDescription($report->id));
        $this->assertSame('', $component->instance()->reportDescription($expired->id));
    }

    public function test_focus_record_ignores_inactive_report()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create(['user_id' => $user->id, 'active' => false]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)
            ->call('focusRecord', $report->id)
            ->assertNotDispatched('open-knowledge-report');

        $this->assertFalse($component->instance()->showModal);
        $this->assertNull($component->instance()->activeReportId);
    }

    public function test_focus_record_ignores_nonexistent_id()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class)
            ->call('focusRecord', 99999999);

        $this->assertFalse($component->instance()->showModal);
        $this->assertNull($component->instance()->activeReportId);
    }

    public function test_open_url_param_focuses_active_report_on_mount()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create(['user_id' => $user->id, 'active' => true]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class, ['open' => $report->id])
            ->assertDispatched('open-knowledge-report', report: $report->preview());

        $this->assertTrue($component->instance()->showModal);
        $this->assertSame($report->id, $component->instance()->activeReportId);
    }

    public function test_open_url_param_ignored_for_inactive_report_on_mount()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create(['user_id' => $user->id, 'active' => false]);

        Livewire::withoutLazyLoading();
        $component = Livewire::actingAs($user)->test(Reports::class, ['open' => $report->id]);

        $this->assertFalse($component->instance()->showModal);
        $this->assertNull($component->instance()->activeReportId);
    }

    public function test_download_missing_file_dispatches_error_toast()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create([
            'user_id' => $user->id,
            'active' => true,
            'file_path' => 'reports/missing-' . uniqid() . '.pdf',
        ]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->call('download', $report->id)
            ->assertDispatched('toast', message: 'فایل گزارش پیدا نشد.', type: 'error');
    }

    public function test_download_inactive_report_dispatches_error_toast()
    {
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $report = Report::factory()->create([
            'user_id' => $user->id,
            'active' => false,
            'file_path' => 'reports/inactive-' . uniqid() . '.pdf',
        ]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->call('download', $report->id)
            ->assertDispatched('toast', message: 'گزارش در دسترس نیست.', type: 'error');
    }

    public function test_public_report_visible_to_user_in_any_department()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $public = Report::factory()->create(['active' => true, 'departments' => null, 'department_id' => null]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->instance()->reports;

        $this->assertTrue($reports->contains('id', $public->id));
    }

    public function test_restricted_report_hidden_from_non_audience_user()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $restricted = Report::factory()->create(['active' => true, 'departments' => ['HR'], 'department_id' => null]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->instance()->reports;

        $this->assertFalse($reports->contains('id', $restricted->id));
    }

    public function test_restricted_report_deep_link_download_and_totals_follow_the_viewers_department()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        Department::firstOrCreate(['code' => 'HR'], ['name' => 'HR', 'description' => 'HR']);
        $it = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        $hr = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $it->id, 'department_id' => 'IT']);
        Profile::factory()->create(['user_id' => $hr->id, 'department_id' => 'HR']);
        $itBefore = Report::forViewer($it)->notExpired()->count();
        $hrBefore = Report::forViewer($hr)->notExpired()->count();
        $restricted = Report::factory()->create(['active' => true, 'departments' => ['HR'], 'department_id' => null]);
        $itTotal = Report::forViewer($it)->notExpired()->count();
        $hrTotal = Report::forViewer($hr)->notExpired()->count();

        Livewire::withoutLazyLoading();
        $itPage = Livewire::actingAs($it)->test(Reports::class, ['open' => $restricted->id]);
        $this->assertFalse($itPage->instance()->showModal);
        $this->assertSame($itBefore, $itTotal);
        $this->assertSame($itTotal, $itPage->instance()->totalReports);
        $itPage->call('download', $restricted->id)->assertDispatched('toast', message: 'گزارش در دسترس نیست.', type: 'error');

        Livewire::withoutLazyLoading();
        $hrPage = Livewire::actingAs($hr)->test(Reports::class, ['open' => $restricted->id]);
        $this->assertTrue($hrPage->instance()->showModal);
        $this->assertSame($hrTotal, $hrPage->instance()->totalReports);
        $this->assertSame($hrBefore + 1, $hrTotal);
    }

    public function test_restricted_report_visible_to_audience_user()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $restricted = Report::factory()->create(['active' => true, 'departments' => ['IT'], 'department_id' => null]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->instance()->reports;

        $this->assertTrue($reports->contains('id', $restricted->id));
    }

    public function test_expired_report_hidden_from_user_panel()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $expired = Report::factory()->create(['active' => true, 'expires_at' => '2020-01-01', 'departments' => null, 'department_id' => null]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->instance()->reports;

        $this->assertFalse($reports->contains('id', $expired->id));
    }

    public function test_report_with_future_expires_at_remains_visible()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $future = Report::factory()->create(['active' => true, 'expires_at' => now()->addMonth()->toDateString(), 'departments' => null, 'department_id' => null]);

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->instance()->reports;

        $this->assertTrue($reports->contains('id', $future->id));
    }

    public function test_pinned_reports_sort_to_top_of_list()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        Report::query()->delete();

        $pinned = Report::factory()->create(['active' => true, 'pinned' => true, 'departments' => null, 'department_id' => null]);
        $pinned->forceFill(['created_at' => now()->subDays(10)])->save();
        $unpinned = Report::factory()->create(['active' => true, 'pinned' => false, 'departments' => null, 'department_id' => null]);
        $unpinned->forceFill(['created_at' => now()])->save();

        Livewire::withoutLazyLoading();
        $reports = Livewire::actingAs($user)->test(Reports::class)->instance()->reports;

        $this->assertSame($pinned->id, $reports->first()->id);
        $this->assertSame($unpinned->id, $reports->last()->id);
    }

    public function test_download_restricted_report_dispatches_error_toast_for_non_audience_user()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $report = Report::factory()->create([
            'active' => true,
            'departments' => ['HR'],
            'department_id' => null,
            'file_path' => 'reports/restricted-' . uniqid() . '.pdf',
        ]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->call('download', $report->id)
            ->assertDispatched('toast', message: 'گزارش در دسترس نیست.', type: 'error');
    }

    public function test_download_restricted_report_passes_guard_for_audience_user()
    {
        Department::firstOrCreate(['code' => 'IT'], ['name' => 'IT', 'description' => 'IT']);
        $user = User::factory()->create(['status' => 'active', 'presence' => 'onsite']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'IT']);
        $report = Report::factory()->create([
            'active' => true,
            'departments' => ['IT'],
            'department_id' => null,
            'file_path' => 'reports/audience-' . uniqid() . '.pdf',
        ]);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($user)->test(Reports::class)
            ->call('download', $report->id)
            ->assertDispatched('toast', message: 'فایل گزارش پیدا نشد.', type: 'error');
    }

    private function media(User $user, array $attributes = []): Media
    {
        return Media::create(array_merge([
            'user_id' => $user->id, 'kind' => 'audio', 'title' => 'جلسهٔ نمونه',
            'active' => true, 'file_path' => 'media/files/example.mp3', 'duration_seconds' => 300,
        ], $attributes));
    }

    public function test_library_shape_single_episode_and_viewer_owned_progress_and_notes(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $other = User::factory()->create(['status' => 'active']);
        $item = $this->media($user);
        KnowledgeProgress::create(['user_id' => $user->id, 'media_id' => $item->id, 'position' => 100, 'last_position' => 40]);
        MediaNote::create(['user_id' => $user->id, 'media_id' => $item->id, 'position' => 40, 'body' => 'یادداشت من']);
        MediaNote::create(['user_id' => $other->id, 'media_id' => $item->id, 'position' => 10, 'body' => 'یادداشت دیگری']);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        $component = Livewire::test(Library::class)->assertHasNoErrors();
        $payload = $component->instance()->library;
        $row = collect($payload['items'])->firstWhere('id', $item->id);
        $this->assertSame('single', $row['type']);
        $this->assertCount(1, $row['episodes']);
        $this->assertSame($item->id, $row['episodes'][0]['id']);
        $this->assertArrayHasKey('serverNow', $payload);
        $this->assertArrayNotHasKey('file_path', $row['episodes'][0]);
        $this->assertSame(40, ((array) $payload['progress'])[$item->id]['last_position']);
        $this->assertSame(KnowledgeProgress::where('media_id', $item->id)->first()->updated_at->timestamp, ((array) $payload['progress'])[$item->id]['updated_at']);
        $this->assertSame('یادداشت من', ((array) $payload['notes'])[$item->id][0]['body']);
        $this->assertStringNotContainsString('یادداشت دیگری', json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function isNew(User $viewer, Media $item): bool
    {
        $this->actingAs($viewer);
        Livewire::withoutLazyLoading();

        return collect(Livewire::test(Library::class)->instance()->library['items'])->firstWhere('id', $item->id)['is_new'];
    }

    public function test_opening_the_library_never_writes_and_keeps_a_series_new_and_episodes_never(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $viewer = User::factory()->create(['status' => 'active']);
        $series = $this->media($owner, ['kind' => 'series']);
        $episode = $this->media($owner, ['parent_id' => $series->id]);
        $this->actingAs($viewer);
        Livewire::withoutLazyLoading();
        $first = Livewire::test(Library::class);
        $row = collect($first->instance()->library['items'])->firstWhere('id', $series->id);
        $this->assertTrue($row['is_new']);
        $first->assertSee('جدید');
        $this->assertArrayNotHasKey('is_new', $row['episodes'][0]);
        $this->assertArrayNotHasKey('owner_id', $row);
        $this->assertArrayNotHasKey('new_until', $row);
        $this->assertArrayNotHasKey('download_url', $row['episodes'][0]);
        $this->assertTrue($this->isNew($viewer, $series));
        $this->assertTrue($this->isNew($viewer, $series));
    }

    public function test_the_owner_never_sees_new_and_played_state_is_left_to_the_client(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $viewer = User::factory()->create(['status' => 'active']);
        $single = $this->media($owner);
        $series = $this->media($owner, ['kind' => 'series']);
        $episode = $this->media($owner, ['parent_id' => $series->id]);
        $this->assertFalse($this->isNew($owner, $single));
        $this->assertTrue($this->isNew($viewer, $single));
        KnowledgeProgress::create(['user_id' => $viewer->id, 'media_id' => $episode->id, 'position' => 5, 'last_position' => 5]);
        $this->actingAs($viewer);
        Livewire::withoutLazyLoading();
        $payload = Livewire::test(Library::class)->instance()->library;
        $this->assertTrue(collect($payload['items'])->firstWhere('id', $series->id)['is_new']);
        $this->assertArrayHasKey($episode->id, (array) $payload['progress']);
    }

    public function test_items_older_than_new_days_are_never_new(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $viewer = User::factory()->create(['status' => 'active']);
        $dated = $this->media($owner, ['report_date' => now()->subDays(31)->toDateString()]);
        $recent = $this->media($owner, ['report_date' => now()->subDays(29)->toDateString()]);
        $created = $this->media($owner);
        DB::table('media')->where('id', $created->id)->update(['created_at' => now()->subDays(40)]);
        $this->assertFalse($this->isNew($viewer, $dated));
        $this->assertTrue($this->isNew($viewer, $recent));
        $this->assertFalse($this->isNew($viewer, $created));
        config(['media.new_days' => 60]);
        ModelCacheVersion::bump(Media::class);
        $this->assertTrue($this->isNew($viewer, $dated));
    }

    public function test_is_new_is_per_user_and_never_part_of_the_cached_catalog(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $viewer = User::factory()->create(['status' => 'active']);
        $item = $this->media($owner);
        $this->actingAs($viewer);
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class);
        $cached = Media::cachedCatalog($viewer->fresh()->profile?->department_id, fn () => []);
        $this->assertContains($item->id, array_column($cached, 'id'));
        $this->assertStringNotContainsString('is_new', json_encode($cached));
    }

    public function test_episode_description_is_sanitized_and_hidden_for_locked_episodes_and_singles(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $series = $this->media($user, ['kind' => 'series', 'file_path' => null]);
        $open = $this->media($user, ['parent_id' => $series->id, 'description' => '<p>ok</p><script>alert(1)</script>']);
        $locked = $this->media($user, ['parent_id' => $series->id, 'description' => '<p>secret</p>', 'report_date' => now()->addDays(2)->toDateString()]);
        $single = $this->media($user, ['description' => '<p>own</p>']);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        $items = collect(Livewire::test(Library::class)->instance()->library['items']);
        $episodes = collect($items->firstWhere('id', $series->id)['episodes'])->keyBy('id');

        $this->assertStringContainsString('ok', $episodes[$open->id]['description_html']);
        $this->assertStringNotContainsString('<script', $episodes[$open->id]['description_html']);
        $this->assertSame('', $episodes[$locked->id]['description_html']);
        $this->assertSame('', $items->firstWhere('id', $single->id)['episodes'][0]['description_html']);
    }

    public function test_locked_episodes_never_expose_file_or_track_urls(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $series = $this->media($user, ['kind' => 'series', 'file_path' => null]);
        $episode = $this->media($user, [
            'parent_id' => $series->id, 'report_date' => now()->addDays(2)->toDateString(),
            'file_path' => 'media/files/locked-secret.mp3', 'transcript_path' => 'media/locked-secret.vtt',
            'chapters_path' => 'media/locked-chapters.vtt',
        ]);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        $payload = Livewire::test(Library::class)->instance()->library;
        $row = collect($payload['items'])->firstWhere('id', $series->id)['episodes'][0];
        $this->assertSame($episode->id, $row['id']);
        foreach (['file_url', 'transcript_url', 'chapters_url'] as $key) {
            $this->assertNull($row[$key]);
        }
        $this->assertNull($row['mime']);
        $this->assertGreaterThan(now()->timestamp, $row['unlock_at']);
        $this->assertNotEmpty($row['unlock_label']);
        $this->assertStringNotContainsString('locked-secret', json_encode($payload));
    }

    public function test_inactive_expired_and_unreleased_parents_and_their_children_are_hidden(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $ids = [];
        foreach ([['active' => false], ['expires_at' => now()->subDay()->toDateString()], ['report_date' => now()->addDay()->toDateString()]] as $attributes) {
            $parent = $this->media($user, array_merge(['kind' => 'series'], $attributes));
            $child = $this->media($user, ['parent_id' => $parent->id]);
            $ids[] = $parent->id;
            $ids[] = $child->id;
        }
        $this->actingAs($user);
        $library = app(MediaPresenter::class)->library($user);
        $visible = collect($library['items'])->pluck('id')->all();
        foreach ($ids as $id) {
            $this->assertNotContains($id, $visible);
        }
    }

    public function test_audience_is_inherited_from_the_parent_and_hidden_reports_are_not_materials(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create();
        Profile::updateOrCreate(['user_id' => $user->id], ['department_id' => $department->code]);
        $hidden = $this->media($user, ['kind' => 'series', 'departments' => [$otherDepartment->code]]);
        $child = $this->media($user, ['parent_id' => $hidden->id]);
        $publicReport = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'departments' => []]);
        $hiddenReport = Report::factory()->create(['user_id' => $user->id, 'active' => true, 'departments' => [$otherDepartment->code]]);
        $visible = $this->media($user, ['report_ids' => [$publicReport->id, $hiddenReport->id, 2147483647]]);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        $payload = Livewire::test(Library::class)->instance()->library;
        $this->assertNotContains($hidden->id, array_column($payload['items'], 'id'));
        $this->assertNotContains($child->id, array_column($payload['items'], 'id'));
        $row = collect($payload['items'])->firstWhere('id', $visible->id);
        $this->assertSame([$publicReport->id], array_column($row['materials'], 'id'));
    }

    public function test_two_departments_never_share_a_cached_catalog(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $first = Department::factory()->create();
        $second = Department::factory()->create();
        $inFirst = User::factory()->create(['status' => 'active']);
        $inSecond = User::factory()->create(['status' => 'active']);
        Profile::updateOrCreate(['user_id' => $inFirst->id], ['department_id' => $first->code]);
        Profile::updateOrCreate(['user_id' => $inSecond->id], ['department_id' => $second->code]);
        $item = $this->media($owner, ['departments' => [$first->code]]);
        $presenter = app(MediaPresenter::class);
        $this->assertContains($item->id, array_column($presenter->library($inFirst->fresh())['items'], 'id'));
        $this->assertNotContains($item->id, array_column($presenter->library($inSecond->fresh())['items'], 'id'));
        $this->assertContains($item->id, array_column($presenter->library($inFirst->fresh())['items'], 'id'));
    }

    public function test_progress_and_notes_are_never_part_of_the_cached_catalog(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $item = $this->media($user);
        KnowledgeProgress::create(['user_id' => $user->id, 'media_id' => $item->id, 'position' => 100, 'last_position' => 40]);
        MediaNote::create(['user_id' => $user->id, 'media_id' => $item->id, 'position' => 40, 'body' => 'یادداشت خصوصی']);
        $this->actingAs($user);
        $presenter = app(MediaPresenter::class);
        $presenter->library($user);
        $cached = Media::cachedCatalog($user->fresh()->profile?->department_id, fn () => []);
        $this->assertContains($item->id, array_column($cached, 'id'));
        $this->assertStringNotContainsString('یادداشت خصوصی', json_encode($cached, JSON_UNESCAPED_UNICODE));
        $this->assertArrayNotHasKey('progress', $cached[0]);
        $this->assertArrayNotHasKey('notes', $cached[0]);
        KnowledgeProgress::where('media_id', $item->id)->update(['position' => 200]);
        $this->assertSame(200, ((array) $presenter->library($user)['progress'])[$item->id]['position']);
        KnowledgeProgress::where('media_id', $item->id)->update(['last_seen_at' => '2026-01-01 00:00:00']);
        $this->assertSame(Carbon::parse('2026-01-01 00:00:00')->timestamp, ((array) $presenter->library($user)['progress'])[$item->id]['updated_at']);
    }

    public function test_description_html_is_sanitized_inside_the_cached_catalog_and_keeps_rich_editor_markup(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $html = '<h2>عنوان</h2><p>متن <strong>پررنگ</strong> و <em>کج</em></p><ul><li>یک</li></ul><ol><li>دو</li></ol>'
            . '<a href="https://example.com/a">پیوند</a><table><thead><tr><th>ستون</th></tr></thead><tbody><tr><td>سلول</td></tr></tbody></table>'
            . '<script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">بد</a>';
        $item = $this->media($user, ['description' => $html]);
        $presenter = app(MediaPresenter::class);
        $presenter->library($user);
        $cached = Media::cachedCatalog($user->fresh()->profile?->department_id, fn () => []);
        $clean = collect($cached)->firstWhere('id', $item->id)['description_html'];
        $this->assertSame($clean, collect($presenter->library($user)['items'])->firstWhere('id', $item->id)['description_html']);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert(1)', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        foreach (['<h2>', '<p>', '<strong>', '<em>', '<ul>', '<ol>', '<li>', '<table>', '<thead>', '<tbody>', '<th>', '<td>', 'href="https://example.com/a"'] as $kept) {
            $this->assertStringContainsString($kept, $clean);
        }
    }

    public function test_department_label_falls_back_to_the_audience_departments(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $department = Department::factory()->create();
        Profile::updateOrCreate(['user_id' => $user->id], ['department_id' => $department->code]);
        $item = $this->media($user, ['departments' => [$department->code]]);
        $row = collect(app(MediaPresenter::class)->library($user->fresh())['items'])->firstWhere('id', $item->id);
        $this->assertSame($department->name, $row['department']);
    }

    public function test_unit_is_the_owner_name_and_falls_back_to_the_department(): void
    {
        $owner = User::factory()->create(['status' => 'active']);
        $department = Department::factory()->create();
        Profile::updateOrCreate(['user_id' => $owner->id], ['department_id' => $department->code]);
        $item = $this->media($owner, ['departments' => [$department->code]]);
        $presenter = app(MediaPresenter::class);
        $row = collect($presenter->library($owner->fresh())['items'])->firstWhere('id', $item->id);
        $this->assertSame($owner->name, $row['unit']);
        $this->assertSame('audio/mpeg', $row['episodes'][0]['mime']);
        $owner->forceFill(['name' => ''])->save();
        $row = collect($presenter->library($owner->fresh())['items'])->firstWhere('id', $item->id);
        $this->assertSame($department->name, $row['unit']);
    }

    public function test_inactive_and_expired_children_are_not_listed_in_a_visible_series(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $series = $this->media($user, ['kind' => 'series']);
        $visible = $this->media($user, ['parent_id' => $series->id]);
        $this->media($user, ['parent_id' => $series->id, 'active' => false]);
        $this->media($user, ['parent_id' => $series->id, 'expires_at' => now()->subDay()->toDateString()]);
        $this->actingAs($user);
        $payload = app(MediaPresenter::class)->library($user);
        $row = collect($payload['items'])->firstWhere('id', $series->id);
        $this->assertSame([$visible->id], array_column($row['episodes'], 'id'));
    }

    public function test_root_exposes_the_authenticated_user_id_for_the_player_storage_keys(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->media($user);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class)->assertSeeHtml('data-user-id="' . $user->id . '"');
    }

    public function test_workspace_renders_the_notes_and_lesson_controls(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->media($user);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class)->assertSeeHtml('copyNotes()')->assertSeeHtml('canMarkDone(')->assertSeeHtml('togglePictureInPicture()')->assertSeeHtml('toggleHeaderDeclutter()')->assertSeeHtml('wire:key="media-recent"');
    }

    public function test_library_renders_the_shared_progress_search_and_pill_components(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->media($user);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class)
            ->assertSeeHtml('x-bind:stroke-dashoffset=')
            ->assertSeeHtml('animate-status-morph')
            ->assertSeeHtml('rowLimit += 30')
            ->assertSeeHtml('ranks[$el.dataset.id] !== undefined && ranks[$el.dataset.id] < rowLimit')
            ->assertSeeHtml('for="media-search"')
            ->assertSeeHtml('for="media-transcript-search"');
    }

    public function test_deep_link_accepts_visible_episode_but_rejects_hidden_parent_chain(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $series = $this->media($user, ['kind' => 'series']);
        $episode = $this->media($user, ['parent_id' => $series->id]);
        $hidden = $this->media($user, ['kind' => 'series', 'active' => false]);
        $hiddenEpisode = $this->media($user, ['parent_id' => $hidden->id]);
        $this->actingAs($user);
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class, ['open' => $episode->id])
            ->assertSet('open', $episode->id)->assertSeeHtml('data-rf="media-' . $series->id . '"');
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class, ['open' => $hiddenEpisode->id])->assertSet('open', null);
        $locked = $this->media($user, ['parent_id' => $series->id, 'report_date' => now()->addDays(2)->toDateString()]);
        Livewire::withoutLazyLoading();
        Livewire::test(Library::class, ['open' => $locked->id])->assertSet('open', null);
    }

    public function test_module_guide_picks_a_visible_playable_video_and_the_header_button_deep_links_to_it(): void
    {
        if (tenantOff('knowledge:media')) {
            $this->markTestSkipped('knowledge:media is off for this tenant');
        }

        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);
        $tag = 'zz-' . uniqid();
        [$cal, $ths, $chan, $none, $bare, $ser] = array_map(fn (string $suffix) => $tag . '-' . $suffix, ['cal', 'ths', 'chan', 'none', 'bare', 'ser']);

        $this->media($user, ['module' => $cal]);
        $this->media($user, ['kind' => 'video', 'module' => $cal, 'expires_at' => now()->subDay()->toDateString()]);
        $this->media($user, ['kind' => 'video', 'module' => $cal, 'position' => 2]);
        $pinned = $this->media($user, ['kind' => 'video', 'module' => $cal, 'position' => 5, 'pinned' => true]);
        $other = $this->media($user, ['kind' => 'video', 'module' => $chan]);
        $restricted = $this->media($user, ['kind' => 'video', 'module' => $ths, 'pinned' => true, 'departments' => ['ZZZ-NOT-MINE']]);
        $publicTop = $this->media($user, ['kind' => 'video', 'module' => $ths, 'position' => 9]);
        $fileless = $this->media($user, ['kind' => 'video', 'module' => $bare, 'file_path' => null, 'active' => false]);
        $fileless->forceFill(['active' => true])->saveQuietly();
        $this->media($user, ['kind' => 'series', 'module' => $bare, 'file_path' => null]);
        $series = $this->media($user, ['kind' => 'series', 'module' => $ser, 'file_path' => null]);
        $this->media($user, ['parent_id' => $series->id]);
        ModelCacheVersion::bump(Media::class);

        $this->assertNotSame($restricted->id, Media::guideFor($ths, $user), 'a guide restricted to another department is never offered');
        $this->assertSame($publicTop->id, Media::guideFor($ths, $user), 'the winner is chosen among guides the viewer can see');
        $this->assertSame($pinned->id, Media::guideFor($cal, $user), 'audio and expired items are ignored and the pinned video wins');
        $this->assertSame($other->id, Media::guideFor($chan, $user));
        $this->assertNull(Media::guideFor($bare, $user), 'a video without a file and a series without a playable episode are never offered');
        $this->assertSame($series->id, Media::guideFor($ser, $user), 'a series with a playable episode qualifies');
        $this->assertNull(Media::guideFor($none, $user));
        $this->assertNull(Media::guideFor(null, $user));

        $html = Blade::render('<x-ui.video-guide module="' . $cal . '"/>');
        $this->assertStringContainsString('tab=media', $html);
        $this->assertStringContainsString('open=' . $pinned->id, $html);
        $this->assertStringNotContainsString('play_circle', Blade::render('<x-ui.video-guide module="' . $none . '"/>'), 'a module without a guide renders nothing');

        ModelCacheVersion::bump(Media::class);
    }

    private function seedPlayback(): void
    {
        DB::connection()->setTransactionManager(new class extends DatabaseTransactionsManager {
            public function afterCommitCallbacksShouldBeExecuted($level)
            {
                return $level <= 1;
            }
        });

        Department::firstOrCreate(['code' => 'KMDA'], ['name' => 'KMDA', 'description' => '']);
        Department::firstOrCreate(['code' => 'KMDB'], ['name' => 'KMDB', 'description' => '']);
        $this->viewer = User::factory()->create(['status' => 'active', 'role' => 'user']);
        Profile::factory()->create(['user_id' => $this->viewer->id, 'department_id' => 'KMDA']);

        $series = Media::factory()->series()->create(['departments' => null, 'active' => true]);
        $this->episode = Media::factory()->create([
            'parent_id' => $series->id,
            'user_id' => $series->user_id,
            'duration_seconds' => 100,
            'active' => true,
        ]);
    }

    private function item(int $position, int $last, bool $completed = false, ?int $duration = 100): array
    {
        return [
            'type' => 'media',
            'id' => $this->episode->id,
            'position' => $position,
            'last_position' => $last,
            'completed' => $completed,
            'duration' => $duration,
        ];
    }

    private function progress(): KnowledgeProgress
    {
        return KnowledgeProgress::query()->where('user_id', $this->viewer->id)->where('media_id', $this->episode->id)->firstOrFail();
    }

    public function test_progress_keeps_the_furthest_point_and_skips_an_unchanged_row(): void
    {
        $this->seedPlayback();
        $item = $this->item(40, 30);

        $this->assertSame(1, SaveProgressAction::execute($this->viewer, [$item]));
        $this->assertSame(0, SaveProgressAction::execute($this->viewer, [$this->item(20, 30)]));

        $row = $this->progress();
        $this->assertSame(40, $row->position);
        $this->assertSame(30, $row->last_position);

        $this->assertSame(1, SaveProgressAction::execute($this->viewer, [$this->item(10, 15)]));
        $row->refresh();

        $this->assertSame(40, $row->position);
        $this->assertSame(15, $row->last_position);
    }

    public function test_progress_clamps_past_the_duration_and_ignores_what_the_viewer_cannot_play(): void
    {
        $this->seedPlayback();
        $this->assertSame(1, SaveProgressAction::execute($this->viewer, [$this->item(500, 500)]));
        $this->assertSame(105, $this->progress()->position);

        $hidden = Media::factory()->series()->create(['departments' => ['KMDB'], 'active' => true]);
        $secret = Media::factory()->create(['parent_id' => $hidden->id, 'user_id' => $hidden->user_id, 'duration_seconds' => 100]);
        $locked = Media::factory()->locked()->create(['parent_id' => $this->episode->parent_id, 'user_id' => $this->episode->user_id, 'duration_seconds' => 100]);

        $this->assertSame(0, SaveProgressAction::execute($this->viewer, [
            ['type' => 'media', 'id' => $secret->id, 'position' => 10, 'last_position' => 10, 'completed' => false, 'duration' => 100],
            ['type' => 'media', 'id' => $locked->id, 'position' => 10, 'last_position' => 10, 'completed' => false, 'duration' => 100],
            ['type' => 'nope', 'id' => $this->episode->id, 'position' => 1, 'last_position' => 1],
        ]));
        $this->assertNull(KnowledgeProgress::query()->where('media_id', $secret->id)->first());
        $this->assertNull(KnowledgeProgress::query()->where('media_id', $locked->id)->first());
    }

    public function test_completion_is_stamped_once_and_report_items_are_ignored(): void
    {
        $this->seedPlayback();
        $this->assertSame(1, SaveProgressAction::execute($this->viewer, [$this->item(96, 96, true)]));
        $doneAt = $this->progress()->completed_at;
        $this->assertNotNull($doneAt);

        $this->assertSame(0, SaveProgressAction::execute($this->viewer, [$this->item(96, 96, true)]));
        $this->assertTrue($doneAt->eq($this->progress()->completed_at));

        $report = Report::factory()->create(['departments' => null, 'active' => true]);

        $this->assertSame(0, SaveProgressAction::execute($this->viewer, [[
            'type' => 'report',
            'id' => $report->id,
            'position' => 1,
            'last_position' => 1,
            'completed' => false,
            'duration' => 10,
        ]]));
        $this->assertSame(1, KnowledgeProgress::query()->where('user_id', $this->viewer->id)->count());
    }

    public function test_an_older_save_arriving_late_does_not_move_the_resume_point_back(): void
    {
        $this->seedPlayback();
        SaveProgressAction::execute($this->viewer, [$this->item(40, 40)]);
        $seen = $this->progress()->last_seen_at;

        Carbon::setTestNow(now()->subMinutes(5));

        try {
            SaveProgressAction::execute($this->viewer, [$this->item(10, 10)]);
        } finally {
            Carbon::setTestNow();
        }

        $this->assertSame(40, $this->progress()->last_position);
        $this->assertTrue($seen->eq($this->progress()->last_seen_at));
    }

    public function test_the_stored_duration_wins_over_the_client_and_an_unknown_duration_does_not_cap_real_progress(): void
    {
        $this->seedPlayback();
        SaveProgressAction::execute($this->viewer, [$this->item(5000, 5000, false, 172800)]);
        $this->assertSame(105, $this->progress()->position);

        $this->episode->update(['duration_seconds' => null]);
        KnowledgeProgress::query()->where('user_id', $this->viewer->id)->delete();

        SaveProgressAction::execute($this->viewer, [$this->item(172000, 172000, false, null)]);
        $this->assertSame(600, $this->progress()->position);
        $this->assertNull($this->progress()->completed_at);

        SaveProgressAction::execute($this->viewer, [$this->item(172000, 172000, false, null)]);
        $this->assertSame(1200, $this->progress()->position);

        config(['media.unknown_duration_advance' => 50]);
        SaveProgressAction::execute($this->viewer, [$this->item(172000, 172000, false, null)]);
        $this->assertSame(1250, $this->progress()->position);
    }

    public function test_a_zero_stored_duration_is_treated_as_unknown_and_never_overwritten_by_a_client(): void
    {
        $this->seedPlayback();
        DB::table('media')->where('id', $this->episode->id)->update(['duration_seconds' => 0]);

        SaveProgressAction::execute($this->viewer, [$this->item(20, 20, false, 80)]);

        $this->assertSame(0, (int) $this->episode->fresh()->duration_seconds);
        $this->assertSame(20, $this->progress()->position);
    }

    public function test_a_client_cannot_backfill_a_tiny_or_position_contradicting_duration(): void
    {
        $this->seedPlayback();
        DB::table('media')->where('id', $this->episode->id)->update(['duration_seconds' => null]);

        SaveProgressAction::execute($this->viewer, [$this->item(1, 1, false, 1)]);
        $this->assertNull($this->episode->fresh()->duration_seconds);

        SaveProgressAction::execute($this->viewer, [$this->item(500, 500, false, 60)]);
        $this->assertNull($this->episode->fresh()->duration_seconds);
    }

    public function test_a_note_is_added_at_the_cap_boundary_only_below_it(): void
    {
        $this->seedPlayback();
        config(['media.notes_max' => 2]);
        $note = fn (string $body) => SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $this->episode->id, 'position' => 1, 'body' => $body]);

        $this->assertNotNull($note('a'));
        $this->assertFalse(SaveNoteAction::capReached($this->viewer, ['media_id' => $this->episode->id, 'position' => 1, 'body' => 'x']));
        $this->assertNotNull($note('b'));
        $this->assertTrue(SaveNoteAction::capReached($this->viewer, ['media_id' => $this->episode->id, 'position' => 1, 'body' => 'x']));
        $this->assertNull($note('c'));
        $this->assertSame(2, MediaNote::query()->where('user_id', $this->viewer->id)->count());
    }

    public function test_the_completed_flag_stamps_completion_even_when_the_duration_is_unknown(): void
    {
        $this->seedPlayback();
        $this->episode->update(['duration_seconds' => null]);

        SaveProgressAction::execute($this->viewer, [$this->item(60, 60, true, null)]);

        $this->assertNotNull($this->progress()->completed_at);
    }

    public function test_a_note_on_an_unplayable_episode_or_with_a_malformed_body_is_refused(): void
    {
        $this->seedPlayback();
        $hidden = Media::factory()->series()->create(['departments' => ['KMDB'], 'active' => true]);
        $secret = Media::factory()->create(['parent_id' => $hidden->id, 'user_id' => $hidden->user_id]);

        $this->assertNull(SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $secret->id, 'position' => 1, 'body' => 'x']));
        $this->assertNull(SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $hidden->id, 'position' => 1, 'body' => 'x']));
        $this->assertNull(SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $this->episode->id, 'position' => 1, 'body' => ['x']]));
        $this->assertNull(SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $this->episode->id, 'position' => Media::MAX_SECONDS + 1, 'body' => 'x']));
        $this->assertSame(0, MediaNote::query()->whereIn('media_id', [$secret->id, $hidden->id, $this->episode->id])->count());
    }

    public function test_a_plausible_client_duration_is_never_persisted_to_the_media_row(): void
    {
        $this->seedPlayback();
        $this->episode->update(['duration_seconds' => null]);
        $stamp = $this->episode->fresh()->updated_at->toDateTimeString();

        SaveProgressAction::execute($this->viewer, [$this->item(20, 20, false, 80)]);

        $row = DB::table('media')->where('id', $this->episode->id)->first();

        $this->assertNull($row->duration_seconds);
        $this->assertSame($stamp, $row->updated_at);
        $this->assertSame(20, $this->progress()->position);
    }

    public function test_note_add_trims_the_body_and_delete_removes_only_the_owners_note(): void
    {
        $this->seedPlayback();
        $note = SaveNoteAction::execute($this->viewer, 'add', [
            'media_id' => $this->episode->id,
            'position' => 12,
            'body' => '  یادداشت  ',
        ]);

        $this->assertSame('یادداشت', $note->body);
        $this->assertNull(SaveNoteAction::execute($this->viewer, 'add', [
            'media_id' => $this->episode->id,
            'position' => 1,
            'body' => str_repeat('ا', 501),
        ]));

        $other = User::factory()->create(['status' => 'active', 'role' => 'user']);
        $this->assertNull(SaveNoteAction::execute($other, 'delete', ['id' => $note->id]));
        $this->assertNotNull(MediaNote::find($note->id));

        $this->assertNotNull(SaveNoteAction::execute($this->viewer, 'delete', ['id' => $note->id]));
        $this->assertNull(MediaNote::find($note->id));
    }

    public function test_query_budget_per_media_write_stays_at_the_recorded_ceiling(): void
    {
        $this->seedPlayback();
        $note = SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $this->episode->id, 'position' => 1, 'body' => 'x']);
        $progress = [['type' => 'media', 'id' => $this->episode->id, 'position' => 20, 'last_position' => 20]];

        $this->assertQueryBudget(
            ['progress_save' => 6, 'note_delete' => 2],
            [
                'progress_save' => fn () => SaveProgressAction::execute($this->viewer->fresh(), $progress),
                'note_delete' => fn () => SaveNoteAction::execute($this->viewer, 'delete', ['id' => $note->id]),
            ],
        );
    }

    public function test_a_note_past_the_cap_is_refused_and_writes_no_row(): void
    {
        $this->seedPlayback();
        config(['media.notes_max' => 1]);

        $this->assertNotNull(SaveNoteAction::execute($this->viewer, 'add', [
            'media_id' => $this->episode->id,
            'position' => 1,
            'body' => 'اول',
        ]));
        $this->assertNull(SaveNoteAction::execute($this->viewer, 'add', [
            'media_id' => $this->episode->id,
            'position' => 2,
            'body' => 'دوم',
        ]));
        $this->assertSame(1, MediaNote::query()->where('user_id', $this->viewer->id)->where('media_id', $this->episode->id)->count());
    }

    public function test_progress_saves_never_invalidate_the_catalog(): void
    {
        $this->seedPlayback();
        ModelCacheVersion::bump(Media::class);
        $this->assertSame(['v' => 1], Media::cachedCatalog('KMDA', fn () => ['v' => 1]));

        SaveProgressAction::execute($this->viewer, [$this->item(10, 10)]);

        $this->assertSame(['v' => 1], Media::cachedCatalog('KMDA', fn () => ['v' => 'stale-check']));

        DB::table('media')->where('id', $this->episode->id)->update(['duration_seconds' => null]);
        SaveProgressAction::execute($this->viewer, [$this->item(20, 20, false, 100)]);

        $this->assertNull($this->episode->fresh()->duration_seconds);
        $this->assertSame(['v' => 1], Media::cachedCatalog('KMDA', fn () => ['v' => 2]));
    }

    public function test_a_first_play_flushes_the_menu_state_only_while_the_badge_is_lit(): void
    {
        $this->seedPlayback();
        $stamp = function (bool $lit) {
            Cache::forever('menu_state:ugen:'.$this->viewer->id, 'play');
            Cache::put('menu_state:v'.StateService::version().':gplay:u'.$this->viewer->id, ['map' => ['media-controller' => $lit], 'revs' => []], 60);
        };
        $reset = function () {
            KnowledgeProgress::where('user_id', $this->viewer->id)->delete();
            DB::table('media')->where('id', $this->episode->id)->update(['duration_seconds' => null]);
        };

        $reset();
        $stamp(false);
        $this->assertFalse(StateService::lit($this->viewer->id, 'media-controller'));
        $version = StateService::version();
        SaveProgressAction::execute($this->viewer, [$this->item(10, 10)]);
        $this->assertSame($version, StateService::version());

        $reset();
        $stamp(true);
        $version = StateService::version();
        SaveProgressAction::execute($this->viewer, [$this->item(10, 10)]);
        $this->assertSame($version, StateService::version());
        $this->assertNotSame('play', StateService::generation($this->viewer->id));
    }

    public function test_per_user_data_never_enters_the_catalog_cache(): void
    {
        $this->seedPlayback();
        ModelCacheVersion::bump(Media::class);
        $this->assertSame(['v' => 1], Media::cachedCatalog('KMDA', fn () => ['v' => 1]));

        SaveProgressAction::execute($this->viewer, [$this->item(40, 30)]);
        SaveNoteAction::execute($this->viewer, 'add', ['media_id' => $this->episode->id, 'position' => 5, 'body' => 'note']);

        $this->assertSame(['v' => 1], Media::cachedCatalog('KMDA', fn () => ['v' => 'stale-check']));
    }

    public function test_playable_for_and_new_for_always_read_live_rows(): void
    {
        $this->seedPlayback();
        $this->assertSame(100, (int) Media::playableFor($this->viewer, [$this->episode->id])->first()->duration_seconds);

        DB::table('media')->where('id', $this->episode->id)->update(['duration_seconds' => 77]);

        $this->assertSame(77, (int) Media::playableFor($this->viewer, [$this->episode->id])->first()->duration_seconds);

        $this->assertTrue(Media::newFor($this->viewer->id)->whereKey($this->episode->parent_id)->exists());

        SaveProgressAction::execute($this->viewer, [$this->item(10, 10)]);

        $this->assertFalse(Media::newFor($this->viewer->id)->whereKey($this->episode->parent_id)->exists());
    }

    public function test_the_new_badge_ignores_an_empty_series_and_a_series_with_only_expired_lessons(): void
    {
        $this->seedPlayback();
        $fileOnSeries = Media::factory()->series()->create(['departments' => null, 'active' => true]);
        $expired = Media::factory()->series()->create(['departments' => null, 'active' => true]);
        Media::factory()->create(['parent_id' => $expired->id, 'user_id' => $expired->user_id, 'active' => true, 'expires_at' => now()->subDay()]);

        $ids = Media::newFor($this->viewer->id)->pluck('media.id');

        $this->assertNotContains($fileOnSeries->id, $ids);
        $this->assertNotContains($expired->id, $ids);
        $this->assertContains($this->episode->parent_id, $ids);
    }
}
