<?php

namespace Tests\Feature\Filament;

use App\Enums\FormSubmissionStatus;
use App\Filament\Pages\ListRecords;
use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\FormSubmissionResource;
use App\Filament\Resources\FormSubmissionResource\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissionResource\Pages\ViewFormSubmission;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\SaveDraftAction;
use App\Livewire\Dashboard\Form\Actions\SubmitSubmissionAction;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class FormSubmissionResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        config(['app.off' => []]);
        app()->setLocale('fa');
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

    private function member(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['status' => 'active', 'role' => 'user', 'type' => 'employee']);
    }

    private function admin(array $actions = ['view', 'update']): User
    {
        $user = $this->member(['role' => 'admin']);
        Permission::create(['user_id' => $user->id, 'abilities' => [['module' => 'form_submission', 'actions' => $actions]]]);

        return $user;
    }

    private function form(array $approvers): Form
    {
        $owner = $this->member();
        Permission::create(['user_id' => $owner->id, 'abilities' => [['module' => 'form', 'actions' => ['create', 'update']]]]);
        $form = Form::create([
            'user_id' => $owner->id,
            'title' => '0-Probe report form',
            'definition' => ['v' => 1, 'fields' => [
                ['key' => 'site', 'type' => 'short_text', 'label' => 'site-label', 'required' => true],
                ['key' => 'lines', 'type' => 'rows', 'label' => 'lines-label', 'fields' => [['key' => 'who', 'type' => 'short_text', 'label' => 'who-label']]],
            ]],
            'audience' => ['all' => true, 'users' => [], 'departments' => []],
            'settings' => ['approver_ids' => array_map(fn(User $user) => $user->id, $approvers)],
        ]);
        app(PublishFormAction::class)->execute(Form::findOrFail($form->id), $owner, 0);

        return Form::findOrFail($form->id);
    }

    private function draft(Form $form, User $user): FormSubmission
    {
        return app(SaveDraftAction::class)->execute($form, null, ['site' => 'site-value'], null, $user);
    }

    private function send(Form $form, User $user): FormSubmission
    {
        $draft = $this->draft($form, $user);
        $answers = ['site' => 'site-value', 'lines' => [['_id' => 'r1', 'who' => 'row-value']]];

        return app(SubmitSubmissionAction::class)->execute($draft, $answers, $draft->lock_version, $form->live_id, $user)->fresh();
    }

    private function viewPage(User $user, FormSubmission $report): Testable
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return Livewire::actingAs($user)->test(ViewFormSubmission::class, ['record' => $report->id]);
    }

    private function listPage(User $user): Testable
    {
        return Livewire::actingAs($user)->test(ListFormSubmissions::class);
    }

    public function test_pages_are_reparented_and_the_resource_only_lists_and_views(): void
    {
        $this->assertSame(ListRecords::class, get_parent_class(ListFormSubmissions::class));
        $this->assertSame(ViewRecord::class, get_parent_class(ViewFormSubmission::class));
        $this->assertSame(['index', 'view'], array_keys(FormSubmissionResource::getPages()));

        $report = $this->send($this->form([$this->member()]), $this->member());
        $this->actingAs($this->member(['role' => 'developer']));

        $this->assertTrue(FormSubmissionResource::canViewAny());
        $this->assertFalse(FormSubmissionResource::canCreate());
        $this->assertFalse(FormSubmissionResource::canEdit($report));
        $this->assertFalse(FormSubmissionResource::canDelete($report));
        $this->assertFalse(FormSubmissionResource::canDeleteAny());

        config(['app.off' => ['forms']]);
        $this->assertFalse(FormSubmissionResource::canViewAny());
        $this->assertTrue(tenantOffName(FormSubmissionResource::getSlug()));
    }

    public function test_drafts_stay_hidden_and_the_view_shows_answers_and_history(): void
    {
        $form = $this->form([$approver = $this->member()]);
        $sent = $this->send($form, $reporter = $this->member());
        $draft = $this->draft($form, $this->member());
        $admin = $this->admin(['view']);

        $this->listPage($admin)->assertSuccessful()
            ->assertCanSeeTableRecords([$sent])
            ->assertCanNotSeeTableRecords([$draft])
            ->assertSee($reporter->name)
            ->assertSee($approver->name)
            ->assertActionHidden('allowLateDate');

        $this->viewPage($admin, $sent)->assertSuccessful()
            ->assertSee('site-value')->assertSee('row-value')->assertSee('who-label')->assertSee('ثبت گزارش')
            ->assertActionHidden('sendBack')->assertActionHidden('reopen')
            ->assertActionHidden('cancelReport')->assertActionHidden('fillVacant');

        $this->expectException(ModelNotFoundException::class);
        $this->viewPage($admin, $draft);
    }

    public function test_decisions_apply_only_what_the_screen_showed(): void
    {
        $form = $this->form([$approver = $this->member()]);
        $sent = $this->send($form, $this->member());
        $admin = $this->admin();
        $other = $this->admin();

        $stale = $this->viewPage($admin, $sent)->assertActionVisible('sendBack')->assertActionHidden('reopen');
        $fresh = $this->viewPage($other, $sent);
        $fresh->callAction('sendBack', ['reason' => 'fix it'])->assertHasNoActionErrors()->assertNotified('گزارش برای اصلاح بازگردانده شده است');
        $this->assertSame(FormSubmissionStatus::Returned, $sent->fresh()->status);
        $this->assertSame($sent->fresh()->lock_version, $fresh->get('lockVersion'));

        $this->actingAs($admin);
        $stale->callAction('cancelReport', ['reason' => 'void'])
            ->assertNotified('این فرم هم‌زمان تغییر کرده است. صفحه را تازه کنید و دوباره تلاش کنید.');
        $this->assertSame(FormSubmissionStatus::Returned, $sent->fresh()->status);

        $this->viewPage($admin, $sent)->assertActionHidden('sendBack')
            ->callAction('cancelReport', ['reason' => ''])->assertHasActionErrors(['reason' => 'required']);
        $this->viewPage($admin, $sent)->callAction('cancelReport', ['reason' => 'void'])->assertHasNoActionErrors();
        $this->assertSame(FormSubmissionStatus::Cancelled, $sent->fresh()->status);

        $done = $this->send($form, $this->member());
        $done = $done->transition(FormSubmissionStatus::Approved, ['awaiting' => [], 'decided_at' => now()], $approver, $done->lock_version);
        $this->viewPage($admin, $done)->assertActionHidden('sendBack')
            ->callAction('reopen', ['reason' => 'again'])->assertHasNoActionErrors();
        $this->assertSame(FormSubmissionStatus::Returned, $done->fresh()->status);

        $own = $this->send($form, $admin);
        $this->viewPage($admin, $own)->assertActionHidden('sendBack')->assertActionHidden('cancelReport');
    }

    public function test_a_confirmed_decision_and_a_stale_one_stay_within_their_query_ceilings(): void
    {
        $form = $this->form([$this->member()]);
        $sent = $this->send($form, $this->member());
        [$admin, $other] = [$this->admin(), $this->admin()];
        $stale = $this->viewPage($admin, $sent);
        $fresh = $this->viewPage($other, $sent);

        $measure = function (User $actor, Testable $page, string $action): int {
            $this->actingAs($actor);
            Cache::flush();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $page->callAction($action, ['reason' => 'fix it']);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $counts = ['confirmed' => $measure($other, $fresh, 'sendBack'), 'stale' => $measure($admin, $stale, 'cancelReport')];

        $this->assertSame(FormSubmissionStatus::Returned, $sent->fresh()->status);
        $this->assertLessThanOrEqual(16, $counts['confirmed']);
        $this->assertLessThanOrEqual(13, $counts['stale']);
    }

    public function test_vacant_seat_filter_and_fill(): void
    {
        [$stays, $leaver] = [$this->member(), $this->member()];
        $blocked = $this->send($this->form([$leaver]), $this->member());
        $open = $this->send($this->form([$stays]), $this->member());
        $own = $this->send($this->form([$sender = $this->member()]), $sender);
        $leaver->update(['status' => 'inactive']);
        Cache::flush();
        $admin = $this->admin();

        $this->listPage($admin)
            ->filterTable('vacant_seat')
            ->assertCanSeeTableRecords([$blocked, $own])
            ->assertCanNotSeeTableRecords([$open]);

        $this->viewPage($admin, $open)->assertActionHidden('fillVacant');
        $this->viewPage($this->admin(['view']), $blocked)->assertActionHidden('fillVacant');

        $stale = $this->viewPage($admin, $blocked)->mountAction('fillVacant');
        $leaver->update(['status' => 'active']);
        Cache::flush();
        $stale->callMountedAction();
        $this->assertSame(FormSubmissionStatus::Submitted, $blocked->fresh()->status);
        $leaver->update(['status' => 'inactive']);
        Cache::flush();

        $this->viewPage($admin, $blocked)->assertSee($leaver->name)
            ->callAction('fillVacant')->assertHasNoActionErrors()->assertActionHidden('fillVacant');

        $this->assertSame(FormSubmissionStatus::Approved, $blocked->fresh()->status);
    }

    public function test_late_date_is_stored_for_one_person_and_one_date(): void
    {
        $form = $this->form([$this->member()]);
        $person = $this->member();
        $admin = $this->admin();
        $date = today()->subDays(9)->toDateString();

        $this->listPage($admin)
            ->callAction('allowLateDate', ['form_id' => $form->id, 'person_id' => $person->id, 'date' => $date])
            ->assertHasNoActionErrors()
            ->assertNotified('اجازهٔ ثبت دیرهنگام داده شد');

        $this->assertTrue($form->fresh()->allowsLateDate($person->id, $date));
        $this->assertFalse($form->fresh()->allowsLateDate($admin->id, $date));

        $this->listPage($admin)
            ->callAction('allowLateDate', ['form_id' => $form->id, 'person_id' => $admin->id, 'date' => $date])
            ->assertHasActionErrors(['person_id']);
    }

    public function test_export_and_feed_key_actions(): void
    {
        $form = $this->form([]);
        $this->send($form, $this->member());
        $admin = $this->admin(['view']);

        $url = route('forms.export', ['form' => $form->id, 'table' => 'lines']);

        $this->listPage($admin)
            ->callAction('exportReports', ['form_id' => $form->id, 'table' => 'lines'])
            ->assertHasNoActionErrors()
            ->assertRedirect($url);

        $download = $this->actingAs($admin)->get($url)->assertOk()->assertDownload("form-{$form->id}-lines.csv");
        $this->assertStringContainsString('row-value', $download->streamedContent());

        $this->actingAs($this->admin([]))->get($url)->assertForbidden();
        $this->actingAs($this->member())->get($url)->assertForbidden();
        $this->actingAs($admin)->get(route('forms.export', ['form' => $form->id, 'table' => 'nope']))->assertNotFound();
        config(['app.off' => ['forms']]);
        $this->actingAs($admin)->get($url)->assertNotFound();
        config(['app.off' => []]);

        $this->listPage($admin)->callAction('issueFeedToken', ['form_id' => $form->id])->assertNotified('نشانی و کلید را همین حالا بردارید');
        $this->assertSame(1, $admin->tokens()->count());
        $this->assertSame(0, $admin->mcpTokens()->count());

        $this->listPage($admin)->callAction('revokeFeedTokens', ['form_id' => $form->id])->assertHasNoActionErrors();
        $this->assertSame(0, $admin->tokens()->count());
    }

    public function test_the_query_count_is_the_same_for_one_and_fifty_listed_reports(): void
    {
        $form = $this->form([$leaver = $this->member()]);
        $admin = $this->member(['role' => 'developer']);
        $admin->forceFill(['extra' => ['preferences' => ['records_per_page' => 50]]])->save();
        $marker = "u:budget{$admin->id}";
        $counts = [];

        foreach ([1, 50] as $total) {
            foreach (range(FormSubmission::where('form_id', $form->id)->count() + 1, $total) as $i) {
                FormSubmission::create(['form_id' => $form->id, 'revision_id' => $form->live_id, 'user_id' => $this->member()->id, 'slot_key' => "{$marker}-{$i}", 'status' => FormSubmissionStatus::Submitted, 'awaiting' => [$leaver->id], 'answers' => [], 'submitted_at' => now()->subMinutes($i), 'report_date' => today()]);
            }

            Cache::flush();
            $page = $this->listPage(User::findOrFail($admin->id))->filterTable('form_id', $form->id)->set('tableRecordsPerPage', 50);
            $page->call('$refresh');
            DB::flushQueryLog();
            DB::enableQueryLog();
            $page->call('$refresh');
            $counts[$total] = count(DB::getQueryLog());
            DB::disableQueryLog();
            $this->assertCount($total, $page->instance()->getTableRecords());
        }

        fwrite(STDERR, "\nlist queries: " . json_encode($counts) . "\n");
        $this->assertSame($counts[1], $counts[50]);
    }
}
