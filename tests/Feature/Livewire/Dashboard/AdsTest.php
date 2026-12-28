<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Livewire\Dashboard\Ads\Main;
use App\Livewire\Dashboard\Ads\Presentation\AdPresenter;
use App\Models\Ad;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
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

    public function test_ads_list_pages_by_twelve_and_load_more_reveals_the_rest()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->count(14)->create(['active' => true]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 12)
            ->assertSet('hasMoreAds', true)
            ->call('loadMore')
            ->assertSet('ads', fn($ads) => $ads->count() === 14)
            ->assertSet('hasMoreAds', false);
    }

    public function test_query_budget_per_ads_action_stays_at_the_recorded_ceiling(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::factory()->count(14)->create(['active' => true]);
        $component = null;

        $this->assertQueryBudget(
            ['mount' => 4, 'load_more' => 2],
            [
                'mount' => function () use (&$component, $user) { $component = Livewire::actingAs($user)->test(Main::class); },
                'load_more' => function () use (&$component) { $component->call('loadMore'); },
            ],
        );
    }

    public function test_ads_listing_and_filter_smoke()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $active = Ad::factory()->create(['active' => true, 'position' => 'Backend Engineer']);
        $archived = Ad::factory()->create(['active' => false, 'position' => 'Legacy Role']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertHasNoErrors()
            ->assertSet('activeFilter', 'active')
            ->assertSet('ads', fn($ads) => $ads->contains('id', $active->id) && !$ads->contains('id', $archived->id))
            ->assertSet('stats.active', 1)
            ->assertSet('stats.archived', 1)
            ->call('setFilter', 'archived')
            ->assertHasNoErrors()
            ->assertSet('activeFilter', 'archived')
            ->assertSet('ads', fn($ads) => $ads->contains('id', $archived->id) && !$ads->contains('id', $active->id))
            ->call('setFilter', 'active')
            ->assertSet('activeFilter', 'active')
            ->set('search', 'Backend')
            ->assertHasNoErrors()
            ->assertSet('ads', fn($ads) => $ads->contains('id', $active->id))
            ->set('open', $active->id)
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->first()->is($active));
    }

    public function test_default_active_filter_shows_only_active_ads()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->count(2)->create(['active' => true]);
        Ad::factory()->create(['active' => false]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('activeFilter', 'active')
            ->assertSet('ads', fn($ads) => $ads->count() === 2);
    }

    public function test_set_filter_archived_shows_only_inactive_ads()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->create(['active' => true]);
        Ad::factory()->count(2)->create(['active' => false]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->call('setFilter', 'archived')
            ->assertSet('activeFilter', 'archived')
            ->assertSet('ads', fn($ads) => $ads->count() === 2);
    }

    public function test_set_filter_active_returns_to_active_ads()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->count(2)->create(['active' => true]);
        Ad::factory()->create(['active' => false]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->call('setFilter', 'archived')
            ->assertSet('activeFilter', 'archived')
            ->call('setFilter', 'active')
            ->assertSet('activeFilter', 'active')
            ->assertSet('ads', fn($ads) => $ads->count() === 2);
    }

    public function test_search_matches_position_column()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $match = Ad::factory()->create(['active' => true, 'position' => 'Backend Engineer']);
        $other = Ad::factory()->create(['active' => true, 'position' => 'Frontend Developer']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('search', 'Backend Engineer')
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $match->id) && !$ads->contains('id', $other->id));
    }

    public function test_search_matches_skill_column()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $match = Ad::factory()->create(['active' => true, 'skill' => 'Laravel Artisan']);
        $other = Ad::factory()->create(['active' => true, 'skill' => 'Vue Craftsmanship']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('search', 'Laravel Artisan')
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $match->id) && !$ads->contains('id', $other->id));
    }

    public function test_search_matches_certificate_column()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $match = Ad::factory()->create(['active' => true, 'certificate' => 'CCNP Routing']);
        $other = Ad::factory()->create(['active' => true, 'certificate' => 'PMP Management']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('search', 'CCNP Routing')
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $match->id) && !$ads->contains('id', $other->id));
    }

    public function test_search_respects_the_active_archived_filter()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $active = Ad::factory()->create(['active' => true, 'position' => 'Backend Engineer', 'skill' => 'PHP']);
        $archived = Ad::factory()->create(['active' => false, 'position' => 'Backend Engineer', 'skill' => 'PHP']);

        // regression guard: ungrouped orWhere(skill/certificate) let archived rows through the active filter
        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'Backend Engineer')
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $active->id) && !$ads->contains('id', $archived->id))
            ->set('activeFilter', 'archived')
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $archived->id) && !$ads->contains('id', $active->id));
    }

    public function test_search_matches_zero_with_or_without_surrounding_spaces()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $match = Ad::factory()->create(['active' => true, 'position' => 'Level 0', 'skill' => 'PHP', 'certificate' => 'Diploma']);
        Ad::factory()->create(['active' => true, 'position' => 'Level One', 'skill' => 'PHP', 'certificate' => 'Diploma']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('search', '0')
            ->assertHasNoErrors()
            ->assertSet('ads', fn($ads) => $ads->modelKeys() === [$match->id])
            ->set('search', ' 0 ')
            ->assertHasNoErrors()
            ->assertSet('ads', fn($ads) => $ads->modelKeys() === [$match->id]);
    }

    public function test_updated_search_hook_exits_focus_mode()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $ad = Ad::factory()->create(['active' => true]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('open', $ad->id)
            ->assertSet('open', $ad->id)
            ->set('search', 'anything')
            ->assertSet('open', null);
    }

    public function test_focus_mode_pins_ads_to_single_record()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $target = Ad::factory()->create(['active' => true, 'position' => 'Target Role']);
        Ad::factory()->create(['active' => true, 'position' => 'Other Role']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('open', $target->id)
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->first()->is($target))
            ->assertSet('open', $target->id);
    }

    public function test_set_filter_exits_focus_mode()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $ad = Ad::factory()->create(['active' => true]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('open', $ad->id)
            ->assertSet('open', $ad->id)
            ->call('setFilter', 'archived')
            ->assertSet('open', null)
            ->assertSet('activeFilter', 'archived');
    }

    public function test_status_radio_change_exits_focus_mode_and_rejects_unknown_values()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $ad = Ad::factory()->create(['active' => true]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('open', $ad->id)
            ->set('activeFilter', 'archived')
            ->assertSet('open', null)
            ->assertSet('activeFilter', 'archived')
            ->set('activeFilter', 'bogus')
            ->assertSet('activeFilter', 'active');
    }

    public function test_stats_active_count_matches_database()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->count(3)->create(['active' => true]);
        Ad::factory()->create(['active' => false]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('stats.active', Ad::active()->count())
            ->assertSet('stats.active', 3);
    }

    public function test_stats_archived_count_matches_database()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->create(['active' => true]);
        Ad::factory()->count(4)->create(['active' => false]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('stats.archived', Ad::inactive()->count())
            ->assertSet('stats.archived', 4);
    }

    public function test_empty_state_when_no_ads_exist()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertHasNoErrors()
            ->assertSet('ads', fn($ads) => $ads->isEmpty())
            ->assertSet('stats.active', 0)
            ->assertSet('stats.archived', 0)
            ->call('setFilter', 'archived')
            ->assertSet('ads', fn($ads) => $ads->isEmpty())
            ->set('search', 'anything')
            ->assertSet('ads', fn($ads) => $ads->isEmpty())
            ->assertSeeHtml('wire:key="ads-empty"');
    }

    public function test_focus_mode_bypasses_active_filter_to_pin_archived_record()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $active = Ad::factory()->create(['active' => true, 'position' => 'Active Role']);
        $archived = Ad::factory()->create(['active' => false, 'position' => 'Archived Role']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->contains('id', $active->id) && !$ads->contains('id', $archived->id))
            ->set('open', $archived->id)
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $archived->id))
            ->assertSet('activeFilter', 'active');
    }

    public function test_focus_mode_bypasses_search_query()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $target = Ad::factory()->create(['active' => true, 'position' => 'Target Role']);
        $other = Ad::factory()->create(['active' => true, 'position' => 'Other Role']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('search', 'Target Role')
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $target->id) && !$ads->contains('id', $other->id))
            ->set('open', $other->id)
            ->assertSet('ads', fn($ads) => $ads->count() === 1 && $ads->contains('id', $other->id) && !$ads->contains('id', $target->id));
    }

    public function test_search_with_no_matching_term_returns_empty_collection()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->count(2)->create(['active' => true]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('ads', fn($ads) => $ads->count() === 2)
            ->set('search', 'ZZZNoMatchAnywhere')
            ->assertHasNoErrors()
            ->assertSet('ads', fn($ads) => $ads->isEmpty());
    }

    public function test_stats_remain_constant_across_filter_changes()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->count(2)->create(['active' => true]);
        Ad::factory()->count(3)->create(['active' => false]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('stats.active', 2)
            ->assertSet('stats.archived', 3)
            ->call('setFilter', 'archived')
            ->assertSet('stats.active', 2)
            ->assertSet('stats.archived', 3)
            ->call('setFilter', 'active')
            ->assertSet('stats.active', 2)
            ->assertSet('stats.archived', 3);
    }

    public function test_mount_with_open_query_dispatches_record_focus_event_with_ad_type()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        $ad = Ad::factory()->create(['active' => true]);

        Livewire::withQueryParams(['open' => $ad->id])
            ->actingAs($user)
            ->test(Main::class)
            ->assertDispatched('record-focus', type: 'ad', id: $ad->id)
            ->assertSet('open', $ad->id);
    }

    public function test_freshness_chip_only_wraps_postings_under_48h()
    {
        $user = User::factory()->create(['status' => 'active']);
        Ad::query()->delete();
        Ad::factory()->create(['active' => true, 'position' => 'Fresh Role', 'created_at' => now()->subHours(2)]);
        Ad::factory()->create(['active' => true, 'position' => 'Stale Role', 'created_at' => now()->subDays(3)]);

        $testable = Livewire::actingAs($user)->test(Main::class);
        $testable->assertSeeInOrder(['ثبت‌شده در ۴۸ ساعت گذشته', 'Fresh Role', 'Stale Role']);
        $this->assertSame(1, substr_count($testable->html(), 'title="ثبت‌شده در ۴۸ ساعت گذشته"'),
            'the 48h freshness star must render once — for the fresh ad only');
    }

    public function test_title_bar_keeps_both_legends_behind_the_phone_menu(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        Livewire::withoutLazyLoading();
        $html = Livewire::actingAs($user)->test(Main::class)->html();

        $this->assertStringContainsString('ابزارهای بیشتر', $html);
        $this->assertStringContainsString("name: &#039;ads-legend&#039;", $html);
        $this->assertStringContainsString("name: &#039;ads-badge-legend&#039;", $html);
    }

    public function test_ad_presenter_keeps_only_filled_extra_fields_strips_tags_and_caps_the_delay()
    {
        $presenter = new AdPresenter();
        $ad = Ad::factory()->make(['extra' => [
            ['key' => 'مزایا', 'value' => '<b>بیمه</b>'],
            ['key' => 'خالی', 'value' => ''],
            'not-an-array',
        ]]);

        $this->assertSame([['key' => 'مزایا', 'value' => 'بیمه']], $presenter->extraFields($ad));
        $this->assertSame([], $presenter->extraFields(Ad::factory()->make(['extra' => null])));
        $this->assertEqualsWithDelta(0.25, $presenter->enterDelay(40), 0.0001);
        $this->assertTrue($presenter->isFresh(Ad::factory()->make(['created_at' => now()])));
        $this->assertFalse($presenter->isFresh(Ad::factory()->make(['created_at' => now()->subDays(3)])));
    }
}
