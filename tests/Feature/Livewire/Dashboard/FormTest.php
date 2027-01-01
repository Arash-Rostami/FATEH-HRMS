<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\AllowLateDateAction;
use App\Livewire\Dashboard\Form\Actions\ApproveSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\CancelSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\DiscardDraftAction;
use App\Livewire\Dashboard\Form\Actions\ReturnSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\DownloadFormFileAction;
use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\RemoveFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SaveDraftAction;
use App\Livewire\Dashboard\Form\Actions\StoreFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SubmitSubmissionAction;
use App\Livewire\Dashboard\Form\Actions\ToggleIntakeAction;
use App\Livewire\Dashboard\Form\Detail;
use App\Livewire\Dashboard\Form\Fill;
use App\Livewire\Dashboard\Form\Main;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\User;
use App\Services\Form\FieldCatalog;
use App\Services\Menu\Indicators\FormBadge;
use App\Services\Menu\Notifications\FormNudge;
use App\Services\Menu\NudgeService;
use App\Services\Menu\StateService;
use Closure;
use Filament\Notifications\DatabaseNotification as FilamentDatabaseNotification;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    private function manager(): User
    {
        $user = $this->member();
        Permission::create(['user_id' => $user->id, 'abilities' => [['module' => 'form_submission', 'actions' => ['view', 'update']]]]);

        return $user;
    }

    private function send(Form $form, User $user, string $site = 'a'): FormSubmission
    {
        return $this->submit($this->saveDraft($form, $user), $form, $user, ['site' => $site, 'day' => today()->toDateString()]);
    }

    private function approve(FormSubmission $report, User $actor, ?int $lock = null): FormSubmission
    {
        return app(ApproveSubmissionAction::class)->execute($report->fresh(), $lock ?? $report->fresh()->lock_version, $actor);
    }

    private function sendBack(FormSubmission $report, User $actor, string $reason = 'fix it', ?int $lock = null): FormSubmission
    {
        return app(ReturnSubmissionAction::class)->execute($report->fresh(), $reason, $lock ?? $report->fresh()->lock_version, $actor);
    }

    private function cancel(FormSubmission $report, User $actor, ?int $lock = null): FormSubmission
    {
        return app(CancelSubmissionAction::class)->execute($report->fresh(), 'void', $lock ?? $report->fresh()->lock_version, $actor);
    }

    public function test_approval_moves_one_seat_at_a_time_and_refuses_everyone_else(): void
    {
        [$first, $second, $user] = [$this->member(), $this->member(), $this->member()];
        $form = $this->live(['approver_ids' => [$first->id, $second->id]]);
        $sent = $this->send($form, $user);
        $lock = $sent->lock_version;

        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $this->member())));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $user)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $this->manager())));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $first, $lock - 1)));

        $step = $this->approve($sent, $first);

        $this->assertSame(FormSubmissionStatus::Submitted, $step->status);
        $this->assertSame([$second->id], $step->awaiting);
        $this->assertSame('approved_step', collect($step->history)->last()['action']);
        $this->assertSame($step->lock_version, $this->approve($sent, $first, $lock)->lock_version);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $second, $lock)));

        $done = $this->approve($sent, $second);

        $this->assertSame(FormSubmissionStatus::Approved, $done->status);
        $this->assertSame([], $done->awaiting);
        $this->assertNotNull($done->decided_at);
        $this->assertSame($done->lock_version, $this->approve($sent, $second, $lock)->lock_version);
    }

    public function test_a_vacant_seat_is_filled_only_by_a_responses_manager(): void
    {
        [$first, $leaver, $ghost, $user, $manager] = [$this->member(), $this->member(), $this->member(), $this->member(), $this->manager()];
        $form = $this->live(['approver_ids' => [$first->id, $leaver->id, $ghost->id, $user->id]]);
        $sent = $this->send($form, $user);
        $this->approve($sent, $first);
        $leaver->update(['status' => 'inactive']);
        User::query()->whereKey($ghost->id)->toBase()->delete();
        Cache::flush();

        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $this->member())));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($sent, $user)));

        $done = $this->approve($sent, $manager);

        $this->assertSame(FormSubmissionStatus::Approved, $done->status);
        $this->assertStringContainsString($leaver->name, collect($done->history)->last()['note']);
        $this->assertStringContainsString(FormPresenter::DEPARTED, collect($done->history)->last()['note']);
        $this->assertSame($done->lock_version, $this->approve($sent, $manager)->lock_version);
    }

    public function test_return_resubmit_reopen_and_cancel_follow_the_allowed_actors(): void
    {
        [$approver, $user, $manager] = [$this->member(), $this->member(), $this->manager()];
        $form = $this->live(['approver_ids' => [$approver->id], 'unique_by' => ['site']]);
        $sent = $this->send($form, $user);

        $this->assertSame(['form'], $this->errorKeys(fn() => $this->sendBack($sent, $this->member())));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->sendBack($sent, $user)));
        $this->assertSame(['reason'], $this->errorKeys(fn() => $this->sendBack($sent, $approver, '  ')));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->sendBack($sent, $approver, 'x', $sent->lock_version - 1)));

        $returned = $this->sendBack($sent, $approver);

        $this->assertSame(FormSubmissionStatus::Returned, $returned->status);
        $this->assertSame([], $returned->awaiting);
        $this->assertSame('fix it', collect($returned->history)->last()['note']);

        app(ToggleIntakeAction::class)->execute(Form::findOrFail($form->id), $this->builder(), false);
        $save = fn(User $actor, ?int $revision) => app(SaveDraftAction::class)
            ->execute($form, $returned->fresh(), ['site' => 'b'], $returned->fresh()->lock_version, $actor, null, $revision);

        $this->assertSame(['form'], $this->errorKeys(fn() => $save($user, $form->live_id - 1)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $save($this->member(), $form->live_id)));

        $edited = $save($user, $form->live_id);

        $this->assertSame(FormSubmissionStatus::Returned, $edited->status);
        $this->assertSame($returned->slot_key, $edited->slot_key);
        $this->assertCount(count($returned->history), $edited->history);

        $this->travel(1)->minutes();
        $again = $this->submit($edited, $form, $user, ['site' => 'b', 'day' => today()->toDateString()]);

        $this->assertSame(FormSubmissionStatus::Submitted, $again->status);
        $this->assertSame([$approver->id], $again->awaiting);
        $this->assertTrue($again->submitted_at->equalTo($sent->submitted_at));

        $this->approve($again, $approver);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->sendBack($again, $approver)));
        $this->assertSame(FormSubmissionStatus::Returned, $this->sendBack($again, $manager)->status);

        app(ToggleIntakeAction::class)->execute(Form::findOrFail($form->id), $this->builder(), true);
        $other = $this->member();
        $blocked = $this->saveDraft($form, $other);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->submit($blocked, $form, $other, ['site' => 'b', 'day' => today()->toDateString()])));

        $this->assertSame(['form'], $this->errorKeys(fn() => $this->cancel($again, $approver)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->cancel($again, $user)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->cancel($again, $manager, 0)));

        $cancelled = $this->cancel($again, $manager);

        $this->assertSame(FormSubmissionStatus::Cancelled, $cancelled->status);
        $this->assertSame("x:{$cancelled->id}", $cancelled->slot_key);
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->cancel($again, $manager)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $this->approve($again, $approver)));
        $this->assertSame(FormSubmissionStatus::Submitted, $this->submit($blocked, $form, $other, ['site' => 'b', 'day' => today()->toDateString()])->status);
    }

    public function test_a_late_date_is_allowed_for_one_person_and_one_date_by_a_manager(): void
    {
        [$user, $manager] = [$this->member(), $this->manager()];
        $form = $this->live(['date_field' => 'day', 'late_days' => 0]);
        $past = today()->subDays(2)->toDateString();
        $draft = $this->saveDraft($form, $user);
        $allow = fn(User $actor, int $person, string $date) => app(AllowLateDateAction::class)->execute($form, $person, $date, $actor);

        $this->assertSame(['form'], $this->errorKeys(fn() => $allow($this->member(), $user->id, $past)));
        $this->assertSame(['form'], $this->errorKeys(fn() => $allow($manager, $manager->id, $past)));
        $this->assertSame(['date'], $this->errorKeys(fn() => $allow($manager, $user->id, '2026-02-30')));
        $this->assertSame(['person'], $this->errorKeys(fn() => $allow($manager, $this->member(['status' => 'inactive'])->id, $past)));

        $allow($manager, $user->id, $past);
        $allow($manager, $user->id, $past);

        $this->assertCount(1, collect(Form::findOrFail($form->id)->history)->where('action', 'late_date'));
        $this->assertSame(['day'], $this->errorKeys(fn() => $this->submit($draft, $form, $user, ['site' => 'a', 'day' => today()->subDay()->toDateString()])));
        $this->assertSame($past, $this->submit($draft, $form, $user, ['site' => 'a', 'day' => $past])->report_date->toDateString());
    }

    public function test_the_queue_badge_and_nudge_follow_the_stage_of_the_report(): void
    {
        [$approver, $user] = [$this->member(), $this->member()];
        $form = $this->live(['approver_ids' => [$approver->id, $user->id]]);
        $sent = $this->send($form, $user);
        $nudge = new FormNudge();
        $recipients = fn() => $nudge->for($sent->fresh())->pluck('id')->all();
        $queue = fn(User $who) => FormSubmission::query()->waitingFor($who)->pluck('id')->all();

        $this->assertSame([$sent->id], $queue($approver));
        $this->assertSame([], $queue($user));
        $this->assertSame([$approver->id], $recipients());
        $this->assertEqualsCanonicalizing([$user->id, $approver->id], $sent->fresh()->stateParticipants());
        $this->actingAs($approver);
        $this->assertTrue((new FormBadge())->isActive());

        $bell = fn(User $who, ?string $readAt) => DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => FilamentDatabaseNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $who->id,
            'data' => ['menu_key' => FormSubmission::NUDGE_KEY, 'item_id' => (string) $sent->id],
            'read_at' => $readAt,
        ]);
        [$dismissed, $unread] = [$bell($user, now()->toDateTimeString()), $bell($approver, null)];

        $this->sendBack($sent, $approver);

        $this->assertNull($dismissed->fresh());
        $this->assertNull($unread->fresh());
        $this->assertSame([], $queue($approver));
        $this->assertSame([$sent->id], $queue($user));
        $this->assertSame([$user->id], $recipients());
        $this->assertFalse((new FormBadge())->isActive());

        Form::query()->whereKey($form->live_id)->toBase()->update(['title' => '<b>x</b>']);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $nudge->body($sent->fresh(), $user));

        $audience = fn(bool $all) => Form::query()->whereKey($form->live_id)->toBase()
            ->update(['audience' => json_encode(['all' => $all, 'users' => [], 'departments' => []])]);
        $audience(false);
        $this->assertSame([], $queue($user->fresh()));
        $audience(true);
        $this->assertSame([$sent->id], $queue($user->fresh()));

        $user->update(['status' => 'inactive']);
        $this->assertSame([], $recipients());
        $this->assertSame([], $queue($user->fresh()));
        $this->assertStringContainsString("open={$sent->id}", $nudge->url($sent->fresh()));
    }

    public function test_a_status_change_retires_the_previous_bell_before_the_delayed_reconcile(): void
    {
        NudgeService::register(new FormNudge());
        [$first, $second, $user, $manager] = [$this->member(), $this->member(), $this->member(), $this->manager()];
        $sent = $this->send($this->live(['approver_ids' => [$first->id, $second->id]]), $user);
        $rows = fn(User $who) => DatabaseNotification::query()->where('notifiable_type', User::class)->where('notifiable_id', $who->id)->where('data->menu_key', FormSubmission::NUDGE_KEY);
        $deliver = fn() => NudgeService::reconcile(FormSubmission::NUDGE_KEY, FormSubmission::class, $sent->id);

        $deliver();
        $rows($first)->update(['read_at' => now()]);
        $this->approve($sent, $first);
        $this->assertSame(1, $rows($first)->count());

        $this->approve($sent, $second);
        $deliver();
        $approval = $rows($user)->sole();

        $this->cancel($sent, $manager);
        $this->assertNull($approval->fresh());

        $deliver();
        $this->assertNull($rows($user)->sole()->read_at);

        $rows($user)->delete();
        DatabaseNotification::query()->insert([...$approval->getAttributes(), 'read_at' => now()]);
        $deliver();
        $fresh = $rows($user)->sole();
        $this->assertNull($fresh->read_at);
        $this->assertNotSame($approval->id, $fresh->id);

        $fresh->markAsRead();
        $deliver();
        $this->assertSame($fresh->id, $rows($user)->sole()->id);
    }

    public function test_publishing_a_new_audience_refreshes_the_returned_senders_badge(): void
    {
        [$approver, $user] = [$this->member(), $this->member()];
        $form = $this->live(['approver_ids' => [$approver->id]]);
        $this->sendBack($this->send($form, $user), $approver);
        $this->actingAs($user);
        $badge = fn() => app(StateService::class)->get()['forms-controller'];
        $republish = function (bool $all) use ($form) {
            $connection = DB::connection();
            $connection->setTransactionManager(new class extends DatabaseTransactionsManager {
                public function addCallback($callback)
                {
                    $callback();
                }
            });

            try {
                $root = Form::findOrFail($form->id);
                $root->update(['audience' => ['all' => $all, 'users' => [], 'departments' => []]]);
                $this->publish($root);
            } finally {
                $connection->setTransactionManager(app('db.transactions'));
            }
        };

        $this->assertTrue($badge());
        $version = StateService::version();

        $republish(false);
        $this->assertFalse($badge());

        $republish(true);
        $this->assertTrue($badge());
        $this->assertSame($version, StateService::version());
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

    public function test_a_long_form_is_split_into_steps_and_an_error_opens_its_page(): void
    {
        $fields = array_map(fn(int $i) => $this->field("q{$i}", 'short_text', $i === 1 ? ['required' => true] : []), range(1, 7));
        $form = $this->live(['per_page' => 5], $this->definition(...$fields));

        Livewire::actingAs($this->member())->test(Fill::class, ['formId' => $form->id])
            ->assertSeeHtml('form.answers.q5')
            ->assertDontSeeHtml('form.answers.q6')
            ->assertDontSee('ثبت گزارش')
            ->set('step', 1)
            ->assertSeeHtml('form.answers.q6')
            ->call('submit')
            ->assertHasErrors('form.answers.q1')
            ->assertSet('step', 0);

        $broken = [$this->field('a', 'short_text'), $this->field('h', 'heading', ['new_page' => true]), $this->field('b', 'short_text')];
        $this->assertSame(['a' => 0, 'h' => 1, 'b' => 1], FieldCatalog::pages($broken, 5));
    }

    public function test_a_form_link_opens_the_form_and_grants_no_access(): void
    {
        $form = $this->live([], $this->definition($this->field('q1', 'short_text')));

        Livewire::withoutLazyLoading()->withQueryParams(['form' => $form->id])->actingAs($this->member())->test(Main::class)
            ->assertSet('formId', $form->id)
            ->assertSeeHtml("focus-chip-{$form->id}")
            ->call('clearFocus')
            ->assertSet('formId', $form->id)
            ->assertDontSeeHtml("focus-chip-{$form->id}");

        $link = fn() => Livewire::actingAs($this->member())->test(Fill::class, ['formId' => $form->id]);

        $publishFor = function (bool $all) use ($form): void {
            $root = Form::findOrFail($form->id);
            $root->update(['audience' => ['all' => $all, 'users' => [], 'departments' => []]]);
            $this->publish($root);
        };

        $publishFor(false);
        $link()->assertSee('این فرم اکنون برای ثبت باز نیست');

        $publishFor(true);
        $link()->assertDontSee('این فرم اکنون برای ثبت باز نیست');

        Form::query()->whereKey($form->id)->toBase()->update(['closed_at' => now()]);
        $link()->assertSee('این فرم اکنون برای ثبت باز نیست');
    }

    public function test_every_field_type_renders_and_a_shown_field_follows_its_source(): void
    {
        $options = ['options' => [['key' => 'a', 'label' => 'گزینه الف'], ['key' => 'b', 'label' => 'گزینه ب']]];
        $types = ['short_text', 'long_text', 'email', 'phone', 'url', 'integer', 'decimal', 'slider', 'scale', 'date', 'time', 'duration', 'multi_choice', 'boolean', 'person', 'file', 'heading', 'note'];
        $form = $this->live(['per_page' => 50], $this->definition(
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

    public function test_forms_list_shows_my_open_draft_then_my_last_report(): void
    {
        $form = $this->live();
        $user = $this->member();
        $list = function () use ($form, $user) {
            Livewire::withoutLazyLoading();

            return Livewire::actingAs($user)->test(Main::class)->set('search', $form->fresh()->live->title);
        };

        $list()->assertSeeHtml('wire:key="toggle-form-waiting-only"')->assertSeeHtml('wire:key="form-action-badge"')->assertSee('بی‌پاسخ')->assertSee('بدون نیاز به تأیید')->assertSee(toJalali($form->fresh()->created_at, 'j F Y'))->assertDontSee('آخرین ویرایش:')->assertSee(str_pad((string) $form->id, 6, '0', STR_PAD_LEFT));
        $draft = $this->saveDraft($form, $user, ['site' => 'a']);
        $list()->assertDontSeeHtml('wire:key="form-action-badge"')->assertSeeHtml('wire:key="form-row-draft"')->assertSee('آخرین ویرایش')->assertDontSeeHtml('wire:key="form-row-sent"');
        $this->submit($draft, $form, $user, ['site' => 'a', 'day' => today()->toDateString()]);
        $list()->assertSeeHtml('wire:key="form-row-sent"')->assertDontSeeHtml('wire:key="form-row-draft"');
    }

    public function test_deciding_opens_the_next_report_and_shows_the_earlier_return_reason_and_late_limit(): void
    {
        Livewire::withoutLazyLoading();
        $approver = $this->member();
        $form = $this->live(['approver_ids' => [$approver->id]]);
        [$first, $second] = [$this->send($form, $this->member()), $this->send($form, $this->member())];

        Livewire::withQueryParams(['tab' => 'waiting'])->actingAs($approver)->test(Main::class)
            ->call('openSubmission', $first->id)
            ->call('refreshLists', $first->id)
            ->assertSet('submissionId', $second->id);

        $returned = [['action' => 'returned', 'label' => 'x', 'note' => 'fix']];
        $this->assertSame('دلیل برگشت پیشین', FormPresenter::notice(FormSubmissionStatus::Submitted, $returned)['label']);
        $this->assertNull(FormPresenter::notice(FormSubmissionStatus::Submitted, []));
        $this->assertArrayHasKey('day', FormPresenter::lateHint(['date_field' => 'day', 'late_days' => 2], null));
        $this->assertSame([], FormPresenter::lateHint(['date_field' => 'day', 'late_days' => 2], $first->id));
    }

    public function test_search_filters_each_tab_by_title_literally_and_restarts_paging(): void
    {
        Livewire::withoutLazyLoading();
        [$approver, $user] = [$this->member(), $this->member()];
        $definition = $this->definition($this->field('site', 'short_text'), $this->field('day', 'date', ['required' => true]));
        $named = function (string $title) use ($approver, $definition) {
            $form = $this->form(['title' => $title, 'definition' => $definition, 'settings' => ['approver_ids' => [$approver->id]]]);
            $this->publish($form);

            return Form::findOrFail($form->id);
        };
        [$hit, $miss] = [$named('Zq%probe'), $named('Zqxprobe')];
        [$sent, $other] = [$this->send($hit, $user), $this->send($miss, $user)];

        Livewire::actingAs($user)->test(Main::class)
            ->set('search', 'Zq%')
            ->assertSeeHtml("wire:key=\"form-forms-{$hit->id}\"")->assertDontSeeHtml("wire:key=\"form-forms-{$miss->id}\"")
            ->call('loadMore')->set('search', 'Zq%p')->assertSet('perPage', 10)
            ->call('switchTab', 'mine')->assertSet('search', '')
            ->set('search', 'Zq%')->assertSeeHtml("data-rf=\"form-{$sent->id}\"")->assertDontSeeHtml("data-rf=\"form-{$other->id}\"")
            ->set('search', 'nothing-here')->assertSee('موردی یافت نشد');

        Livewire::withQueryParams(['tab' => 'waiting'])->actingAs($approver)->test(Main::class)
            ->set('search', 'Zq%')->assertSeeHtml("data-rf=\"form-{$sent->id}\"")->assertDontSeeHtml("data-rf=\"form-{$other->id}\"");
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

    public function test_a_republish_after_the_screen_opened_refuses_save_submit_and_first_upload(): void
    {
        Storage::fake('local');
        $form = $this->live();
        [$user, $newcomer] = [$this->member(), $this->member()];
        $draft = $this->saveDraft($form, $user, ['site' => 'a']);
        $pdf = fn() => [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')];
        $open = fn(User $who) => Livewire::actingAs($who)->test(Fill::class, ['formId' => $form->id])->call('addRow', 'lines');

        foreach (['save', 'submit'] as $action) {
            $screen = $open($user)->set('form.answers.site', 'b');
            $this->publish($form);
            $screen->call($action)->assertHasErrors('form')->assertSet('moved', true);
        }

        foreach ([$user, $newcomer] as $who) {
            $screen = $open($who);
            $row = array_key_first($screen->get('form.answers.lines'));
            $this->publish($form);
            $screen->set("form.uploads.lines.{$row}.photo", $pdf())->assertHasErrors('form');
        }

        $this->assertSame([], Storage::disk('local')->allFiles('forms'));
        $this->assertSame(1, $form->submissions()->count());
        $this->assertEquals([$draft->revision_id, $draft->lock_version, ['site' => 'a']], [$draft->fresh()->revision_id, $draft->fresh()->lock_version, $draft->fresh()->answers]);

        app(ToggleIntakeAction::class)->execute(Form::findOrFail($form->id), $this->builder(), false);

        $this->assertSame(['form'], $this->errorKeys(fn() => $this->saveDraft($form, $newcomer)));
    }

    public function test_an_upload_into_a_hidden_or_removed_spot_is_refused_and_stores_nothing(): void
    {
        Storage::fake('local');
        $form = $this->live([], $this->definition(
            $this->field('site', 'choice', ['options' => [['key' => 'a', 'label' => 'a'], ['key' => 'b', 'label' => 'b']]]),
            $this->field('proof', 'file', ['show_if' => ['field' => 'site', 'op' => 'equals', 'value' => 'b']]),
            $this->field('lines', 'rows', ['fields' => [$this->field('photo', 'file')]]),
        ));
        $pdf = fn() => [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')];

        $screen = Livewire::actingAs($this->member())->test(Fill::class, ['formId' => $form->id])
            ->set('form.answers.site', 'a')
            ->set('form.uploads.proof', $pdf())
            ->assertHasErrors('form')
            ->call('addRow', 'lines');
        $row = array_key_first($screen->get('form.answers.lines'));
        $screen->call('removeRow', 'lines', $row)
            ->set("form.uploads.lines.{$row}.photo", $pdf())
            ->assertHasErrors('form');

        $this->assertSame([], Storage::disk('local')->allFiles('forms'));
        $this->assertSame(0, $form->submissions()->count());
    }

    public function test_malformed_row_state_is_refused_without_breaking_the_screen(): void
    {
        $form = $this->live();
        $screen = Livewire::actingAs($this->member())->test(Fill::class, ['formId' => $form->id]);

        foreach (['oops', ['bad id' => []], array_fill_keys(array_map(fn(int $i) => "r{$i}", range(1, 201)), [])] as $rows) {
            $screen->set('form.answers.lines', $rows)->call('save')->assertHasErrors('form.answers.lines');
        }

        $screen->set('form.answers.lines', 'oops')->call('removeRow', 'lines', 'r1')->call('addRow', 'lines')->assertSuccessful();

        $this->assertCount(1, $screen->get('form.answers.lines'));
        $this->assertSame(0, $form->submissions()->count());
    }

    public function test_a_failed_file_delete_is_logged(): void
    {
        Log::spy();
        FillRules::erase(7, 'forms/7/a.pdf', fn() => false);
        FillRules::erase(7, 'forms/7/a.pdf', fn() => throw new RuntimeException('disk down'));
        Log::shouldHaveReceived('warning')->with('Form files could not be deleted.', ['submission' => 7, 'key' => 'forms/7/a.pdf'])->twice();
    }

    public function test_staff_screens_show_the_published_title_until_the_next_publish(): void
    {
        $form = $this->live();
        $user = $this->member();
        $sent = $this->send($form, $user);
        $form->update(['title' => 'Renamed probe']);
        $screen = function (string $class, array $params = [], array $query = []) use ($user) {
            Livewire::withoutLazyLoading();

            return Livewire::withQueryParams($query)->actingAs($user)->test($class, $params);
        };
        $report = fn() => [$screen(Detail::class, ['submissionId' => $sent->id]), $screen(Main::class, query: ['tab' => 'mine'])];

        foreach ([$screen(Main::class), $screen(Fill::class, ['formId' => $form->id]), ...$report()] as $page) {
            $page->assertSee('Probe form')->assertDontSee('Renamed probe');
        }

        $this->publish($form);

        $screen(Main::class)->assertSee('Renamed probe');
        $screen(Fill::class, ['formId' => $form->id])->assertSee('Renamed probe');

        foreach ($report() as $page) {
            $page->assertSee('Probe form');
        }
    }

    public function test_approval_screens_follow_the_policy_and_the_returned_status(): void
    {
        [$approver, $user, $manager] = [$this->member(), $this->member(), $this->manager()];
        $form = $this->live(['approver_ids' => [$approver->id]]);
        $sent = $this->send($form, $user);
        $main = function (User $who, array $query) {
            Livewire::withoutLazyLoading();

            return Livewire::withQueryParams($query)->actingAs($who)->test(Main::class);
        };
        $detail = function (User $who) use (&$sent) {
            return Livewire::withQueryParams([])->actingAs($who)->test(Detail::class, ['submissionId' => $sent->id]);
        };

        $main($approver, ['tab' => 'waiting'])->assertSeeHtml("data-rf=\"form-{$sent->id}\"")->assertSee($user->name);
        $main($approver, ['open' => $sent->id])->assertSet('tab', 'waiting')->assertSet('submissionId', $sent->id)->assertSet('formId', null);
        $detail($user)->assertDontSeeHtml('form-detail-actions')->call('approve')->assertHasErrors('form');
        $detail($approver)->assertSeeHtml('form-detail-approve')->assertSeeHtml('form-detail-return')->assertDontSeeHtml('form-detail-cancel')
            ->call('sendBack')->assertHasErrors('reason');

        $screen = $detail($approver);
        $this->actingAs($approver);
        $screen->call('approve')->assertHasNoErrors()->assertDispatched('forms-changed')
            ->assertDispatched('toast', message: 'گزارش تأیید شد', type: 'success')->assertDontSeeHtml('form-detail-approve');
        $this->assertSame(FormSubmissionStatus::Approved, $sent->fresh()->status);

        $this->cancel($sent, $manager);
        $this->actingAs($approver);
        $screen->call('approve')->assertHasErrors('form')->assertSee('این گزارش در دسترس نیست')->assertDontSee('void');

        $sent = $this->send($form, $user);
        $this->actingAs($approver);
        $screen = $detail($approver);
        $this->sendBack($sent, $manager, 'first reason');
        $this->actingAs($approver);
        $screen->call('approve')->assertHasErrors('form')->assertSee('first reason');
        $this->assertSame(FormSubmissionStatus::Returned, $sent->fresh()->status);

        $this->actingAs($manager);
        $detail($manager)->assertSeeHtml('form-detail-cancel')->assertDontSeeHtml('form-detail-return')
            ->set('reason', 'not needed')->call('cancelReport')->assertHasNoErrors()->assertSet('reason', '')->assertSee('not needed');
        $this->assertSame(FormSubmissionStatus::Cancelled, $sent->fresh()->status);
    }

    public function test_a_cancelled_report_stays_read_only_for_its_sender_only(): void
    {
        [$approver, $user, $manager] = [$this->member(), $this->member(), $this->manager()];
        $form = $this->live(['approver_ids' => [$approver->id]]);
        $sent = $this->send($form, $user);
        $this->cancel($sent, $manager);
        $main = function (User $who, array $query) {
            Livewire::withoutLazyLoading();

            return Livewire::withQueryParams($query)->actingAs($who)->test(Main::class);
        };

        $main($user, ['tab' => 'mine'])->assertSeeHtml("data-rf=\"form-{$sent->id}\"");
        $main($user, ['open' => $sent->id])->assertSet('tab', 'mine')->assertSet('submissionId', $sent->id)->assertSet('formId', null);
        $main($manager, ['open' => $sent->id])->assertSet('submissionId', null);
        $main($approver, ['open' => $sent->id])->assertSet('submissionId', null);

        Livewire::withQueryParams([])->actingAs($user)->test(Detail::class, ['submissionId' => $sent->id])
            ->assertSee('void')->assertSee($manager->name)->assertDontSeeHtml('form-detail-actions')
            ->assertDontSeeHtml('form-detail-approve')->assertDontSeeHtml('form-detail-cancel');
    }

    public function test_a_returned_report_is_fixed_and_sent_again_from_the_fill_screen(): void
    {
        Storage::fake('local');
        [$approver, $user] = [$this->member(), $this->member()];
        $form = $this->live(['approver_ids' => [$approver->id]]);
        $sent = $this->send($form, $user);
        $this->sendBack($sent, $approver);
        app(ToggleIntakeAction::class)->execute(Form::findOrFail($form->id), $this->builder(), false);
        Livewire::withoutLazyLoading();
        $this->actingAs($user);

        Livewire::withQueryParams(['open' => $sent->id])->test(Main::class)
            ->assertSet('tab', 'mine')->assertSet('formId', $form->id)->assertSet('submissionId', $sent->id);

        $screen = Livewire::withQueryParams([])->test(Fill::class, ['formId' => $form->id, 'submissionId' => $sent->id])
            ->assertSet('draftId', $sent->id)->assertSee('fix it')->assertSee($approver->name)->assertDontSeeHtml('form-fill-discard')
            ->set('form.answers.site', 'b')->call('save')->assertHasNoErrors();
        $this->assertSame(FormSubmissionStatus::Returned, $sent->fresh()->status);

        $row = array_key_first($screen->call('addRow', 'lines')->get('form.answers.lines'));
        $screen->set("form.uploads.lines.{$row}.photo", [UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')])->assertHasNoErrors();
        $file = array_key_first(FillRules::files($sent->fresh()->answers));
        $screen->call('removeFile', $file)->assertHasNoErrors()->call('submit')->assertHasNoErrors()->assertDispatched('form-submitted', id: $sent->id);

        $this->assertSame([FormSubmissionStatus::Submitted, 'b'], [$sent->fresh()->status, $sent->fresh()->answers['site']]);
        Livewire::test(Fill::class, ['formId' => $form->id, 'submissionId' => $sent->id])
            ->assertSet('draftId', null)->assertSeeHtml('form-fill-closed')->call('save')->assertHasErrors('form');
        $this->assertSame(1, $form->submissions()->count());
    }

    public function test_totals_and_carry_over_follow_the_series_without_overwriting_typed_values(): void
    {
        $form = $this->live(['series_by' => ['site'], 'date_field' => 'day'], $this->definition(
            $this->field('site', 'choice', ['required' => true, 'options' => [['key' => 'a', 'label' => 'a'], ['key' => 'b', 'label' => 'b']]]),
            $this->field('day', 'date', ['required' => true]),
            $this->field('qty', 'integer', ['carry_from' => 'qty']),
            $this->field('total', 'calculated', ['calc' => ['op' => 'running_total', 'args' => ['qty']]]),
        ));

        foreach (['a' => 10, 'b' => 100] as $site => $qty) {
            $author = $this->member();
            $this->submit($this->saveDraft($form, $author), $form, $author, ['site' => $site, 'day' => today()->toDateString(), 'qty' => $qty]);
        }

        $user = $this->member();
        $today = ['Year' => (string) jdate()->getYear(), 'Month' => (string) jdate()->getMonth(), 'Day' => (string) jdate()->getDay()];
        $screen = Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id])
            ->assertSet('form.answers.qty', '')
            ->set('form.answers.site', 'a')
            ->assertSet('form.answers.qty', '10')
            ->assertSee(__('resources/form/strings.hints.previous', ['value' => '۱۰']))
            ->assertSee(__('resources/form/strings.hints.totals_note'))
            ->assertSeeHtml('value="۲۰"')
            ->set('form.answers.site', 'b')
            ->assertSet('form.answers.qty', '100')
            ->set('form.answers.site', 'a')
            ->assertSet('form.answers.qty', '10')
            ->set('form.answers.qty', '100')
            ->set('form.answers.site', 'b')
            ->set('form.answers.site', 'a')
            ->assertSet('form.answers.qty', '100')
            ->set('form.answers.qty', '')
            ->set('form.answers.site', 'b')
            ->assertSet('form.answers.qty', '')
            ->set('form.answers.qty', '7')
            ->set('form.answers.site', 'a')
            ->assertSet('form.answers.qty', '7')
            ->assertSeeHtml('value="۱۷"')
            ->set('form.answers.qty', '')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id])->assertSet('form.answers.qty', '');

        $screen->set('form.answers.qty', '7')
            ->set('form.answers.day', $today)
            ->call('submit')
            ->assertHasNoErrors();

        $sent = FormSubmission::findOrFail($screen->get('draftId'));
        $this->assertArrayNotHasKey('total', $sent->answers);

        Livewire::actingAs($user)->test(Detail::class, ['submissionId' => $sent->id])
            ->assertSee('۱۷')
            ->assertSee(__('resources/form/strings.hints.previous', ['value' => '۱۰']));
    }

    public function test_previous_values_stay_on_the_server_until_their_field_is_visible_and_follow_the_series(): void
    {
        $settings = ['series_by' => ['site'], 'approver_ids' => [($approver = $this->member())->id]];
        $when = ['show_if' => ['field' => 'follow', 'op' => 'equals', 'value' => true]];
        $fields = [
            $this->field('site', 'choice', ['required' => true, 'options' => [['key' => 'a', 'label' => 'a'], ['key' => 'b', 'label' => 'b']]]),
            $this->field('follow', 'boolean'),
            $this->field('note', 'short_text', ['carry_from' => 'note'] + $when),
            $this->field('qty', 'integer'),
        ];
        $form = $this->live($settings, $this->definition(...[...$fields, $this->field('total', 'calculated', ['calc' => ['op' => 'running_total', 'args' => ['qty']]] + $when)]));
        $author = $this->member();
        $sent = $this->submit($this->saveDraft($form, $author), $form, $author, ['site' => 'a', 'follow' => '1', 'note' => 'secret-note', 'qty' => 4242]);
        $user = $this->member();
        $screen = Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id])->set('form.answers.site', 'a')->set('form.answers.follow', '0');
        $public = fn() => json_encode($screen->snapshot['data']);
        $hidden = function () use (&$screen, $public) {
            $this->assertStringNotContainsString('secret-note', $public() . $screen->html());
            $this->assertStringNotContainsString('4242', $public());
            $screen->assertDontSee('۴۲۴۲');
        };

        $hidden();
        $screen->set('form.answers.follow', '1')->assertSet('form.answers.note', 'secret-note')->assertSeeHtml('value="۴۲۴۲"');
        $screen->set('form.answers.follow', '0');
        $hidden();
        $screen->set('form.answers.follow', '1')->set('form.answers.site', 'b')->assertSet('form.answers.note', '');
        $screen->set('form.answers.site', 'a')->assertSet('form.answers.note', 'secret-note');
        $screen->set('form.answers.follow', '0')->call('save')->assertHasNoErrors();
        $this->assertArrayNotHasKey('note', FormSubmission::findOrFail($screen->get('draftId'))->answers);
        $hidden();

        $screen->set('form.answers.follow', '1')->set('form.answers.qty', '1')->assertSeeHtml('value="۴۲۴۳"');
        $this->sendBack($sent, $approver);
        $screen->call('save')->assertSet('form.answers.note', '')->assertSet('form.answers.qty', '1')->assertSeeHtml('value="۱"')
            ->assertDontSee('secret-note')->assertDontSee('۴۲۴۳');
        $this->assertArrayNotHasKey('note', FormSubmission::findOrFail($screen->get('draftId'))->answers);

        $other = $this->member();
        $this->submit($this->saveDraft($form, $other), $form, $other, ['site' => 'a', 'follow' => '1', 'note' => 'secret-note']);
        $screen->call('$refresh')->assertSet('form.answers.note', 'secret-note');
        unset($fields[2]['carry_from']);
        $form->update(['definition' => $this->definition(...$fields)]);
        $this->publish($form->refresh());
        $screen->call('$refresh')->assertSet('form.answers.note', '')->assertSet('form.answers.qty', '1')->assertDontSee('secret-note');
        $this->assertStringNotContainsString('secret-note', $public());
    }

    public function test_a_draft_keeps_what_was_suggested_and_what_was_typed_and_never_sends_an_unseen_change(): void
    {
        $settings = ['series_by' => ['site'], 'approver_ids' => [($approver = $this->member())->id]];
        $form = $this->live($settings, $this->definition(
            $this->field('site', 'choice', ['required' => true, 'options' => [['key' => 'a', 'label' => 'a'], ['key' => 'b', 'label' => 'b']]]),
            $this->field('note', 'short_text', ['carry_from' => 'note']),
        ));
        $sources = [];

        foreach (['a' => 'from-a', 'b' => 'from-b'] as $site => $note) {
            $author = $this->member();
            $sources[$site] = $this->submit($this->saveDraft($form, $author), $form, $author, ['site' => $site, 'note' => $note]);
        }

        $user = $this->member();
        $open = fn() => Livewire::actingAs($user)->test(Fill::class, ['formId' => $form->id]);
        $open()->set('form.answers.site', 'a')->assertSet('form.answers.note', 'from-a')->call('save')->assertHasNoErrors();
        $screen = $open()->assertSet('form.answers.note', 'from-a')->set('form.answers.site', 'b')->assertSet('form.answers.note', 'from-b');

        $this->sendBack($sources['b'], $approver);
        $screen->call('submit')->assertHasErrors('form')->assertNotDispatched('form-submitted')->assertSet('form.answers.note', '');
        $draft = FormSubmission::findOrFail($screen->get('draftId'));
        $this->assertSame([FormSubmissionStatus::Draft, false], [$draft->status, isset($draft->answers['note'])]);

        $screen->set('form.answers.site', 'a')->set('form.answers.note', '')->set('form.answers.site', '')->call('save')->assertHasNoErrors();
        $open()->set('form.answers.site', 'a')->assertSet('form.answers.note', '')->call('submit')->assertHasNoErrors()->assertDispatched('form-submitted');
    }

    public function test_the_query_count_is_the_same_for_one_and_fifty_visible_records(): void
    {
        $definition = $this->definition($this->field('lines', 'rows', ['fields' => [$this->field('who', 'person'), $this->field('note', 'short_text')]]));
        $form = $this->live([], $definition);
        [$one, $many] = [$this->member(), $this->member()];

        foreach ([[$one, 1], [$many, 50]] as [$user, $total]) {
            foreach (range(1, $total) as $i) {
                FormSubmission::create(['form_id' => $form->id, 'revision_id' => $form->live_id, 'user_id' => $user->id, 'slot_key' => "u:{$user->id}-{$i}", 'status' => FormSubmissionStatus::Approved, 'answers' => [], 'submitted_at' => now()->subDay(), 'report_date' => today()]);
            }
        }

        $measure = function (User $user, string $class, array $params, array $query, string $marker) {
            Livewire::withoutLazyLoading();
            $screen = Livewire::withQueryParams($query)->actingAs(User::findOrFail($user->id))->test($class, $params);

            if ($class === Main::class) {
                foreach (range(1, 4) as $i) $screen->call('loadMore');
            }

            $screen->call('$refresh');
            DB::flushQueryLog();
            DB::enableQueryLog();
            $screen->call('$refresh');
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return [$queries, substr_count($screen->html(), $marker)];
        };

        [$mineOne, $shownOne] = $measure($one, Main::class, [], ['tab' => 'mine'], 'data-rf="form-');
        [$mineMany, $shownMany] = $measure($many, Main::class, [], ['tab' => 'mine'], 'data-rf="form-');
        $this->assertSame([1, 50], [$shownOne, $shownMany]);
        $this->assertSame($mineOne, $mineMany);

        foreach ([[$one, 1], [$many, 50]] as [$user, $total]) {
            $this->saveDraft($form, $user, ['lines' => array_map(fn(int $i) => ['_id' => "r{$i}", 'who' => $user->id, 'note' => 'x'], range(1, $total))]);
        }

        [$fillOne, $rowsOne] = $measure($one, Fill::class, ['formId' => $form->id], [], 'wire:key="form-row-lines-');
        [$fillMany, $rowsMany] = $measure($many, Fill::class, ['formId' => $form->id], [], 'wire:key="form-row-lines-');
        $this->assertSame([1, 50], [$rowsOne, $rowsMany]);
        $this->assertSame($fillOne, $fillMany);

        [$formsOne, $listedOne] = $measure($one, Main::class, [], [], 'wire:key="form-forms-');

        foreach (range(1, 49) as $i) {
            Form::query()->whereKey($this->form()->id)->update(['live_id' => $form->live_id]);
        }

        [$formsMany, $listedMany] = $measure($one, Main::class, [], [], 'wire:key="form-forms-');
        $this->assertSame(49, $listedMany - $listedOne);
        $this->assertSame($formsOne, $formsMany);

        $approver = $this->member();
        $waits = $this->live(['approver_ids' => [$approver->id]]);
        $waiting = [];

        foreach ([1, 9] as $added) {
            foreach (range(1, $added) as $i) $this->send($waits, $this->member());
            $waiting[] = $measure($approver, Main::class, [], ['tab' => 'waiting'], 'data-rf="form-');
        }

        $this->assertSame([1, 10], array_column($waiting, 1));
        $this->assertSame($waiting[0][0], $waiting[1][0]);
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
            'mount_forms' => function () use (&$main) { $main = Livewire::test(Main::class)->assertSuccessful(); },
            'mount_mine_first_page' => function () use (&$main) {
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

        [$first, $next, $author, $manager] = [$this->member(), $this->member(), $this->member(), $this->manager()];
        $flow = $this->live(['approver_ids' => [$first->id, $next->id]]);
        $report = $this->send($flow, $author);
        $args = fn(User $actor) => [$report->fresh()->lock_version, User::findOrFail($actor->id)];
        $steps += [
            'queue' => fn() => FormSubmission::query()->waitingFor(User::findOrFail($first->id))->get(),
            'approve_step' => fn() => app(ApproveSubmissionAction::class)->execute($report, ...$args($first)),
            'return' => fn() => app(ReturnSubmissionAction::class)->execute($report, 'fix', ...$args($next)),
            'save_returned' => fn() => app(SaveDraftAction::class)->execute($flow, $report->fresh(), ['site' => 'b'], $report->fresh()->lock_version, User::findOrFail($author->id), null, $flow->live_id),
            'resubmit' => fn() => $this->submit($report->fresh(), $flow, User::findOrFail($author->id), ['site' => 'b', 'day' => today()->toDateString()]),
            '_step' => fn() => app(ApproveSubmissionAction::class)->execute($report, ...$args($first)),
            'approve_final' => fn() => app(ApproveSubmissionAction::class)->execute($report, ...$args($next)),
            'reconcile' => fn() => NudgeService::reconcile(FormSubmission::NUDGE_KEY, FormSubmission::class, $report->id),
            'reopen' => fn() => app(ReturnSubmissionAction::class)->execute($report, 'again', ...$args($manager)),
            '_resend' => function () use ($report, $flow, $author, $next) {
                $this->submit($report->fresh(), $flow, User::findOrFail($author->id), ['site' => 'b', 'day' => today()->toDateString()]);
                $next->update(['status' => 'inactive']);
            },
            'approve_vacancy' => fn() => app(ApproveSubmissionAction::class)->execute($report, ...$args($manager)),
            'cancel' => fn() => app(CancelSubmissionAction::class)->execute($report, 'void', ...$args($manager)),
            'late_date' => fn() => app(AllowLateDateAction::class)->execute($flow, $author->id, today()->toDateString(), User::findOrFail($manager->id)),
        ];
        $screen = null;
        $steps += [
            '_screen' => function () use (&$screen, $first, $author) {
                $sent = $this->send($this->live(['approver_ids' => [$first->id]]), $author);
                $screen = Livewire::actingAs(User::findOrFail($first->id))->test(Detail::class, ['submissionId' => $sent->id]);
            },
            'screen_approve' => function () use (&$screen) { $screen->call('approve')->assertHasNoErrors(); },
            'screen_repeat' => function () use (&$screen) { $screen->call('approve')->assertHasNoErrors(); },
        ];
        $tracked = $this->live(['approver_ids' => [$first->id]], $this->definition(
            $this->field('site', 'choice', ['required' => true, 'options' => [['key' => 'a', 'label' => 'a']]]),
            $this->field('day', 'date', ['required' => true]),
            $this->field('qty', 'integer', ['carry_from' => 'qty']),
            $this->field('total', 'calculated', ['calc' => ['op' => 'running_total', 'args' => ['qty']]]),
        ));
        $fillTracked = $sentTracked = null;
        $steps += [
            '_tracked' => function () use (&$sentTracked, $tracked, $author) { $sentTracked = $this->send($tracked, $author)->id; },
            'open_tracked' => function () use (&$fillTracked, $tracked) { $fillTracked = Livewire::actingAs($this->member())->test(Fill::class, ['formId' => $tracked->id]); },
            'refresh_tracked' => function () use (&$fillTracked) { $fillTracked->call('$refresh'); },
            'detail_tracked' => function () use (&$sentTracked, $first) { Livewire::actingAs($first)->test(Detail::class, ['submissionId' => $sentTracked]); },
        ];
        NudgeService::register(new FormNudge());

        $this->assertQueryBudget([
            'approve_final' => 9, 'reconcile' => 6, 'reopen' => 10, 'approve_vacancy' => 9,
            'mount_forms' => 3, 'mount_mine_first_page' => 2, 'load_more' => 2, 'open_form' => 5, 'open_draft' => 4,
            'refresh_referenced' => 4, 'add_row' => 4, 'remove_row' => 4, 'save_new' => 10, 'save_existing' => 11,
            'upload_first' => 10, 'upload_more' => 10, 'remove_file' => 9, 'submit' => 19, 'discard' => 5,
            'open_submission' => 7, 'detail' => 3, 'download' => 4, 'queue' => 3, 'approve_step' => 8, 'return' => 8,
            'save_returned' => 11, 'resubmit' => 14, 'cancel' => 9, 'late_date' => 5,
            'screen_approve' => 9, 'screen_repeat' => 6, 'open_tracked' => 9, 'refresh_tracked' => 5,'detail_tracked' => 6,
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
