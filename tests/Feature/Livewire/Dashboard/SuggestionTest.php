<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Livewire\Dashboard\Suggestion\Actions\MarkImplementationCompleteAction;
use App\Livewire\Dashboard\Suggestion\Detail;
use App\Livewire\Dashboard\Suggestion\Main;
use App\Livewire\Dashboard\Suggestion\Presentation\SuggestionPresenter;
use App\Models\Department;
use App\Models\Profile;
use App\Models\Review;
use App\Models\Suggestion;
use App\Models\User;
use App\Support\SuggestionAccessPolicy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SuggestionTest extends TestCase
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

    private function deptUser(string $dept, string $position): User
    {
        Department::firstOrCreate(['code' => $dept], ['name' => $dept, 'description' => $dept]);
        $user = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $user->id,
            'department_id' => $dept,
            'position' => $position,
        ]);

        return $user;
    }

    private function uniqueDept(string $code): Department
    {
        return Department::firstOrCreate(['code' => $code], ['name' => $code, 'description' => $code]);
    }

    private function makeSuggestion(array $overrides = []): Suggestion
    {
        $author = $overrides['user_id'] ?? User::factory()->create(['status' => 'active'])->id;

        return Suggestion::factory()->create(array_merge([
            'title' => 'Probe ' . uniqid(),
            'description' => 'Baseline description for the probe suggestion.',
            'departments' => [],
            'purpose' => ['cost'],
            'rule' => ['simplify'],
            'stage' => 'pending',
            'self_fill' => false,
            'abort' => false,
            'user_id' => $author,
        ], $overrides));
    }

    public function test_detail_view_sanitizes_description_html_but_preserves_safe_formatting()
    {
        $author = $this->deptUser('PS', 'expert');
        $suggestion = $this->makeSuggestion([
            'user_id' => $author->id,
            'description' => '<p>Safe <strong>bold</strong> text</p><script>alert(1)</script>',
        ]);

        Livewire::actingAs($author)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->assertSee('<strong>bold</strong>', false)
            ->assertDontSee('<script', false)
            ->assertDontSee('alert(1)', false);
    }

    public function test_suggestion_module_crud_lifecycle()
    {
        $author = $this->deptUser('PS', 'expert');
        $reviewer = $this->deptUser('TST', 'expert');
        $ceo = $this->deptUser('MA', 'ceo');

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'Tinker CRUD probe')
            ->set('form.descriptionSelf', 'Minimal description for automated probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['TST'])
            ->set('form.selfFill', true)
            ->set('form.feedbackTeam', 'agree')
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'Tinker CRUD probe')->firstOrFail();
        $this->assertSame('dept_remarks', $suggestion->stage);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($reviewer)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'agree')
            ->set('feedbackForm.comment', 'Looks fine from TST.')
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $suggestion->refresh();
        $this->assertSame('awaiting_decision', $suggestion->stage);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.decisionComment', 'Approved.')
            ->set('decisionForm.referralDepts', ['TST'])
            ->set('decisionForm.referralActions', 'Implement it.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $suggestion->refresh();
        $this->assertSame('accepted', $suggestion->stage);
        $this->assertSame('Approved.', $suggestion->comments);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($reviewer)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->call('markComplete')
            ->assertHasNoErrors();

        $suggestion->refresh();
        $this->assertSame('closed', $suggestion->stage);

        Livewire::withoutLazyLoading();
        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('search', 'Tinker CRUD probe')
            ->assertViewHas('rules');
    }

    public function test_create_suggestion_blocks_ma_injection_into_stakeholder_departments()
    {
        $this->uniqueDept('MA');
        $author = $this->deptUser('PS', 'expert');

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'MA injection probe')
            ->set('form.descriptionSelf', 'Minimal description for MA injection probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['MA'])
            ->set('form.selfFill', true)
            ->set('form.feedback', ['MA' => 'agree'])
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'MA injection probe')->firstOrFail();
        $this->assertNotContains('MA', $suggestion->departments);
        $this->assertNull(
            Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first()
        );
    }

    public function test_create_suggestion_rejects_unknown_department_code()
    {
        $author = $this->deptUser('PS', 'expert');

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'Fake dept probe')
            ->set('form.descriptionSelf', 'Minimal description for fake dept probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['ZZ'])
            ->call('submit')
            ->assertHasErrors(['form.departments.0']);

        $this->assertSame(0, Suggestion::where('title', 'Fake dept probe')->count());
    }

    public function test_open_create_resets_form_and_sets_panel_to_create()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Stale title')
            ->call('openCreate')
            ->assertSet('panel', 'create')
            ->assertSet('selectedId', null)
            ->assertSet('form.title', '');
    }

    public function test_select_suggestion_sets_selected_id_and_panel_to_detail()
    {
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['departments' => ['TST']]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->call('selectSuggestion', $suggestion->id)
            ->assertSet('selectedId', $suggestion->id)
            ->assertSet('panel', 'detail');
    }

    public function test_load_more_increments_per_page_by_ten()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSet('perPage', 5)
            ->call('loadMore')
            ->assertSet('perPage', 15)
            ->call('loadMore')
            ->assertSet('perPage', 25);
    }

    public function test_per_page_is_locked_and_never_exceeds_100()
    {
        $user = $this->deptUser('TST', 'expert');

        $component = Livewire::actingAs($user)->test(Main::class);

        foreach (range(1, 12) as $ignored) {
            $component->call('loadMore');
        }

        $component->assertSet('perPage', 100);

        $this->expectException(CannotUpdateLockedPropertyException::class);
        $component->set('perPage', 500);
    }

    private function visibilityFixture(): array
    {
        $submitter = $this->deptUser('SUBD', 'expert');
        $listed = $this->deptUser('LSTD', 'expert');
        $referred = $this->deptUser('REFD', 'expert');
        $outsider = $this->deptUser('OUTD', 'expert');
        $ceo = $this->deptUser('MA', 'ceo');

        $suggestion = $this->makeSuggestion([
            'user_id' => $submitter->id,
            'departments' => ['SUBD', 'LSTD'],
            'stage' => 'accepted',
            'title' => 'VisibilityProbe ' . uniqid(),
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id,
            'department_id' => 'MA',
            'feedback' => 'agree',
            'referral' => ['REFD'],
            'user_id' => $ceo->id,
        ]);

        return [$suggestion->load('reviews'), $submitter, $listed, $referred, $outsider, $ceo];
    }

    public function test_can_view_true_for_submitter_listed_department_referred_department_and_senior()
    {
        [$suggestion, $submitter, $listed, $referred, , $ceo] = $this->visibilityFixture();

        $this->assertTrue(SuggestionAccessPolicy::canView($suggestion, $submitter));
        $this->assertTrue(SuggestionAccessPolicy::canView($suggestion, $listed));
        $this->assertTrue(SuggestionAccessPolicy::canView($suggestion, $referred));
        $this->assertTrue(SuggestionAccessPolicy::canView($suggestion, $ceo));
    }

    public function test_can_view_false_for_an_outsider_and_for_a_null_suggestion()
    {
        [$suggestion, , , , $outsider] = $this->visibilityFixture();

        $this->assertFalse(SuggestionAccessPolicy::canView($suggestion, $outsider));
        $this->assertFalse(SuggestionAccessPolicy::canView(null, $outsider));
        $this->assertFalse(SuggestionAccessPolicy::canView($suggestion, null));
    }

    public function test_scope_visible_to_agrees_with_can_view_for_every_actor()
    {
        [$suggestion, $submitter, $listed, $referred, $outsider, $ceo] = $this->visibilityFixture();

        foreach ([$submitter, $listed, $referred, $outsider, $ceo] as $actor) {
            $this->assertSame(
                SuggestionAccessPolicy::canView($suggestion, $actor),
                Suggestion::visibleTo($actor)->whereKey($suggestion->id)->exists(),
                'scope and policy disagree for user ' . $actor->id
            );
        }
    }

    public function test_list_and_title_count_hide_suggestions_of_other_departments()
    {
        [$suggestion, , , , $outsider] = $this->visibilityFixture();

        $component = Livewire::actingAs($outsider)->test(Main::class);
        $page = $component->instance()->suggestions;

        $this->assertNull($page->getCollection()->firstWhere('id', $suggestion->id));
        $this->assertSame(Suggestion::visibleTo($outsider)->count(), $page->total());
    }

    public function test_list_search_cannot_reach_a_suggestion_of_another_department()
    {
        [$suggestion, , , , $outsider] = $this->visibilityFixture();
        $serial = (new SuggestionPresenter($suggestion))->serial();

        $component = Livewire::actingAs($outsider)->test(Main::class);

        foreach ([$suggestion->title, $serial] as $term) {
            $ids = $component->set('search', $term)->instance()->suggestions->getCollection()->pluck('id')->all();
            $this->assertNotContains($suggestion->id, $ids);
        }
    }

    public function test_focus_record_refuses_a_suggestion_the_user_may_not_view()
    {
        [$suggestion, , , , $outsider] = $this->visibilityFixture();

        Livewire::actingAs($outsider)
            ->test(Main::class)
            ->call('focusRecord', $suggestion->id)
            ->assertSet('selectedId', null)
            ->assertSet('panel', 'empty');
    }

    public function test_detail_shows_the_gone_notice_and_writes_nothing_for_a_forged_suggestion_id()
    {
        [$suggestion, , , , $outsider] = $this->visibilityFixture();
        $before = Review::where('suggestion_id', $suggestion->id)->count();

        Livewire::actingAs($outsider)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->assertViewIs('livewire.dashboard.suggestion.detail.gone')
            ->set('feedbackForm.feedback', 'agree')
            ->call('submitFeedback')
            ->set('decisionForm.decision', 'rejected')
            ->call('submitDecision')
            ->call('markComplete');

        $this->assertSame($before, Review::where('suggestion_id', $suggestion->id)->count());
        $this->assertNull(Review::where('suggestion_id', $suggestion->id)->where('department_id', 'OUTD')->first());
    }

    public function test_can_submit_false_for_ma_mg_and_deptless_true_otherwise()
    {
        $this->assertFalse(SuggestionAccessPolicy::canSubmit($this->deptUser('MA', 'manager')));
        $this->assertFalse(SuggestionAccessPolicy::canSubmit($this->deptUser('MG', 'manager')));
        $this->assertFalse(SuggestionAccessPolicy::canSubmit(User::factory()->create(['status' => 'active'])));
        $this->assertFalse(SuggestionAccessPolicy::canSubmit(null));
        $this->assertTrue(SuggestionAccessPolicy::canSubmit($this->deptUser('TST', 'expert')));
    }

    public function test_open_create_is_refused_when_the_user_may_not_submit()
    {
        Livewire::actingAs($this->deptUser('MG', 'manager'))
            ->test(Main::class)
            ->call('openCreate')
            ->assertSet('panel', 'empty');
    }

    private function awaitingDecision(): array
    {
        Auth::logout();
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $ceo->id,
        ]);

        return [$ceo, $suggestion];
    }

    public function test_decision_comment_required_for_rejected_and_under_review_optional_for_accepted()
    {
        [$ceo, $suggestion] = $this->awaitingDecision();

        foreach (['rejected', 'under_review'] as $decision) {
            $component = Livewire::actingAs($ceo)
                ->test(Detail::class, ['suggestionId' => $suggestion->id])
                ->set('decisionForm.decision', $decision)
                ->call('submitDecision')
                ->assertHasErrors(['decisionForm.decisionComment' => 'required_if']);

            $this->assertSame(
                'برای رد یا نیاز به تکمیل، دلیل را در توضیح تصمیم بنویسید.',
                $component->errors()->first('decisionForm.decisionComment')
            );
        }

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->call('submitDecision')
            ->assertHasNoErrors(['decisionForm.decisionComment']);
    }

    public function test_referral_actions_required_when_referral_departments_are_chosen()
    {
        [$ceo, $suggestion] = $this->awaitingDecision();

        $component = Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.referralDepts', ['TST'])
            ->call('submitDecision')
            ->assertHasErrors(['decisionForm.referralActions' => 'required']);

        $this->assertSame(
            'برای ارجاع به واحدها، کارهای لازم برای اجرا را بنویسید.',
            $component->errors()->first('decisionForm.referralActions')
        );

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->call('submitDecision')
            ->assertHasNoErrors(['decisionForm.referralActions']);
    }

    public function test_feedback_comment_required_only_for_disagree()
    {
        $this->uniqueDept('TST');
        $head = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        $component = Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'disagree')
            ->call('submitFeedback')
            ->assertHasErrors(['feedbackForm.comment' => 'required_if']);

        $this->assertSame(
            'برای مخالفت، دلیل را در توضیح بنویسید.',
            $component->errors()->first('feedbackForm.comment')
        );

        Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'agree')
            ->call('submitFeedback')
            ->assertHasNoErrors();
    }

    public function test_text_fields_over_their_limit_are_rejected()
    {
        $this->uniqueDept('TST');
        $author = $this->deptUser('PS', 'expert');

        $main = Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'Limit probe')
            ->set('form.descriptionSelf', str_repeat('a', 10001))
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['TST'])
            ->set('form.selfFill', true)
            ->set('form.descriptionTeam', str_repeat('a', 2001))
            ->set('form.descriptionDepts', ['TST' => str_repeat('a', 2001)])
            ->call('submit')
            ->assertHasErrors([
                'form.descriptionSelf' => 'max',
                'form.descriptionTeam' => 'max',
                'form.descriptionDepts.TST' => 'max',
            ]);

        $this->assertSame(0, Suggestion::where('title', 'Limit probe')->count());
        $this->assertStringContainsString('۱۰٬۰۰۰', $main->errors()->first('form.descriptionSelf'));

        [$ceo, $suggestion] = $this->awaitingDecision();

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.decisionComment', str_repeat('a', 2001))
            ->set('decisionForm.referralDepts', ['TST'])
            ->set('decisionForm.referralActions', str_repeat('a', 2001))
            ->call('submitDecision')
            ->assertHasErrors([
                'decisionForm.decisionComment' => 'max',
                'decisionForm.referralActions' => 'max',
            ]);

        $head = $this->deptUser('TST', 'expert');
        $pending = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $pending->id])
            ->set('feedbackForm.feedback', 'agree')
            ->set('feedbackForm.comment', str_repeat('a', 2001))
            ->call('submitFeedback')
            ->assertHasErrors(['feedbackForm.comment' => 'max']);
    }

    public function test_array_fields_reject_non_scalar_and_unknown_items()
    {
        $this->uniqueDept('TST');
        $author = $this->deptUser('PS', 'expert');

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.departments', [['x'], 'TST'])
            ->assertSet('form.departments', ['TST']);

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'Array probe')
            ->set('form.descriptionSelf', 'Valid description for the array probe.')
            ->set('form.purpose', ['cost', 'nope'])
            ->set('form.rule', ['simplify', 'simplify'])
            ->set('form.departments', ['ZZ'])
            ->set('form.selfFill', true)
            ->set('form.feedback', ['TST' => 'hacked'])
            ->call('submit')
            ->assertHasErrors([
                'form.purpose.1' => 'in',
                'form.rule.0' => 'distinct',
                'form.departments.0' => 'in',
                'form.feedback.TST' => 'in',
            ]);

        [$ceo, $suggestion] = $this->awaitingDecision();

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.referralDepts', ['MA'])
            ->call('submitDecision')
            ->assertHasErrors(['decisionForm.referralDepts.0' => 'in']);
    }

    public function test_referral_to_a_unit_headed_by_a_top_executive_is_refused()
    {
        $this->deptUser('TPX', 'chairman');
        [$ceo, $suggestion] = $this->awaitingDecision();

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.referralDepts', ['TPX'])
            ->set('decisionForm.referralActions', 'Implement it.')
            ->call('submitDecision')
            ->assertHasErrors(['decisionForm.referralDepts']);

        $this->assertSame('awaiting_decision', $suggestion->fresh()->stage);
    }

    public function test_decision_must_be_one_of_the_three_options()
    {
        [$ceo, $suggestion] = $this->awaitingDecision();

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'hacked')
            ->call('submitDecision')
            ->assertHasErrors(['decisionForm.decision' => 'in']);

        $this->assertNull(Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first());
    }

    public function test_mark_complete_rechecks_on_the_locked_row_and_refuses_a_stale_model()
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $head = $this->deptUser('TST', 'manager');
        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['TST'], 'user_id' => $ceo->id,
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $head->id,
        ]);

        $this->actingAs($head);
        $stale = Suggestion::with('reviews')->findOrFail($suggestion->id);

        DB::table('reviews')->where('suggestion_id', $suggestion->id)->where('department_id', 'TST')->update(['complete' => true]);

        try {
            app(MarkImplementationCompleteAction::class)->execute($stale);
            $this->fail('A stale model must be refused on the locked row.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $this->assertSame('accepted', $suggestion->refresh()->stage);
    }

    public function test_create_panel_renders_the_shared_attach_and_locks_submit_while_uploading()
    {
        Livewire::actingAs($this->deptUser('TST', 'expert'))
            ->test(Main::class)
            ->call('openCreate')
            ->assertSee('id="suggestion-attachment"', false)
            ->assertSee('attach(', false)
            ->assertSee('x-bind:disabled="uploading"', false)
            ->assertSeeHtml('wire:key="forms-form.rule-checks"')
            ->assertSeeHtml('wire:key="forms-form.purpose-checks"')
            ->assertSeeHtml('value="simplify"')
            ->assertDontSeeHtml('<x-ui.');
    }

    public function test_detail_feedback_and_decision_use_the_shared_radio()
    {
        $this->uniqueDept('TST');
        $head = $this->deptUser('TST', 'expert');
        $pending = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $pending->id])
            ->assertSee('name="feedbackForm.feedback"', false)
            ->assertDontSee('has-[:checked]:scale', false);

        [$ceo, $suggestion] = $this->awaitingDecision();

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->assertSee('name="decisionForm.decision"', false)
            ->assertDontSee('has-[:checked]:scale', false);
    }

    public function test_serial_matches_the_format_the_list_search_accepts()
    {
        $author = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['user_id' => $author->id, 'title' => 'SerialFormatProbe']);
        $serial = (new SuggestionPresenter($suggestion))->serial();

        $this->assertSame(
            'SN-' . $suggestion->created_at->format('Ymd') . '-' . str_pad((string) $suggestion->id, 6, '0', STR_PAD_LEFT),
            $serial
        );

        $ids = Livewire::actingAs($author)
            ->test(Main::class)
            ->set('search', $serial)
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertSame([$suggestion->id], $ids);
    }

    public function test_workflow_steps_carry_no_border_ring_or_pulse()
    {
        $forbidden = '/(^|\s)(border|ring|shadow|animate-|scale-|hover:|group-hover:)/';

        foreach (array_keys(Suggestion::STAGES) as $stage) {
            $suggestion = $this->makeSuggestion(['stage' => $stage]);
            $presenter = new SuggestionPresenter($suggestion->load('reviews'));

            foreach ($presenter->workflowItems() as $item) {
                foreach (['badge_classes', 'icon_classes', 'card_classes', 'title_classes'] as $key) {
                    $this->assertDoesNotMatchRegularExpression($forbidden, $item[$key], $stage . ' ' . $key);
                }
            }
        }
    }

    public function test_detail_resolves_department_labels_without_loading_review_relations()
    {
        $this->uniqueDept('TST');
        $head = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'user_id' => $head->id,
        ]);

        $label = Department::getCachedModels()->get('TST')?->displayLabel();
        $this->assertNotNull($label);

        $component = Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->assertSee($label);

        $component->instance()->suggestion->reviews->each(function (Review $review) {
            $this->assertFalse($review->relationLoaded('department'));
            $this->assertFalse($review->relationLoaded('user'));
        });
    }

    public function test_submit_creates_suggestion_and_dispatches_success_toast_and_resets_panel()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Toast probe title')
            ->set('form.descriptionSelf', 'Valid description for the toast probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('panel', 'empty')
            ->assertDispatched('toast', message: 'پیشنهاد با موفقیت ثبت شد.', type: 'success');

        $this->assertNotNull(Suggestion::where('title', 'Toast probe title')->first());
    }

    public function test_submit_validates_title_required()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', '')
            ->set('form.descriptionSelf', 'Valid description for the validation probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasErrors(['form.title']);
    }

    public function test_failed_submit_points_to_the_first_invalid_field_with_an_error_toast()
    {
        Livewire::actingAs($this->deptUser('TST', 'expert'))
            ->test(Main::class)
            ->call('submit')
            ->assertDispatched('form-invalid', field: 'form.title')
            ->assertDispatched('toast', type: 'error');
    }

    public function test_live_validation_of_a_single_field_does_not_announce_the_form()
    {
        Livewire::actingAs($this->deptUser('TST', 'expert'))
            ->test(Main::class)
            ->set('form.title', 'x')
            ->assertHasErrors(['form.title'])
            ->assertNotDispatched('form-invalid');
    }

    public function test_submit_validates_description_min_ten_chars()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Valid title')
            ->set('form.descriptionSelf', 'short')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasErrors(['form.descriptionSelf']);
    }

    public function test_submit_validates_purpose_required()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Valid title')
            ->set('form.descriptionSelf', 'Valid description for the validation probe.')
            ->set('form.purpose', [])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasErrors(['form.purpose']);
    }

    public function test_submit_validates_rule_required()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Valid title')
            ->set('form.descriptionSelf', 'Valid description for the validation probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', [])
            ->call('submit')
            ->assertHasErrors(['form.rule']);
    }

    public function test_submit_merges_auth_department_into_departments()
    {
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Merge dept probe')
            ->set('form.descriptionSelf', 'Valid description for the merge probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['OTHER'])
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'Merge dept probe')->firstOrFail();
        $this->assertSame(['TST', 'OTHER'], $suggestion->departments);
    }

    public function test_submit_creates_blank_home_dept_review_when_self_fill_false_and_not_manager()
    {
        $this->uniqueDept('TST');
        $manager = User::factory()->create(['status' => 'active']);
        Profile::factory()->create(['user_id' => $manager->id, 'department_id' => 'TST', 'position' => 'manager']);
        $expert = User::factory()->create(['status' => 'active']);
        Profile::factory()->create(['user_id' => $expert->id, 'department_id' => 'TST', 'position' => 'expert']);

        Livewire::actingAs($expert)
            ->test(Main::class)
            ->set('form.title', 'No reviews probe')
            ->set('form.descriptionSelf', 'Valid description for the no-reviews probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'No reviews probe')->firstOrFail();
        $reviews = Review::where('suggestion_id', $suggestion->id)->get();

        $this->assertCount(1, $reviews);
        $this->assertSame('TST', $reviews->first()->department_id);
        $this->assertSame('unknown', $reviews->first()->feedback);
        $this->assertSame('team_remarks', $suggestion->stage);
    }

    public function test_submit_creates_manager_agree_review_when_dept_head()
    {
        $user = $this->deptUser('HEAD', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Manager self-create probe')
            ->set('form.descriptionSelf', 'Valid description for the manager probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'Manager self-create probe')->firstOrFail();
        $review = Review::where('suggestion_id', $suggestion->id)->first();
        $this->assertNotNull($review);
        $this->assertSame('agree', $review->feedback);
    }

    public function test_search_filters_by_title()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'AlphaUniqueTokenProbe', 'user_id' => $user->id]);
        $other = $this->makeSuggestion(['title' => 'BetaUniqueTokenProbe', 'user_id' => $user->id]);

        $results = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'AlphaUniqueTokenProbe')
            ->instance()->suggestions->getCollection();

        $this->assertNotNull($results->firstWhere('id', $match->id));
        $this->assertNull($results->firstWhere('id', $other->id));
    }

    public function test_search_filters_by_serial_number()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'SerialMatchProbe', 'user_id' => $user->id]);
        $other = $this->makeSuggestion(['title' => 'SerialOtherProbe', 'user_id' => $user->id]);
        $serial = 'SN-' . $match->created_at->format('Ymd') . '-' . str_pad($match->id, 6, '0', STR_PAD_LEFT);

        $results = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', $serial)
            ->instance()->suggestions->getCollection();

        $this->assertNotNull($results->firstWhere('id', $match->id));
        $this->assertNull($results->firstWhere('id', $other->id));
    }

    public function test_search_by_full_serial_with_lpad_padded_id_finds_the_suggestion()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'FullSerialProbe', 'user_id' => $user->id]);
        $control = $this->makeSuggestion(['title' => 'FullSerialControlProbe', 'user_id' => $user->id]);
        DB::table('suggestions')->where('id', $match->id)->update(['created_at' => '2037-05-04 12:30:00']);

        $serial = 'SN-20370504-' . str_pad((string) $match->id, 6, '0', STR_PAD_LEFT);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', $serial)
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertSame([$match->id], $ids);
        $this->assertNotContains($control->id, $ids);
    }

    public function test_search_by_partial_date_prefix_finds_the_suggestion()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'PartialDateProbe', 'user_id' => $user->id]);
        $control = $this->makeSuggestion(['title' => 'PartialDateControlProbe', 'user_id' => $user->id]);
        DB::table('suggestions')->where('id', $match->id)->update(['created_at' => '2037-05-04 12:30:00']);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'SN-2037')
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertSame([$match->id], $ids);
        $this->assertNotContains($control->id, $ids);
    }

    public function test_search_by_serial_typed_with_persian_digits_finds_the_suggestion()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'PersianDigitSerialProbe', 'user_id' => $user->id]);
        $control = $this->makeSuggestion(['title' => 'PersianDigitSerialControlProbe', 'user_id' => $user->id]);
        DB::table('suggestions')->where('id', $match->id)->update(['created_at' => '2037-05-04 12:30:00']);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'SN-۲۰۳۷')
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertSame([$match->id], $ids);
        $this->assertNotContains($control->id, $ids);
    }

    public function test_search_sn_without_digits_still_matches_via_fallback_branch()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'FallbackSerialProbe', 'user_id' => $user->id]);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', '-' . str_pad((string) $match->id, 6, '0', STR_PAD_LEFT))
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertContains($match->id, $ids);
    }

    public function test_search_by_title_substring_still_matches()
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'SubstringTokenProbeZQ', 'user_id' => $user->id]);
        $control = $this->makeSuggestion(['title' => 'UnrelatedControlProbe', 'user_id' => $user->id]);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'stringTokenProbe')
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertContains($match->id, $ids);
        $this->assertNotContains($control->id, $ids);
    }

    public function test_search_with_single_zero_character_does_not_filter_due_to_falsy_truthiness_check()
    {
        $user = $this->deptUser('TST', 'expert');
        $withZero = $this->makeSuggestion(['title' => 'Has0TokenProbe', 'user_id' => $user->id]);
        $withoutZero = $this->makeSuggestion(['title' => 'NoZeroMatchProbe', 'user_id' => $user->id]);

        $component = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', '0');

        $component->call('loadMore')->call('loadMore');
        $results = $component->instance()->suggestions->getCollection();

        $this->assertNotNull($results->firstWhere('id', $withoutZero->id), 'PHP falsy "0" skips the when() guard so the title filter is a no-op (masked here by serials always containing "0")');
        $this->assertNotNull($results->firstWhere('id', $withZero->id));
    }

    public function test_updated_search_resets_page_to_one()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->call('nextPage')
            ->assertSet('paginators.page', 2)
            ->set('search', 'anything')
            ->assertSet('paginators.page', 1);
    }

    public function test_focus_record_selects_existing_suggestion()
    {
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['departments' => ['TST']]);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->call('focusRecord', $suggestion->id)
            ->assertSet('selectedId', $suggestion->id)
            ->assertSet('panel', 'detail');
    }

    public function test_focus_record_ignores_nonexistent_suggestion()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->call('focusRecord', 99999999)
            ->assertSet('selectedId', null)
            ->assertSet('panel', 'empty');
    }

    public function test_available_departments_excludes_auth_dept_and_ma()
    {
        $this->uniqueDept('TST2');
        $user = $this->deptUser('TST', 'expert');

        $available = Livewire::actingAs($user)
            ->test(Main::class)
            ->instance()->availableDepartments;

        $this->assertArrayNotHasKey('TST', $available);
        $this->assertArrayNotHasKey('MA', $available);
        $this->assertArrayHasKey('TST2', $available);
    }

    public function test_top_contributors_ranks_by_accepted_then_total()
    {
        $author = User::factory()->create(['status' => 'active']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'accepted']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'accepted']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'accepted']);
        $viewer = User::factory()->create(['status' => 'active']);

        $top = Livewire::actingAs($viewer)
            ->test(Main::class)
            ->instance()->topContributors;

        $this->assertSame($author->id, $top->first()->user_id);
        $this->assertSame(3, (int) $top->first()->accepted_suggestions);
    }

    public function test_top_contributors_refresh_as_soon_as_a_suggestion_is_saved()
    {
        $ceiling = (int) Suggestion::query()
            ->whereIn('stage', ['accepted', 'closed'])
            ->selectRaw('count(*) as c')
            ->groupBy('user_id')
            ->orderByDesc('c')
            ->value('c');

        $first = User::factory()->create(['status' => 'active']);
        foreach (range(0, $ceiling) as $i) {
            $this->makeSuggestion(['user_id' => $first->id, 'stage' => 'accepted']);
        }
        $viewer = User::factory()->create(['status' => 'active']);

        $this->assertSame($first->id, Livewire::actingAs($viewer)->test(Main::class)->instance()->topContributors->first()->user_id);

        $second = User::factory()->create(['status' => 'active']);
        foreach (range(0, $ceiling + 1) as $i) {
            $this->makeSuggestion(['user_id' => $second->id, 'stage' => 'accepted']);
        }

        $this->assertSame($second->id, Livewire::actingAs($viewer)->test(Main::class)->instance()->topContributors->first()->user_id);
    }

    public function test_suggestions_aggregates_review_counts()
    {
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['title' => 'CountAggregatorProbe', 'departments' => ['TST']]);
        Review::factory()->create(['suggestion_id' => $suggestion->id, 'department_id' => 'TST', 'feedback' => 'agree', 'user_id' => $user->id]);
        Review::factory()->create(['suggestion_id' => $suggestion->id, 'department_id' => 'IT', 'feedback' => 'agree', 'user_id' => $user->id]);
        Review::factory()->create(['suggestion_id' => $suggestion->id, 'department_id' => 'HR', 'feedback' => 'disagree', 'user_id' => $user->id]);

        $item = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'CountAggregatorProbe')
            ->instance()->suggestions->getCollection()->firstWhere('id', $suggestion->id);

        $this->assertNotNull($item);
        $this->assertSame(2, (int) $item->agree_count);
        $this->assertSame(1, (int) $item->disagree_count);
        $this->assertSame(0, (int) $item->neutral_count);
    }

    public function test_empty_state_when_search_has_no_matches()
    {
        $user = $this->deptUser('TST', 'expert');

        $results = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'ZZNoMatchTokenXYZ999')
            ->assertSeeHtml('wire:key="suggestion-list-empty"')
            ->instance()->suggestions->getCollection();

        $this->assertTrue($results->isEmpty());
    }

    public function test_can_give_feedback_true_for_dept_head_in_dept_remarks_without_review()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertTrue($can);
    }

    public function test_can_give_feedback_false_for_ceo()
    {
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['MA']]);

        $can = Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertFalse($can);
    }

    public function test_can_give_feedback_false_when_stage_is_not_dept_remarks()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'pending', 'departments' => ['TST']]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertFalse($can);
    }

    public function test_can_give_feedback_false_when_dept_not_listed()
    {
        $this->uniqueDept('TST');
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['OTHER']]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertFalse($can);
    }

    public function test_can_decide_true_for_ceo_in_awaiting_decision()
    {
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $can = Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;

        $this->assertTrue($can);
    }

    public function test_can_decide_false_for_non_ceo()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;

        $this->assertFalse($can);
    }

    public function test_can_decide_false_when_stage_not_awaiting_decision()
    {
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        $can = Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;

        $this->assertFalse($can);
    }

    public function test_can_mark_complete_true_for_referred_dept_with_incomplete_review()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['TST'], 'complete' => false, 'user_id' => $user->id,
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $user->id,
        ]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canMarkComplete;

        $this->assertTrue($can);
    }

    public function test_can_mark_complete_false_for_non_referred_dept()
    {
        $this->uniqueDept('TST');
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['OTHER'], 'complete' => false, 'user_id' => $user->id,
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $user->id,
        ]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canMarkComplete;

        $this->assertFalse($can);
    }

    public function test_can_mark_complete_false_when_review_already_complete()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['TST'], 'complete' => false, 'user_id' => $user->id,
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => true, 'user_id' => $user->id,
        ]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canMarkComplete;

        $this->assertFalse($can);
    }

    public function test_submit_feedback_creates_review_and_syncs_stage_to_awaiting_decision()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'agree')
            ->set('feedbackForm.comment', 'Agreed from TST.')
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $review = Review::where('suggestion_id', $suggestion->id)->first();
        $this->assertNotNull($review);
        $this->assertSame('agree', $review->feedback);
        $this->assertSame('awaiting_decision', $suggestion->refresh()->stage);
    }

    public function test_submit_decision_accepted_creates_ma_review_with_referral_and_syncs_stage()
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $this->deptUser('TST', 'manager');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $ceo->id,
        ]);

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.decisionComment', 'Approved by CEO.')
            ->set('decisionForm.referralDepts', ['TST'])
            ->set('decisionForm.referralActions', 'Implement it.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $maReview = Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first();
        $this->assertNotNull($maReview);
        $this->assertSame(['TST'], $maReview->referral);
        $this->assertSame('accepted', $suggestion->refresh()->stage);
    }

    public function test_submit_decision_rejected_creates_ma_review_and_syncs_stage_to_rejected()
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $ceo->id,
        ]);

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'rejected')
            ->set('decisionForm.decisionComment', 'Rejected by CEO.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame('Rejected by CEO.', $suggestion->refresh()->comments);

        $maReview = Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first();
        $this->assertNotNull($maReview);
        $this->assertSame('disagree', $maReview->feedback);
        $this->assertNull($maReview->referral);
        $this->assertSame('rejected', $suggestion->refresh()->stage);
    }

    public function test_submit_decision_under_review_creates_ma_review_and_syncs_stage_to_under_review()
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $ceo->id,
        ]);

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'under_review')
            ->set('decisionForm.decisionComment', 'Needs more info.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $maReview = Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first();
        $this->assertNotNull($maReview);
        $this->assertSame('incomplete', $maReview->feedback);
        $this->assertSame('under_review', $suggestion->refresh()->stage);
    }

    public function test_submit_decision_aborts_403_for_non_ceo()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'manager');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'rejected')
            ->call('submitDecision')
            ->assertStatus(403);

        $this->assertNull(Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first());
    }

    public function test_submit_feedback_aborts_403_when_stage_not_dept_remarks()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'agree')
            ->call('submitFeedback')
            ->assertStatus(403);
    }

    public function test_mark_complete_sets_review_complete_and_syncs_stage_to_closed()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['TST'], 'complete' => false, 'user_id' => $user->id,
        ]);
        $deptReview = Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->call('markComplete')
            ->assertHasNoErrors();

        $this->assertTrue($deptReview->refresh()->complete);
        $this->assertSame('closed', $suggestion->refresh()->stage);
    }

    public function test_mark_complete_silently_refuses_non_referred_dept()
    {
        $this->uniqueDept('TST');
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['OTHER'], 'complete' => false, 'user_id' => $user->id,
        ]);
        $deptReview = Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->call('markComplete')
            ->assertHasNoErrors();

        $this->assertFalse($deptReview->refresh()->complete);
    }

    public function test_my_review_returns_review_for_auth_user_department()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);
        $review = Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'user_id' => $user->id,
        ]);

        $my = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->myReview;

        $this->assertNotNull($my);
        $this->assertSame($review->id, $my->id);
    }

    public function test_my_review_does_not_crash_when_profile_department_is_orphaned()
    {
        $code = 'GHOST' . substr(uniqid(), -4);
        $this->uniqueDept($code);
        $user = User::factory()->create(['status' => 'active']);
        Profile::factory()->create([
            'user_id' => $user->id,
            'department_id' => $code,
            'position' => 'expert',
        ]);

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('departments')->where('code', $code)->delete();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => [$code]]);

        $my = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->myReview;

        $this->assertNull($my);
    }

    public function test_can_give_feedback_true_for_dept_head_in_team_remarks_for_home_department()
    {
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST', 'OTHER']]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertTrue($can);
    }

    public function test_can_give_feedback_false_for_non_home_dept_at_team_remarks()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('OTHER', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST', 'OTHER']]);

        $can = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertFalse($can);
    }

    public function test_submit_feedback_at_team_remarks_advances_stage_to_dept_remarks()
    {
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST', 'OTHER']]);

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'agree')
            ->set('feedbackForm.comment', 'Home dept agrees.')
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $this->assertSame('dept_remarks', $suggestion->refresh()->stage);
    }

    public function test_can_give_feedback_false_for_chairman_position()
    {
        $this->uniqueDept('TST');
        $chairman = $this->deptUser('TST', 'chairman');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST']]);

        $can = Livewire::actingAs($chairman)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;

        $this->assertFalse($can);
    }

    public function test_can_decide_true_for_chairman_position()
    {
        $chairman = $this->deptUser('TST', 'chairman');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $can = Livewire::actingAs($chairman)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;

        $this->assertTrue($can);
    }

    public function test_can_decide_false_for_ma_manager_when_chairman_exists()
    {
        $this->deptUser('OTHER', 'chairman');
        $maManager = $this->deptUser('MA', 'manager');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $can = Livewire::actingAs($maManager)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;

        $this->assertFalse($can);
    }

    public function test_can_decide_true_for_ma_manager_fallback_when_no_active_chairman_or_ceo_exists()
    {
        User::whereHas('profile', fn($q) => $q->whereIn('position', ['chairman', 'ceo']))
            ->update(['status' => 'inactive']);

        $maManager = $this->deptUser('MA', 'manager');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $can = Livewire::actingAs($maManager)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;

        $this->assertTrue($can);
    }

    public function test_sync_stage_works_without_authenticated_user()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'user_id' => $user->id,
        ]);

        $this->assertNull(Auth::user());
        $suggestion->load('reviews')->syncStage();

        $this->assertSame('awaiting_decision', $suggestion->refresh()->stage);
    }

    public function test_attention_required_true_for_home_dept_head_at_team_remarks_false_for_other_dept()
    {
        $home = $this->deptUser('TST', 'expert');
        $other = $this->deptUser('OTHER', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST', 'OTHER']]);

        $this->assertTrue(Suggestion::requiresAttentionFor($suggestion, $home));
        $this->assertFalse(Suggestion::requiresAttentionFor($suggestion, $other));
    }

    public function test_attention_required_false_for_chairman_at_team_remarks()
    {
        $chairman = $this->deptUser('TST', 'chairman');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST']]);

        $this->assertFalse(Suggestion::requiresAttentionFor($suggestion, $chairman));
    }

    public function test_attention_required_scope_includes_a_senior_decision_maker_without_a_department()
    {
        $this->uniqueDept('TST');
        $chairman = $this->deptUser('TST', 'chairman');
        $chairman->profile->forceFill(['department_id' => ''])->save();
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $this->actingAs($chairman->fresh());

        $this->assertTrue(Suggestion::attentionRequired()->whereKey($suggestion->id)->exists());
    }

    public function test_attention_required_true_for_ceo_at_awaiting_decision()
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);

        $this->assertTrue(Suggestion::requiresAttentionFor($suggestion, $ceo));
    }

    public function test_auto_resolve_stale_command_neutrals_home_dept_at_team_remarks()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST'], 'user_id' => $user->id]);
        DB::table('suggestions')->where('id', $suggestion->id)->update(['updated_at' => now()->subHours(50)]);

        Artisan::call('suggestions:auto-resolve-stale');

        $review = Review::where('suggestion_id', $suggestion->id)->where('department_id', 'TST')->first();
        $this->assertNotNull($review);
        $this->assertSame('neutral', $review->feedback);
        $this->assertSame('awaiting_decision', $suggestion->refresh()->stage);
    }

    public function test_auto_resolve_stale_command_ignores_fresh_team_remarks_suggestions()
    {
        $this->uniqueDept('TST');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST'], 'user_id' => $user->id]);

        Artisan::call('suggestions:auto-resolve-stale');

        $this->assertNull(Review::where('suggestion_id', $suggestion->id)->first());
        $this->assertSame('team_remarks', $suggestion->refresh()->stage);
    }

    public function test_auto_resolve_stale_command_neutrals_unanswered_depts_at_dept_remarks()
    {
        $this->uniqueDept('TST');
        $this->uniqueDept('OTHER');
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'dept_remarks', 'departments' => ['TST', 'OTHER'], 'user_id' => $user->id]);
        Review::factory()->create(['suggestion_id' => $suggestion->id, 'department_id' => 'TST', 'feedback' => 'agree', 'user_id' => $user->id]);
        DB::table('suggestions')->where('id', $suggestion->id)->update(['updated_at' => now()->subHours(50)]);

        Artisan::call('suggestions:auto-resolve-stale');

        $otherReview = Review::where('suggestion_id', $suggestion->id)->where('department_id', 'OTHER')->first();
        $this->assertNotNull($otherReview);
        $this->assertSame('neutral', $otherReview->feedback);
        $this->assertSame('awaiting_decision', $suggestion->refresh()->stage);
    }

    public function test_can_mark_complete_false_for_referred_dept_when_not_dept_head()
    {
        $this->uniqueDept('TST');
        $manager = $this->deptUser('TST', 'manager');
        $expert = $this->deptUser('TST', 'expert');

        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['TST'], 'complete' => false, 'user_id' => $manager->id,
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $manager->id,
        ]);

        $can = Livewire::actingAs($expert)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canMarkComplete;

        $this->assertFalse($can);
    }

    public function test_can_mark_complete_false_for_chairman_position()
    {
        $this->uniqueDept('TST');
        $chairman = $this->deptUser('TST', 'chairman');

        $suggestion = $this->makeSuggestion(['stage' => 'accepted', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'MA',
            'feedback' => 'agree', 'referral' => ['TST'], 'complete' => false, 'user_id' => $chairman->id,
        ]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $chairman->id,
        ]);

        $can = Livewire::actingAs($chairman)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canMarkComplete;

        $this->assertFalse($can);
    }

    public function test_self_fill_creates_review_row_for_every_department()
    {
        $this->uniqueDept('OTHER');
        $author = $this->deptUser('TST', 'expert');

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'Self fill full rows probe')
            ->set('form.descriptionSelf', 'Valid description for the self-fill probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['OTHER'])
            ->set('form.selfFill', true)
            ->set('form.feedback', ['OTHER' => 'agree'])
            ->set('form.descriptionDepts', ['OTHER' => 'Pre-filled by submitter.'])
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'Self fill full rows probe')->firstOrFail();
        $reviews = Review::where('suggestion_id', $suggestion->id)->get()->keyBy('department_id');

        $this->assertCount(2, $reviews);
        $this->assertSame('agree', $reviews['OTHER']->feedback);
        $this->assertSame('awaiting_decision', $suggestion->refresh()->stage);
    }

    public function test_submit_self_fill_rejects_invalid_department_feedback_value()
    {
        $this->uniqueDept('OTHER');
        $author = $this->deptUser('TST', 'expert');

        Livewire::actingAs($author)
            ->test(Main::class)
            ->set('form.title', 'Invalid feedback probe')
            ->set('form.descriptionSelf', 'Valid description for the invalid feedback probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.departments', ['OTHER'])
            ->set('form.selfFill', true)
            ->set('form.feedback', ['OTHER' => 'hacked'])
            ->call('submit')
            ->assertHasErrors(['form.feedback.OTHER']);

        $this->assertSame(0, Suggestion::where('title', 'Invalid feedback probe')->count());
    }

    public function test_submit_rejects_ma_department_submitter()
    {
        $user = $this->deptUser('MA', 'manager');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'MA restricted probe')
            ->set('form.descriptionSelf', 'Valid description for the MA restriction probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasErrors(['form.title']);

        $this->assertSame(0, Suggestion::where('title', 'MA restricted probe')->count());
    }

    public function test_submit_rejects_mg_department_submitter()
    {
        $user = $this->deptUser('MG', 'manager');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'MG restricted probe')
            ->set('form.descriptionSelf', 'Valid description for the MG restriction probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasErrors(['form.title']);

        $this->assertSame(0, Suggestion::where('title', 'MG restricted probe')->count());
    }

    public function test_create_button_hidden_for_ma_department_user()
    {
        $user = $this->deptUser('MA', 'manager');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertDontSee('wire:click="openCreate"', false)
            ->assertDontSee('ثبت پیشنهاد جدید');
    }

    public function test_create_button_hidden_for_mg_department_user()
    {
        $user = $this->deptUser('MG', 'manager');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertDontSee('wire:click="openCreate"', false)
            ->assertDontSee('ثبت پیشنهاد جدید');
    }

    public function test_create_button_visible_for_non_ma_department_user()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->assertSee('wire:click="openCreate"', false);
    }

    public function test_submit_rejects_invalid_feedback_team_value()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Invalid team feedback probe')
            ->set('form.descriptionSelf', 'Valid description for the invalid team feedback probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.feedbackTeam', 'hacked')
            ->call('submit')
            ->assertHasErrors(['form.feedbackTeam']);

        $this->assertSame(0, Suggestion::where('title', 'Invalid team feedback probe')->count());
    }

    public function test_submit_persists_user_chosen_priority()
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Priority probe high')
            ->set('form.descriptionSelf', 'Valid description for the priority probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.priority', 'high')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame('high', Suggestion::where('title', 'Priority probe high')->value('priority'));

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Priority probe invalid')
            ->set('form.descriptionSelf', 'Valid description for the priority probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.priority', 'urgent')
            ->call('submit')
            ->assertHasErrors(['form.priority']);

        $this->assertSame(0, Suggestion::where('title', 'Priority probe invalid')->count());
    }

    public function test_list_orders_by_priority_then_recency()
    {
        $author = $this->deptUser('TST', 'expert');
        $low = $this->makeSuggestion(['priority' => 'low', 'user_id' => $author->id, 'title' => 'Low newest ' . uniqid()]);
        $highOld = $this->makeSuggestion(['priority' => 'high', 'user_id' => $author->id, 'title' => 'High old ' . uniqid()]);
        $mediumOlder = $this->makeSuggestion(['priority' => 'medium', 'user_id' => $author->id, 'title' => 'Medium older ' . uniqid(), 'created_at' => now()->addMinute()]);

        Livewire::actingAs($author)
            ->test(Main::class)
            ->call('loadMore')
            ->call('loadMore')
            ->assertSet('suggestions', function ($p) use ($low, $highOld, $mediumOlder) {
                $titles = $p->getCollection()->pluck('title')->values();
                $pos = fn($t) => $titles->search($t);
                return $pos($highOld->title) < $pos($mediumOlder->title) && $pos($mediumOlder->title) < $pos($low->title);
            });
    }

    public function test_review_items_flag_only_auto_resolved_rows_as_system_generated(): void
    {
        $submitter = User::factory()->create(['status' => 'active']);
        $this->uniqueDept('HOME');
        $this->uniqueDept('OTHER');

        $suggestion = $this->makeSuggestion([
            'user_id' => $submitter->id,
            'departments' => ['HOME', 'OTHER'],
            'stage' => 'dept_remarks',
        ]);

        Review::factory()->create([
            'suggestion_id' => $suggestion->id,
            'department_id' => 'HOME',
            'feedback' => 'agree',
            'comments' => 'نظر واقعی مدیر',
            'referral' => [],
            'user_id' => $submitter->id,
        ]);

        Review::factory()->create([
            'suggestion_id' => $suggestion->id,
            'department_id' => 'OTHER',
            'feedback' => 'neutral',
            'comments' => Review::AUTO_RESOLVE_COMMENT,
            'referral' => [],
            'user_id' => $submitter->id,
        ]);

        $items = collect((new SuggestionPresenter($suggestion))->reviewItems())
            ->keyBy(fn($item) => $item['review']->department_id);

        $this->assertFalse($items['HOME']['is_system_generated']);
        $this->assertTrue($items['OTHER']['is_system_generated']);
    }

    public function test_self_filled_non_home_review_is_not_flagged_as_system_generated(): void
    {
        $submitter = User::factory()->create(['status' => 'active']);
        $this->uniqueDept('HOME');
        $this->uniqueDept('OTHER');

        $suggestion = $this->makeSuggestion([
            'user_id' => $submitter->id,
            'departments' => ['HOME', 'OTHER'],
            'stage' => 'dept_remarks',
            'self_fill' => true,
        ]);

        Review::factory()->create([
            'suggestion_id' => $suggestion->id,
            'department_id' => 'OTHER',
            'feedback' => 'neutral',
            'comments' => 'از طرف پیشنهاددهنده',
            'referral' => [],
            'user_id' => $submitter->id,
        ]);

        $items = collect((new SuggestionPresenter($suggestion))->reviewItems())
            ->keyBy(fn($item) => $item['review']->department_id);

        $this->assertFalse($items['OTHER']['is_system_generated']);
    }

    public function test_attention_only_filter_limits_listing_to_attention_required(): void
    {
        $home = $this->deptUser('TST', 'expert');
        $mine = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST'], 'title' => 'Mine ' . uniqid()]);
        $others = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['OTHER'], 'title' => 'Others ' . uniqid()]);

        Livewire::actingAs($home)
            ->test(Main::class)
            ->call('loadMore')
            ->call('loadMore')
            ->assertSet('attentionOnly', false)
            ->assertSet('suggestions', fn($p) => $p->getCollection()->contains('title', $mine->title)
                && ! $p->getCollection()->contains('title', $others->title))
            ->call('setAttentionOnly', true)
            ->assertSet('attentionOnly', true)
            ->assertSet('suggestions', fn($p) => $p->getCollection()->contains('title', $mine->title)
                && ! $p->getCollection()->contains('title', $others->title));
    }

    public function test_attention_only_stays_scoped_when_searching_by_serial(): void
    {
        $home = $this->deptUser('TST', 'expert');
        $mine = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['TST'], 'user_id' => $home->id]);
        $others = $this->makeSuggestion(['stage' => 'team_remarks', 'departments' => ['OTHER'], 'user_id' => $home->id]);

        $serial = fn(Suggestion $s) => 'SN-' . $s->created_at->format('Ymd') . '-' . str_pad($s->id, 6, '0', STR_PAD_LEFT);

        Livewire::actingAs($home)
            ->test(Main::class)
            ->call('setAttentionOnly', true)
            ->set('search', $serial($others))
            ->assertSet('suggestions', fn($p) => $p->getCollection()->isEmpty())
            ->set('search', $serial($mine))
            ->assertSet('suggestions', fn($p) => $p->getCollection()->contains('title', $mine->title));
    }

    public function test_list_cards_render_priority_chip_from_priority_config(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $high = $this->makeSuggestion(['priority' => 'high', 'title' => 'High ' . uniqid(), 'user_id' => $user->id]);
        $low = $this->makeSuggestion(['priority' => 'low', 'title' => 'Low ' . uniqid(), 'user_id' => $user->id]);

        $testable = Livewire::actingAs($user)->test(Main::class);
        $testable->assertSee($high->title)->assertSee($low->title)
            ->assertSee('اولویت: زیاد')
            ->assertSee('اولویت: کم')
            ->assertSee('priority_high')
            ->assertSee('low_priority');
    }

    public function test_under_review_decision_lets_home_dept_head_resubmit_and_returns_stage_to_awaiting_decision(): void
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $head = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $head->id,
        ]);

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'under_review')
            ->set('decisionForm.decisionComment', 'Needs more info.')
            ->call('submitDecision')
            ->assertHasNoErrors();

        $this->assertSame('under_review', $suggestion->refresh()->stage);

        $can = Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canGiveFeedback;
        $this->assertTrue($can);

        Livewire::actingAs($head)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('feedbackForm.feedback', 'agree')
            ->set('feedbackForm.comment', 'Completed as requested.')
            ->call('submitFeedback')
            ->assertHasNoErrors();

        $this->assertSame('awaiting_decision', $suggestion->refresh()->stage);
        $this->assertSame('unknown', Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->value('feedback'));

        $canDecide = Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->canDecide;
        $this->assertTrue($canDecide);
    }

    public function test_detail_action_events_refresh_the_main_list_suggestions(): void
    {
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['departments' => ['TST'], 'stage' => 'team_remarks', 'title' => 'EventRefreshProbe ' . uniqid()]);

        $main = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', $suggestion->title);
        $this->assertSame('team_remarks', $main->instance()->suggestions->firstWhere('id', $suggestion->id)->stage);

        foreach (['decision-made' => 'rejected', 'feedback-submitted' => 'dept_remarks', 'completion-marked' => 'closed'] as $event => $stage) {
            DB::table('suggestions')->where('id', $suggestion->id)->update(['stage' => $stage]);
            $main->dispatch($event);
            $this->assertSame($stage, $main->instance()->suggestions->firstWhere('id', $suggestion->id)->stage);
        }
    }

    public function test_top_contributors_counts_closed_suggestions_as_accepted(): void
    {
        $author = User::factory()->create(['status' => 'active']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'accepted']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'accepted']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'closed']);
        $this->makeSuggestion(['user_id' => $author->id, 'stage' => 'closed']);
        $viewer = User::factory()->create(['status' => 'active']);

        $top = Livewire::actingAs($viewer)
            ->test(Main::class)
            ->instance()->topContributors;

        $this->assertSame($author->id, $top->first()->user_id);
        $this->assertSame(4, (int) $top->first()->accepted_suggestions);
    }

    public function test_detail_neutral_count_matches_the_list_count_for_a_suggestion_with_an_unknown_review(): void
    {
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['departments' => ['TST'], 'title' => 'NeutralParityProbe']);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'unknown', 'user_id' => $user->id,
        ]);

        $list = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'NeutralParityProbe')
            ->instance()->suggestions->getCollection()
            ->firstWhere('id', $suggestion->id);

        $detail = Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->instance()->suggestion;

        $neutral = collect((new SuggestionPresenter($detail))->stats())->firstWhere('label', 'بدون نظر قطعی');

        $this->assertSame((int) $list->neutral_count, $neutral['count']);
        $this->assertSame(0, $neutral['count']);
    }

    public function test_submit_decision_rejects_invalid_referral_department_codes_with_a_visible_error(): void
    {
        $this->uniqueDept('TST');
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'awaiting_decision', 'departments' => ['TST']]);
        Review::factory()->create([
            'suggestion_id' => $suggestion->id, 'department_id' => 'TST',
            'feedback' => 'agree', 'complete' => false, 'user_id' => $ceo->id,
        ]);

        Livewire::actingAs($ceo)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->set('decisionForm.decision', 'accepted')
            ->set('decisionForm.decisionComment', 'Approved.')
            ->set('decisionForm.referralDepts', ['TST', 'QQ'])
            ->call('submitDecision')
            ->assertHasErrors(['decisionForm.referralDepts.1']);

        $this->assertNull(Review::where('suggestion_id', $suggestion->id)->where('department_id', 'MA')->first());
        $suggestion->refresh();
        $this->assertSame('awaiting_decision', $suggestion->stage);
    }

    public function test_deptless_submitter_is_blocked_and_creates_nothing(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Deptless submitter probe')
            ->set('form.descriptionSelf', 'Valid description for the deptless submitter probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->call('submit')
            ->assertHasErrors(['form.title']);

        $this->assertSame(0, Suggestion::where('title', 'Deptless submitter probe')->count());
    }

    public function test_search_by_displayed_serial_with_short_unpadded_id_finds_the_suggestion(): void
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'ShortSerialProbe', 'user_id' => $user->id]);
        $control = $this->makeSuggestion(['title' => 'ShortSerialControlProbe', 'user_id' => $user->id]);
        DB::table('suggestions')->where('id', $match->id)->update(['created_at' => '2037-05-04 12:30:00']);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', 'SN-20370504-' . $match->id)
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertSame([$match->id], $ids);
        $this->assertNotContains($control->id, $ids);
    }

    public function test_search_with_literal_percent_does_not_wildcard_match(): void
    {
        $user = $this->deptUser('TST', 'expert');
        $match = $this->makeSuggestion(['title' => 'Has%PercentProbe', 'user_id' => $user->id]);
        $control = $this->makeSuggestion(['title' => 'NoPercentTokenProbe', 'user_id' => $user->id]);

        $ids = Livewire::actingAs($user)
            ->test(Main::class)
            ->set('search', '%')
            ->instance()->suggestions->getCollection()->pluck('id')->all();

        $this->assertContains($match->id, $ids);
        $this->assertNotContains($control->id, $ids);
    }

    public function test_submit_accepts_a_webp_attachment(): void
    {
        Storage::fake('public');
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Webp attachment probe')
            ->set('form.descriptionSelf', 'Valid description for the webp attachment probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.attachment', UploadedFile::fake()->image('probe.webp'))
            ->call('submit')
            ->assertHasNoErrors();

        $suggestion = Suggestion::where('title', 'Webp attachment probe')->firstOrFail();
        $this->assertNotNull($suggestion->attachment);
    }

    public function test_submit_rejects_an_exe_attachment(): void
    {
        Storage::fake('public');
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.title', 'Exe attachment probe')
            ->set('form.descriptionSelf', 'Valid description for the exe attachment probe.')
            ->set('form.purpose', ['cost'])
            ->set('form.rule', ['simplify'])
            ->set('form.attachment', UploadedFile::fake()->create('probe.exe', 10))
            ->call('submit')
            ->assertHasErrors(['form.attachment']);

        $this->assertNull(Suggestion::where('title', 'Exe attachment probe')->first());
    }

    public function test_attention_required_true_for_home_dept_head_at_under_review_false_for_other_dept_and_ceo(): void
    {
        $home = $this->deptUser('TST', 'expert');
        $other = $this->deptUser('OTHER', 'expert');
        $ceo = $this->deptUser('MA', 'ceo');
        $suggestion = $this->makeSuggestion(['stage' => 'under_review', 'departments' => ['TST', 'OTHER']]);

        $this->assertTrue(Suggestion::requiresAttentionFor($suggestion, $home));
        $this->assertFalse(Suggestion::requiresAttentionFor($suggestion, $other));
        $this->assertFalse(Suggestion::requiresAttentionFor($suggestion, $ceo));
    }

    public function test_detail_render_on_a_deleted_suggestion_shows_a_gone_notice_instead_of_an_infinite_loading_skeleton(): void
    {
        $user = $this->deptUser('TST', 'expert');
        $suggestion = $this->makeSuggestion(['departments' => ['TST']]);
        $suggestion->delete();

        Livewire::actingAs($user)
            ->test(Detail::class, ['suggestionId' => $suggestion->id])
            ->assertViewIs('livewire.dashboard.suggestion.detail.gone');
    }

    public function test_department_description_entangle_keys_are_seeded_for_the_picked_departments(): void
    {
        $user = $this->deptUser('TST', 'expert');

        Livewire::actingAs($user)
            ->test(Main::class)
            ->set('form.departments', ['TST', 'ZZ'])
            ->assertSet('form.descriptionDepts', ['TST' => '', 'ZZ' => '']);
    }

    public function test_title_bar_keeps_the_legends_behind_the_phone_menu(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        Livewire::withoutLazyLoading();
        $html = Livewire::actingAs($user)->test(Main::class)->html();

        $this->assertStringContainsString('ابزارهای بیشتر', $html);
        $this->assertStringContainsString("name: &#039;suggestion-legend&#039;", $html);
        $this->assertStringContainsString("name: &#039;suggestion-badge-legend&#039;", $html);
    }
}