<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\DiscardDraftAction;
use App\Livewire\Dashboard\Form\Actions\DownloadFormFileAction;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\RemoveFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SaveDraftAction;
use App\Livewire\Dashboard\Form\Actions\StoreFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SubmitSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\ToggleIntakeAction;
use App\Livewire\Dashboard\Form\Detail;
use App\Livewire\Dashboard\Form\Fill;
use App\Livewire\Dashboard\Form\Main;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class FormTest extends TestCase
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

    private function builder(): User
    {
        $user = $this->member();
        Permission::create(['user_id' => $user->id, 'abilities' => [['module' => 'form', 'actions' => ['create', 'update']]]]);

        return $user;
    }

    private function field(string $key, string $type, array $extra = []): array
    {
        return $extra + ['key' => $key, 'type' => $type, 'label' => $key];
    }

    private function definition(array ...$fields): array
    {
        return ['v' => 1, 'fields' => $fields];
    }

    private function form(array $attributes = []): Form
    {
        $form = Form::create($attributes + [
            'user_id' => $this->member()->id,
            'title' => 'Probe form',
            'definition' => $this->definition($this->field('name', 'short_text')),
            'audience' => ['all' => true, 'users' => [], 'departments' => []],
            'settings' => [],
        ]);

        return Form::findOrFail($form->id);
    }

    private function publish(Form $form, ?User $actor = null, ?int $lock = null): Form
    {
        return app(PublishFormAction::class)->execute($form, $actor ?? $this->builder(), $lock ?? $form->lock_version);
    }

    private function assertRefused(Closure $publish, string $case): void
    {
        try {
            $publish();
        } catch (RuntimeException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail("The action was not refused: {$case}");
    }

    private function live(array $settings = [], ?array $definition = null): Form
    {
        $form = $this->form([
            'definition' => $definition ?? $this->definition(
                $this->field('site', 'choice', ['required' => true, 'options' => [['key' => 'a', 'label' => 'a'], ['key' => 'b', 'label' => 'b']]]),
                $this->field('day', 'date', ['required' => true]),
                $this->field('lines', 'rows', ['fields' => [$this->field('photo', 'file')]]),
            ),
            'settings' => $settings,
        ]);
        $this->publish($form);

        return Form::findOrFail($form->id);
    }

    private function saveDraft(Form $form, User $user, array $answers = [], ?FormSubmission $draft = null): FormSubmission
    {
        return app(SaveDraftAction::class)->execute($form, $draft, $answers, $draft?->lock_version, $user);
    }

    private function submit(FormSubmission $draft, Form $form, User $user, array $answers): FormSubmission
    {
        return app(SubmitSubmissionAction::class)->execute($draft, $answers, $draft->lock_version, $form->live_id, $user);
    }

    private function errorKeys(Closure $write): array
    {
        try {
            $write();
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        $this->fail('The write was not refused.');
    }

    public function test_one_draft_per_person_and_only_its_owner_may_write_it(): void
    {
        $form = $this->live();
        $user = $this->member();
        $draft = $this->saveDraft($form, $user, ['site' => 'a']);

        $this->assertSame("d:{$user->id}", $draft->slot_key);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->saveDraft($form, $user)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->saveDraft($form, $this->member(), [], $draft)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->saveDraft($form, $this->member(['status' => 'inactive']))));
        $this->assertSame(1, $form->submissions()->count());

        $this->publish($form);
        $moved = $this->saveDraft($form, $user, ['site' => 'b'], $draft);

        $this->assertSame(Form::findOrFail($form->id)->live_id, (int) $moved->revision_id);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->saveDraft($form, $user, [], $draft)));
    }

    public function test_submit_validates_dates_the_report_and_refuses_a_duplicate_slot(): void
    {
        $approver = $this->member();
        $form = $this->live(['unique_by' => ['site', '@date'], 'series_by' => ['site'], 'date_field' => 'day', 'late_days' => 2, 'approver_ids' => [$approver->id]]);
        $user = $this->member();
        $today = today()->toDateString();
        $draft = $this->saveDraft($form, $user);

        $this->assertSame(['day'], $this->errorKeys(fn() => $this->submit($draft, $form, $user, ['site' => 'a'])));
        $this->assertSame(['day'], $this->errorKeys(fn() => $this->submit($draft, $form, $user, ['site' => 'a', 'day' => today()->subDays(3)->toDateString()])));
        $this->assertSame(['form'], $this->errorKeys(fn() => app(SubmitSubmissionAction::class)->execute($draft, ['site' => 'a', 'day' => $today], $draft->lock_version, $form->live_id - 1, $user)));
        $this->assertSame(FormSubmissionStatus::Draft, $draft->fresh()->status);

        $sent = $this->submit($draft, $form, $user, ['site' => 'a', 'day' => $today]);

        $this->assertSame(FormSubmissionStatus::Submitted, $sent->status);
        $this->assertSame([$approver->id], $sent->awaiting);
        $this->assertSame($today, $sent->report_date->toDateString());
        $this->assertStringStartsWith('s:', $sent->slot_key);
        $this->assertSame(64, strlen($sent->series_key));
        $this->assertNull($sent->decided_at);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->submit($draft, $form, $user, ['site' => 'a', 'day' => $today])));

        $other = $this->member();
        $second = $this->saveDraft($form, $other);

        $this->assertSame(['form'], $this->errorKeys(fn() => $this->submit($second, $form, $other, ['site' => 'a', 'day' => $today])));
        $this->assertSame(FormSubmissionStatus::Draft, $second->fresh()->status);
    }

    public function test_submit_without_approvers_is_approved(): void
    {
        $form = $this->live();
        $user = $this->member();
        $sent = $this->submit($this->saveDraft($form, $user), $form, $user, ['site' => 'a', 'day' => today()->toDateString()]);

        $this->assertSame(FormSubmissionStatus::Approved, $sent->status);
        $this->assertSame("u:{$sent->id}", $sent->slot_key);
        $this->assertNotNull($sent->decided_at);
    }

    public function test_files_are_private_owned_by_their_row_and_removed_with_the_draft(): void
    {
        Storage::fake('local');
        $form = $this->live();
        $user = $this->member();
        $draft = $this->saveDraft($form, $user);
        $pdf = fn() => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf');
        $store = fn(string $row) => app(StoreFormFileAction::class)->execute($draft, 'photo', $row, $pdf(), $user);

        $first = $store('r1');
        $second = $store('r1');

        Storage::disk('local')->assertExists([$first['path'], $second['path']]);
        $this->assertStringStartsWith("forms/{$draft->id}/", $first['path']);
        $this->assertSame(['lines.r1.photo'], $this->errorKeys(fn() => app(StoreFormFileAction::class)->execute($draft, 'photo', 'r1', UploadedFile::fake()->create('x.php', 1, 'application/x-php'), $user)));
        $this->assertSame(['form'], $this->errorKeys(fn() => app(StoreFormFileAction::class)->execute($draft, 'photo', 'r1', $pdf(), $this->member())));

        $response = app(DownloadFormFileAction::class)->execute($user, $draft->id, $first['id']);
        $this->assertStringContainsString('report.pdf', $response->headers->get('Content-Disposition'));
        $this->assertRefused(fn() => app(DownloadFormFileAction::class)->execute($this->member(), $draft->id, $first['id']), 'stranger download');

        app(RemoveFormFileAction::class)->execute($draft, $first['id'], $user);
        Storage::disk('local')->assertMissing($first['path']);

        $moved = $this->saveDraft($form, $user, ['lines' => [['_id' => 'r2', 'photo' => [$second['id']]]]], $draft);
        $this->assertArrayNotHasKey('photo', $moved->answers['lines'][0]);
        Storage::disk('local')->assertMissing($second['path']);

        $this->assertSame(['form'], $this->errorKeys(fn() => $store('r2')));

        $draft = $moved;
        $third = app(StoreFormFileAction::class)->execute($draft, 'photo', 'r2', $pdf(), $user);
        app(DiscardDraftAction::class)->execute($draft->fresh(), $user);

        Storage::disk('local')->assertMissing($third['path']);
        $this->assertSame(FormSubmissionStatus::Cancelled, $draft->fresh()->status);
        $this->assertSame("x:{$draft->id}", $draft->fresh()->slot_key);
        $this->assertSame("d:{$user->id}", $this->saveDraft($form, $user)->slot_key);
    }

    public function test_fill_screen_saves_shows_errors_on_the_field_uploads_and_submits(): void
    {
        Storage::fake('local');
        $form = $this->live();
        $user = $this->member();

        $screen = Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id])
            ->set('form.answers.site', 'a')
            ->call('submit')
            ->assertHasErrors('form.answers.day')
            ->set('form.answers.day', ['Year' => '1404', 'Month' => '12', 'Day' => '30'])
            ->call('save')
            ->assertHasErrors('form.answers.day')
            ->set('form.answers.day', ['Year' => '1404', 'Month' => '1', 'Day' => '1'])
            ->call('addRow', 'lines');
        $row = array_key_first($screen->get('form.answers.lines'));

        $screen->set("form.uploads.lines.{$row}.photo", [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')])
            ->assertHasNoErrors()
            ->assertSee('report.pdf')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDispatched('form-submitted');

        $sent = $form->submissions()->sole();
        $this->assertSame(FormSubmissionStatus::Approved, $sent->status);
        $this->assertSame('2025-03-21', $sent->answers['day']);
        $this->assertSame('report.pdf', $sent->answers['lines'][0]['photo'][0]['name']);

        Livewire::actingAs($user)->test(Detail::class, ['submissionId' => $sent->id])->assertSee('report.pdf');
        Livewire::actingAs($this->member())->test(Detail::class, ['submissionId' => $sent->id])->assertDontSee('report.pdf');
    }

    public function test_every_field_type_renders_and_a_shown_field_follows_its_source(): void
    {
        $options = ['options' => [['key' => 'a', 'label' => 'گزینه الف'], ['key' => 'b', 'label' => 'گزینه ب']]];
        $types = ['short_text', 'long_text', 'email', 'phone', 'url', 'integer', 'decimal', 'slider', 'scale', 'date', 'time', 'duration', 'multi_choice', 'boolean', 'person', 'file', 'heading', 'note'];
        $form = $this->live([], $this->definition(
            $this->field('site', 'choice', $options),
            $this->field('extra', 'short_text', ['label' => 'فیلد وابسته', 'show_if' => ['field' => 'site', 'op' => 'equals', 'value' => 'b']]),
            $this->field('lines', 'rows', ['fields' => [$this->field('amount', 'integer'), $this->field('total', 'calculated', ['calc' => ['op' => 'sum', 'args' => ['amount', 'amount']]])]]),
            ...array_map(fn(string $type) => $this->field("f_{$type}", $type, $type === 'slider' ? ['min' => 1, 'max' => 9] : ($type === 'multi_choice' ? $options : [])), $types),
        ));

        $screen = Livewire::actingAs($this->member())->test(Fill::class, ['formId' => $form->id])
            ->assertSee('f_long_text')
            ->assertDontSee('فیلد وابسته')
            ->set('form.answers.site', 'b')
            ->assertSee('فیلد وابسته')
            ->call('addRow', 'lines');
        $row = array_key_first($screen->get('form.answers.lines'));
        $this->assertStringNotContainsString('<x-', $screen->html());

        $screen->set("form.answers.lines.{$row}.amount", '3')
            ->assertSeeHtml('value="۶"')
            ->call('save')
            ->assertHasNoErrors()
            ->call('removeRow', 'lines', $row)
            ->assertSet('form.answers.lines', []);
    }

    public function test_the_list_opens_only_the_viewers_own_report(): void
    {
        Livewire::withoutLazyLoading();
        $form = $this->live();
        $user = $this->member();
        $draft = $this->saveDraft($form, $user);

        Livewire::actingAs($user)->test(Main::class)
            ->assertSee('Probe form')
            ->call('openSubmission', $draft->id)
            ->assertSet('formId', $form->id)
            ->call('switchTab', 'mine')
            ->assertSet('listing', true)
            ->assertSet('formId', $form->id)
            ->call('openForm', $form->id)
            ->assertSet('listing', false);

        Livewire::actingAs($this->member())->test(Main::class)
            ->call('openSubmission', $draft->id)
            ->assertSet('formId', null)
            ->assertSet('submissionId', null);
    }

    public function test_hidden_bad_value_and_retired_option_never_block_a_draft(): void
    {
        $form = $this->live([], $this->definition(
            $this->field('site', 'choice', ['options' => [['key' => 'a', 'label' => 'a'], ['key' => 'b', 'label' => 'b']]]),
            $this->field('when', 'date', ['show_if' => ['field' => 'site', 'op' => 'equals', 'value' => 'b']]),
        ));
        $user = $this->member();
        $draft = $this->saveDraft($form, $user, ['site' => 'b']);
        $form->update(['definition' => $this->definition(
            $this->field('site', 'choice', ['options' => [['key' => 'a', 'label' => 'a']]]),
            $this->field('when', 'date', ['show_if' => ['field' => 'site', 'op' => 'equals', 'value' => 'a']]),
        )]);
        $this->publish($form);

        Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id])
            ->assertSet('form.answers.site', '')
            ->set('form.answers.when', ['Year' => '1404', 'Month' => '12', 'Day' => '30'])
            ->call('save')
            ->assertHasNoErrors()
            ->set('form.answers.site', 'a')
            ->call('save')
            ->assertHasErrors('form.answers.when');

        $this->assertSame(1, $draft->fresh()->lock_version - $draft->lock_version);
    }

    public function test_a_screen_opened_before_this_person_submitted_cannot_start_a_second_report(): void
    {
        $form = $this->live();
        $user = $this->member();
        $stale = Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id]);

        $this->submit($this->saveDraft($form, $user), $form, $user, ['site' => 'a', 'day' => today()->toDateString()]);

        $stale->set('form.answers.site', 'a')->call('save')->assertHasErrors('form');
        $this->assertSame(1, $form->submissions()->count());

        $this->travel(1)->minutes();
        Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id])->call('save')->assertHasNoErrors();
        $this->assertSame(2, $form->submissions()->count());
    }

    public function test_field_code_form_is_reserved_and_a_departed_person_is_named(): void
    {
        $form = $this->form(['definition' => $this->definition($this->field('form', 'short_text'))]);

        try {
            $this->publish($form);
            $this->fail('A reserved field code was published.');
        } catch (ValidationException $e) {
            $this->assertContains(__('resources/form/strings.errors.reserved_key', ['field' => 'form']), $e->errors()['definition']);
        }

        $gone = $this->member();
        $live = $this->live([], $this->definition($this->field('who', 'person')));
        $user = $this->member();
        $this->saveDraft($live, $user, ['who' => $gone->id]);
        $gone->update(['status' => 'inactive']);
        Cache::flush();

        Livewire::actingAs($user)->test(Fill::class, ['formId' => $live->id])->assertSee(substr(json_encode(json_encode('کاربر غیرفعال')), 3, -3), false);
    }

    public function test_query_budget_per_form_action_stays_at_the_recorded_ceiling(): void
    {
        Livewire::withoutLazyLoading();
        Storage::fake('local');
        $form = $this->live();
        $user = $this->member();
        $second = $this->live();
        $this->actingAs($user);

        foreach (range(1, 50) as $i) {
            FormSubmission::create(['form_id' => $second->id, 'revision_id' => $second->live_id, 'user_id' => $user->id, 'slot_key' => "u:probe{$i}", 'status' => FormSubmissionStatus::Approved, 'answers' => [], 'submitted_at' => now()->subDay(), 'report_date' => today()]);
        }

        $main = $fill = $row = $file = $sent = $draft = null;
        $pdf = fn() => [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')];
        $fresh = fn() => $user->unsetRelation('profile');
        $steps = [
            'mount_one_row' => function () use (&$main) { $main = Livewire::test(Main::class)->assertSuccessful(); },
            'mount_mine_50' => function () use (&$main) {
                Livewire::withoutLazyLoading();
                $main = Livewire::withQueryParams(['tab' => 'mine'])->test(Main::class)->assertSeeHtml('data-rf="form-');
            },
            'load_more' => function () use (&$main) { $main->call('loadMore'); },
            'open_form' => function () use (&$fill, $form) { $fill = Livewire::test(Fill::class, ['formId' => $form->id]); },
            '_draft' => function () use ($form, $user) { $this->saveDraft($form, $user, ['site' => 'a']); },
            'open_draft' => function () use (&$fill, $form) { $fill = Livewire::test(Fill::class, ['formId' => $form->id]); },
            'refresh_referenced' => function () use (&$fill) { $fill->call('$refresh'); },
            'add_row' => function () use (&$fill) { $fill->call('addRow', 'lines'); },
            '_row' => function () use (&$fill, &$row) { $row = array_key_first($fill->get('form.answers.lines')); },
            'remove_row' => function () use (&$fill, &$row) { $fill->call('removeRow', 'lines', $row); },
            '_new' => function () use (&$fill, $user) {
                app(DiscardDraftAction::class)->execute(FormSubmission::where('user_id', $user->id)->where('status', FormSubmissionStatus::Draft)->sole(), $user);
                $fill = Livewire::test(Fill::class, ['formId' => $fill->get('formId')])->set('form.answers.site', 'a');
            },
            'save_new' => function () use (&$fill) { $fill->call('save')->assertHasNoErrors(); },
            'save_existing' => function () use (&$fill) { $fill->call('save')->assertHasNoErrors(); },
            '_add' => function () use (&$fill, &$row) { $row = array_key_first($fill->call('addRow', 'lines')->get('form.answers.lines')); },
            'upload_first' => function () use (&$fill, &$row, $pdf) { $fill->set("form.uploads.lines.{$row}.photo", $pdf())->assertHasNoErrors(); },
            'upload_more' => function () use (&$fill, &$row, $pdf) { $fill->set("form.uploads.lines.{$row}.photo", $pdf())->assertHasNoErrors(); },
            '_file' => function () use (&$draft, &$file, $user) {
                $draft = FormSubmission::where('user_id', $user->id)->where('status', FormSubmissionStatus::Draft)->sole();
                $file = $draft->answers['lines'][0]['photo'][0]['id'];
            },
            'remove_file' => function () use (&$fill, &$file) { $fill->call('removeFile', $file)->assertHasNoErrors(); },
            '_day' => function () use (&$fill) { $fill->set('form.answers.day', ['Year' => '1404', 'Month' => '1', 'Day' => '1']); },
            'submit' => function () use (&$fill) { $fill->call('submit')->assertHasNoErrors(); },
            '_again' => function () use (&$fill, &$sent, &$draft, $form) {
                $sent = $draft->id;
                $this->travel(1)->minutes();
                $fill = Livewire::test(Fill::class, ['formId' => $form->id])->call('save');
            },
            'discard' => function () use (&$fill) { $fill->call('discard')->assertHasNoErrors(); },
            'open_submission' => function () use (&$main, &$sent) { $main->call('openSubmission', $sent); },
            'detail' => function () use (&$sent) { Livewire::test(Detail::class, ['submissionId' => $sent])->assertSee('report.pdf'); },
            'download' => function () use (&$sent, $user) {
                $answers = FormSubmission::find($sent)->answers;
                app(DownloadFormFileAction::class)->execute($user, $sent, $answers['lines'][0]['photo'][0]['id']);
            },
        ];

        foreach ($steps as $name => $step) {
            if (!str_starts_with($name, '_')) $steps[$name] = function () use ($step, $fresh) { $fresh(); $step(); };
        }

        $this->assertQueryBudget([
            'mount_one_row' => 2, 'mount_mine_50' => 2, 'load_more' => 2, 'open_form' => 4, 'open_draft' => 4,
            'refresh_referenced' => 4, 'add_row' => 4, 'remove_row' => 4, 'save_new' => 9, 'save_existing' => 11,
            'upload_first' => 10, 'upload_more' => 10, 'remove_file' => 10, 'submit' => 16, 'discard' => 5,
            'open_submission' => 8, 'detail' => 4, 'download' => 4,
        ], $steps);
    }

    public function test_publish_creates_a_revision_and_never_leaves_the_old_live_one_loaded(): void
    {
        $form = $this->form();
        $actor = $this->builder();

        $first = $this->publish($form, $actor);

        $this->assertSame($form->id, $first->root_id);
        $this->assertSame(1, $first->version);
        $this->assertSame(1, $form->lock_version);
        $this->assertTrue($form->live->is($first));

        $second = $this->publish($form, $actor);
        $stored = Form::findOrFail($form->id);

        $this->assertSame(2, $second->version);
        $this->assertTrue($form->live->is($second));
        $this->assertSame($second->id, $stored->live_id);
        $this->assertSame([1, 2], array_column($stored->history, 'version'));
    }

    public function test_publish_is_refused_when_stale_unauthorised_not_a_draft_root_or_off(): void
    {
        $form = $this->form();

        try {
            $this->publish($form, null, 5);
            $this->fail('Stale publish was not refused.');
        } catch (RuntimeException $e) {
            $this->assertSame(PublishFormAction::STALE_FORM, $e->getCode());
        }

        $this->assertRefused(fn() => $this->publish($form, $this->member()), 'no permission');
        $this->assertRefused(fn() => $this->publish($this->form(['is_template' => true])), 'template');
        $this->assertSame(0, $form->revisions()->count());

        $revision = $this->publish($form);
        $this->assertRefused(fn() => $this->publish(Form::findOrFail($revision->id)), 'revision');

        $actor = $this->builder();
        config(['app.off' => ['forms']]);
        $this->assertRefused(fn() => $this->publish($form, $actor), 'module off');
        $this->assertSame(1, $form->revisions()->count());
    }

    public function test_publish_of_an_invalid_definition_creates_nothing(): void
    {
        $form = $this->form(['definition' => $this->definition()]);

        try {
            $this->publish($form);
            $this->fail('Invalid definition was published.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('definition', $e->errors());
        }

        $this->assertSame(0, $form->revisions()->count());
        $this->assertNull(Form::findOrFail($form->id)->live_id);
    }

    public function test_publish_never_turns_junk_audience_values_into_grants(): void
    {
        $id = $this->member()->id;
        $form = $this->form(['audience' => [
            'all' => 'false',
            'users' => [true, '42oops', -3, 1.5, (string) $id, $id],
            'departments' => ['FSA', '', 5, 'FSA'],
        ]]);

        $revision = Form::findOrFail($this->publish($form)->id);

        foreach ([$revision, Form::findOrFail($form->id)] as $stored) {
            $this->assertFalse($stored->audience['all']);
            $this->assertSame([$id], $stored->audience['users']);
            $this->assertSame(['FSA'], $stored->audience['departments']);
        }

        $keyed = $this->form(['audience' => ['all' => false, 'users' => [(string) $id => true]]]);

        $this->assertSame([], Form::findOrFail($this->publish($keyed)->id)->audience['users']);
    }

    public function test_closing_intake_is_refused_for_every_wrong_actor_or_target(): void
    {
        $builder = $this->builder();
        $root = $this->live();
        $revision = Form::findOrFail($root->live_id);
        $template = $this->live();
        $draft = $this->form();
        $deleted = $this->form();
        Form::query()->whereKey($revision->id)->update(['live_id' => $revision->id]);
        Form::query()->whereKey($template->id)->update(['is_template' => true]);
        Form::query()->whereKey($deleted->id)->delete();

        $refused = [
            'not a builder' => [$root, $this->member()],
            'guest builder' => [$root, tap($this->builder())->update(['type' => 'guest'])],
            'revision' => [$revision->fresh(), $builder],
            'template' => [$template->fresh(), $builder],
            'never published' => [$draft, $builder],
            'deleted' => [$deleted, $builder],
        ];

        foreach ($refused as $case => [$form, $actor]) {
            $this->assertRefused(fn() => app(ToggleIntakeAction::class)->execute($form, $actor, false), $case);
        }

        config(['app.off' => ['forms']]);
        $this->assertRefused(fn() => app(ToggleIntakeAction::class)->execute($root, $builder, false), 'module off');

        foreach ([$root, $revision, $template, $draft] as $form) {
            $this->assertNull(Form::findOrFail($form->id)->closed_at);
        }
    }

    public function test_a_retired_field_type_cannot_be_unlocked_by_the_draft(): void
    {
        $name = $this->field('name', 'short_text');
        $form = $this->form(['definition' => $this->definition($name, $this->field('qty', 'integer'))]);
        $this->publish($form);

        $form->update(['definition' => $this->definition($name)]);
        $this->assertEquals(['qty' => 'integer'], $this->publish($form)->definition['retired']);

        $form->update(['definition' => $this->definition($name) + ['retired' => ['qty' => 'date']]]);
        $this->assertEquals(['qty' => 'integer'], $this->publish($form)->definition['retired']);

        $form->update(['definition' => $this->definition($name) + ['retired' => 'oops']]);
        $this->assertEquals(['qty' => 'integer'], $this->publish($form)->definition['retired']);

        $form->update(['definition' => $this->definition($name, $this->field('qty', 'date'))]);

        try {
            $this->publish($form);
            $this->fail('A retired key returned with another type.');
        } catch (ValidationException $e) {
            $this->assertContains(__('resources/form/strings.errors.type_changed', ['field' => 'qty']), $e->errors()['definition']);
        }
    }
}
