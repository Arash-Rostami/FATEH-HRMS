<?php

namespace Tests\Feature\Http;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\IssueFeedTokenAction;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\RevokeFeedTokensAction;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\User;
use App\Services\Form\SubmissionProjection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class FormFeedControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        config(['app.off' => []]);
        Cache::flush();
        DB::beginTransaction();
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

    private function member(): User
    {
        return User::factory()->create(['status' => 'active', 'role' => 'user', 'type' => 'employee']);
    }

    private function exporter(): User
    {
        $user = $this->member();
        Permission::create(['user_id' => $user->id, 'abilities' => [['module' => 'form_submission', 'actions' => ['view']]]]);

        return $user;
    }

    private function form(): Form
    {
        $owner = $this->member();
        Permission::create(['user_id' => $owner->id, 'abilities' => [['module' => 'form', 'actions' => ['create', 'update']]]]);
        $form = Form::create([
            'user_id' => $owner->id,
            'title' => '0-Probe feed form',
            'definition' => ['v' => 1, 'fields' => [
                ['key' => 'site', 'type' => 'short_text', 'label' => 'site-label', 'required' => true],
                ['key' => 'qty', 'type' => 'decimal', 'label' => 'qty-label'],
                ['key' => 'total', 'type' => 'calculated', 'label' => 'total-label', 'calc' => ['op' => 'running_total', 'args' => ['qty']]],
                ['key' => 'lines', 'type' => 'rows', 'label' => 'lines-label', 'fields' => [['key' => 'who', 'type' => 'short_text', 'label' => 'who-label']]],
            ]],
            'audience' => ['all' => true, 'users' => [], 'departments' => []],
            'settings' => ['approver_ids' => []],
        ]);
        app(PublishFormAction::class)->execute(Form::findOrFail($form->id), $owner, 0);

        return Form::findOrFail($form->id);
    }

    private function report(Form $form, FormSubmissionStatus $status, string $site): FormSubmission
    {
        return FormSubmission::create([
            'form_id' => $form->id,
            'revision_id' => $form->live_id,
            'user_id' => $this->member()->id,
            'slot_key' => "feed:{$site}",
            'status' => $status,
            'answers' => ['site' => $site, 'qty' => '2.5', 'lines' => [['_id' => 'r1', 'who' => 'row-value']]],
            'submitted_at' => now(),
            'report_date' => today(),
        ]);
    }

    private function feed(Form $form, ?string $token, string $query = ''): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => $token ? "Bearer {$token}" : ''])->get("/api/forms/{$form->id}/feed{$query}");
    }

    public function test_a_token_stops_working_outside_the_pilot_departments(): void
    {
        config(['app.pilot' => []]);
        $form = $this->form();
        $token = app(IssueFeedTokenAction::class)->execute($form, $this->exporter());

        config(['app.pilot' => ['forms' => ['PLT']]]);
        $this->feed($form, $token)->assertForbidden();
    }

    public function test_the_feed_holds_approved_reports_and_their_rows_only(): void
    {
        $form = $this->form();
        $approved = $this->report($form, FormSubmissionStatus::Approved, '=approved');
        $this->report($form, FormSubmissionStatus::Submitted, 'waiting');
        $later = $this->report($form, FormSubmissionStatus::Approved, 'later');
        $token = app(IssueFeedTokenAction::class)->execute($form, $this->exporter());

        $data = json_decode($this->feed($form, $token)->assertOk()->streamedContent(), true);
        $this->assertSame([$approved->id, $later->id], array_column($data['rows'], '_id'));
        $this->assertSame('=approved', $data['rows'][0]['site']);
        $this->assertSame(2.5, $data['rows'][0]['qty']);
        $this->assertSame([2.5, 5], array_column($data['rows'], 'total'));
        $this->assertArrayNotHasKey('lines', $data['rows'][0]);

        $rows = json_decode($this->feed($form, $token, '?table=lines')->assertOk()->streamedContent(), true);
        $this->assertSame(['_id' => $approved->id, '_row_id' => 'r1', 'who' => 'row-value'], $rows['rows'][0]);

        $csv = $this->feed($form, $token, '?format=csv')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF_id,", $csv);
        $this->assertStringContainsString("\u{200F}=approved", $csv);

        $this->feed($form, $token, '?table=nope')->assertNotFound();

        $count = function () use ($form, $token): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->feed($form, $token)->assertOk()->streamedContent();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };
        $count();
        $two = $count();
        foreach (range(1, 8) as $i) $this->report($form, FormSubmissionStatus::Approved, "more{$i}");
        Cache::flush();
        $count();
        $this->assertSame($two, $count());
    }

    private function republish(Form $form, array $fields): Form
    {
        $owner = User::findOrFail($form->user_id);
        $form->update(['definition' => ['v' => 1, 'fields' => $fields]]);
        app(PublishFormAction::class)->execute(Form::findOrFail($form->id), $owner, $form->lock_version);

        return Form::findOrFail($form->id);
    }

    private function approved(Form $form, string $slot, array $answers, int $daysAgo = 0): FormSubmission
    {
        return FormSubmission::create([
            'form_id' => $form->id,
            'revision_id' => $form->live_id,
            'user_id' => $form->user_id,
            'slot_key' => "feed:{$slot}",
            'status' => FormSubmissionStatus::Approved,
            'answers' => $answers,
            'submitted_at' => now(),
            'report_date' => today()->subDays($daysAgo),
        ]);
    }

    private function export(Form $form, ?string $table = null): array
    {
        $projection = app(SubmissionProjection::class);
        ob_start();
        $projection->json($projection->dataset($projection->root($form->id), $table));
        $json = json_decode(ob_get_clean(), true);
        ob_start();
        $projection->csv($projection->dataset($projection->root($form->id), $table));
        $lines = array_map(fn(string $line) => str_getcsv($line, escape: ''), explode("\n", trim(substr(ob_get_clean(), 3))));
        $head = array_shift($lines);

        return [$json, array_map(fn(array $line) => array_combine($head, $line), $lines)];
    }

    public function test_totals_and_option_labels_follow_stored_values_and_each_reports_revision(): void
    {
        $choice = fn(string $key, string $label) => ['key' => $key, 'type' => 'choice', 'label' => $key, 'options' => [['key' => 'a', 'label' => $label]]];
        $fields = fn(array $x, string $label, array $more = []) => [
            ['key' => 'qty', 'type' => 'decimal', 'label' => 'qty'],
            ['key' => 'x', 'type' => 'calculated', 'label' => 'x', 'calc' => $x],
            $choice('zone', $label),
            ['key' => 'lines', 'type' => 'rows', 'label' => 'lines', 'fields' => [$choice('spot', $label)]],
            ...$more,
        ];
        $form = $this->form();
        $form = $this->republish($form, $fields(['op' => 'running_total', 'args' => ['qty']], 'North'));
        $this->approved($form, 'old', ['qty' => '10', 'zone' => 'a', 'lines' => [['_id' => 'r1', 'spot' => 'a']]], 1);
        $form = $this->republish($form, $fields(['op' => 'sum', 'args' => ['qty', 'qty']], 'South', [['key' => 'y', 'type' => 'calculated', 'label' => 'y', 'calc' => ['op' => 'running_total', 'args' => ['x']]]]));
        $this->approved($form, 'new', ['qty' => '2.5', 'x' => '5', 'zone' => 'a', 'lines' => [['_id' => 'r2', 'spot' => 'a']]]);

        [$json, $csv] = $this->export($form);
        $this->assertSame([10, 5], array_column($json['rows'], 'x'));
        $this->assertSame([null, 5], array_column($json['rows'], 'y'));
        $this->assertSame(['', '5'], array_column($csv, 'y'));
        $this->assertSame(['North', 'South'], array_column($json['rows'], 'zone'));
        $this->assertSame(['a', 'a'], array_column($json['rows'], 'zone.code'));
        $this->assertSame(['integer', 'number', 'text'], [$json['types']['_id'], $json['types']['qty'], $json['types']['zone.code']]);
        $this->assertSame($json['columns'], array_keys($json['rows'][0]));

        [$rows] = $this->export($form, 'lines');
        $this->assertSame(['North', 'South'], array_column($rows['rows'], 'spot'));
        $this->assertSame(['a', 'a'], array_column($rows['rows'], 'spot.code'));
    }

    public function test_decimals_leave_the_export_exactly_as_stored(): void
    {
        $form = $this->form();
        foreach (['999999999999999.123456', '0.000001', '-5'] as $i => $qty) $this->approved($form, "d{$i}", ['site' => '-x', 'qty' => $qty]);

        [$json, $csv] = $this->export($form);
        $this->assertSame(['999999999999999.123456', 0.000001, -5], array_column($json['rows'], 'qty'));
        $this->assertSame(['999999999999999.123456', '0.000001', '-5'], array_column($csv, 'qty'));
        $this->assertSame("\u{200F}-x", $csv[0]['site']);
    }

    public function test_the_export_walks_past_one_batch_and_ignores_a_revision_published_after_it_was_prepared(): void
    {
        $form = $this->form();
        $user = $this->member();
        FormSubmission::query()->insert(array_map(fn(int $i) => [
            'form_id' => $form->id,
            'revision_id' => $form->live_id,
            'user_id' => $user->id,
            'slot_key' => "feed:b{$i}",
            'status' => FormSubmissionStatus::Approved->value,
            'answers' => '{"site":"s"}',
            'submitted_at' => now()->startOfSecond()->subMinutes($i % 3),
            'report_date' => today()->subDays($i % 2)->toDateString(),
        ], range(1, 1001)));

        $projection = app(SubmissionProjection::class);
        $dataset = $projection->dataset($projection->root($form->id));
        $later = $this->republish($form, [['key' => 'site', 'type' => 'short_text', 'label' => 'site', 'required' => true]]);
        $this->approved($later, 'late', ['site' => 'late']);

        ob_start();
        $projection->json($dataset);
        $ids = array_column(json_decode(ob_get_clean(), true)['rows'], '_id');

        $expected = FormSubmission::query()->where('form_id', $form->id)->where('revision_id', $form->live_id)
            ->orderBy('report_date')->orderBy('submitted_at')->orderBy('id')->pluck('id')->all();
        $this->assertSame($expected, $ids);
        $this->assertCount(1001, $ids);
    }

    public function test_every_request_rechecks_the_token_the_issuer_and_the_module(): void
    {
        [$form, $other] = [$this->form(), $this->form()];
        $issuer = $this->exporter();
        $token = app(IssueFeedTokenAction::class)->execute($form, $issuer);

        $this->feed($form, null)->assertUnauthorized();
        $this->feed($form, '1|wrong')->assertUnauthorized();
        $this->feed($other, $token)->assertForbidden();
        $this->feed($form, $issuer->createToken('mcp', ['contact:read'], now()->addDay())->plainTextToken)->assertForbidden();
        $this->feed($form, $issuer->createToken('wild', ['*'], now()->addDay())->plainTextToken)->assertForbidden();
        $this->feed($form, $token)->assertOk();

        config(['app.off' => ['forms']]);
        $this->feed($form, $token)->assertNotFound();
        config(['app.off' => []]);

        Permission::where('user_id', $issuer->id)->first()->update(['abilities' => []]);
        Cache::flush();
        $this->feed($form, $token)->assertForbidden();
        Permission::where('user_id', $issuer->id)->first()->update(['abilities' => [['module' => 'form_submission', 'actions' => ['view']]]]);
        Cache::flush();

        app(RevokeFeedTokensAction::class)->execute($form, $this->exporter());
        $this->feed($form, $token)->assertOk();

        $manager = $this->exporter();
        Permission::where('user_id', $manager->id)->first()->update(['abilities' => [['module' => 'form_submission', 'actions' => ['view', 'update']]]]);
        app(RevokeFeedTokensAction::class)->execute($form, $manager);
        $this->feed($form, $token)->assertUnauthorized();
    }

    public function test_a_feed_token_opens_no_sanctum_route_and_is_not_an_agent_token(): void
    {
        $issuer = $this->exporter();
        $token = app(IssueFeedTokenAction::class)->execute($this->form(), $issuer);

        $call = function (string $bearer): TestResponse {
            $this->app['auth']->forgetGuards();

            return $this->withHeaders(['Authorization' => "Bearer {$bearer}"])
                ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);
        };

        $call($token)->assertUnauthorized();
        $this->assertSame(0, $issuer->mcpTokens()->count());

        config(['app.off' => []]);
        $call($issuer->createToken('mcp', ['contact:read'], now()->addDay())->plainTextToken)->assertOk();
    }
}
