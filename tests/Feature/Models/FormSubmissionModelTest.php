<?php

namespace Tests\Feature\Models;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FormSubmissionModelTest extends TestCase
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
        $user = User::factory()->create(['status' => 'active', 'role' => 'user', 'type' => 'employee']);

        return User::findOrFail($user->id);
    }

    private function audience(bool $all = false): array
    {
        return ['all' => $all, 'users' => [], 'departments' => []];
    }

    private function published(array $audience, array $approvers = []): Form
    {
        $owner = $this->member();
        $form = Form::create(['user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $this->audience(true)]);
        $revision = Form::create(['root_id' => $form->id, 'version' => 1, 'user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $audience, 'settings' => ['approver_ids' => $approvers]]);
        $form->update(['live_id' => $revision->id]);

        return $form;
    }

    private function assertRejected(Closure $write): void
    {
        try {
            $write();
        } catch (ValidationException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The write was not rejected.');
    }

    public function test_submission_cannot_be_deleted(): void
    {
        $form = $this->published($this->audience(true));
        $submission = FormSubmission::create([
            'form_id' => $form->id,
            'revision_id' => $form->live_id,
            'user_id' => $form->user_id,
            'status' => 'draft',
            'slot_key' => 'probe',
        ]);

        $this->assertRejected(fn() => $submission->delete());
        $this->assertNotNull(FormSubmission::find($submission->id));
    }

    private function manager(): User
    {
        $user = $this->member();
        Permission::create(['user_id' => $user->id, 'abilities' => [['module' => 'form_submission', 'actions' => ['view', 'update']]]]);

        return $user;
    }

    private function fixture(Form $form, FormSubmissionStatus $status, array $awaiting = []): FormSubmission
    {
        $id = FormSubmission::create([
            'form_id' => $form->id,
            'revision_id' => $form->live_id,
            'user_id' => $form->user_id,
            'status' => $status,
            'slot_key' => 'fixture-' . $status->value,
            'awaiting' => $awaiting,
            'answers' => ['name' => 'a'],
            'lock_version' => 0,
        ])->id;

        return FormSubmission::findOrFail($id);
    }

    public function test_transition_enforces_the_decision_policy_reason_and_fields(): void
    {
        $form = $this->published($this->audience(true));
        $owner = User::findOrFail($form->user_id);
        [$first, $second, $manager] = [$this->member(), $this->member(), $this->manager()];
        $sent = $this->fixture($form, FormSubmissionStatus::Submitted, [$first->id, $second->id]);
        $move = fn(FormSubmissionStatus $to, array $changes, User $actor, ?string $note = null) => fn() => $sent->transition($to, $changes, $actor, 0, $note);
        $done = ['awaiting' => []];

        $this->assertRejected($move(FormSubmissionStatus::Approved, $done, $owner));
        $this->assertRejected($move(FormSubmissionStatus::Approved, $done, $this->member()));
        $this->assertRejected($move(FormSubmissionStatus::Approved, $done, $first));
        $this->assertRejected($move(FormSubmissionStatus::Submitted, ['awaiting' => [$first->id]], $first));
        $this->assertRejected($move(FormSubmissionStatus::Submitted, ['awaiting' => [$second->id], 'answers' => ['name' => 'b']], $first));
        $this->assertRejected($move(FormSubmissionStatus::Returned, $done, $first, '  '));
        $this->assertRejected($move(FormSubmissionStatus::Returned, [], $first, 'fix'));
        $this->assertRejected($move(FormSubmissionStatus::Cancelled, $done, $owner, 'void'));
        $this->assertRejected($move(FormSubmissionStatus::Cancelled, $done, $manager));
        $this->assertSame(0, FormSubmission::findOrFail($sent->id)->lock_version);

        $move(FormSubmissionStatus::Submitted, ['awaiting' => [$second->id]], $first)();
        $this->assertSame([$second->id], FormSubmission::findOrFail($sent->id)->awaiting);
    }

    public function test_protected_changes_are_refused_outside_transition(): void
    {
        $form = $this->published($this->audience(true));
        $owner = User::findOrFail($form->user_id);

        foreach ([FormSubmissionStatus::Submitted, FormSubmissionStatus::Approved] as $status) {
            $report = $this->fixture($form, $status);
            $this->assertRejected(fn() => $report->update(['answers' => ['name' => 'b']]));
            $this->assertRejected(fn() => $report->fresh()->update(['status' => FormSubmissionStatus::Draft]));
            $this->assertSame(['name' => 'a'], $report->fresh()->answers);
        }

        $returned = $this->fixture($form, FormSubmissionStatus::Returned);
        $this->assertRejected(fn() => $returned->transition(FormSubmissionStatus::Returned, ['answers' => ['name' => 'b']], $this->member(), 0));
        $returned->transition(FormSubmissionStatus::Returned, ['answers' => ['name' => 'b']], $owner, 0);
        $this->assertSame(['name' => 'b'], $returned->fresh()->answers);
        $this->assertRejected(fn() => $returned->update(['answers' => ['name' => 'c']]));
    }

    public function test_a_send_follows_the_approvers_of_the_live_revision(): void
    {
        [$first, $second] = [$this->member(), $this->member()];
        $form = $this->published($this->audience(true), [$first->id, $second->id]);
        $owner = User::findOrFail($form->user_id);
        $old = Form::create(['root_id' => $form->id, 'version' => 2, 'user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $this->audience(true)]);
        $seats = ['awaiting' => [$first->id, $second->id]];

        foreach ([FormSubmissionStatus::Draft, FormSubmissionStatus::Returned] as $status) {
            $report = $this->fixture($form, $status);
            $send = fn(FormSubmissionStatus $to, array $changes) => fn() => $report->transition($to, $changes, $owner, 0);

            $this->assertRejected($send(FormSubmissionStatus::Approved, ['awaiting' => []]));
            $this->assertRejected($send(FormSubmissionStatus::Approved, []));
            $this->assertRejected($send(FormSubmissionStatus::Submitted, ['awaiting' => [$first->id]]));
            $this->assertRejected($send(FormSubmissionStatus::Submitted, [...$seats, 'revision_id' => $old->id]));
            $this->assertSame($status, FormSubmission::findOrFail($report->id)->status);

            $send(FormSubmissionStatus::Submitted, $seats)();
            $this->assertSame([$first->id, $second->id], FormSubmission::findOrFail($report->id)->awaiting);
        }

        $open = $this->published($this->audience(true));
        $sent = $this->fixture($open, FormSubmissionStatus::Returned)->transition(FormSubmissionStatus::Approved, ['awaiting' => []], User::findOrFail($open->user_id), 0);
        $this->assertSame(FormSubmissionStatus::Approved, $sent->status);
    }

    public function test_transition_allows_only_legal_moves_on_the_current_version(): void
    {
        [$first, $second, $manager] = [$this->member(), $this->member(), $this->manager()];
        $form = $this->published($this->audience(true), [$first->id, $second->id]);
        $actor = User::findOrFail($form->user_id);
        $sending = ['awaiting' => [$first->id, $second->id]];
        $start = ['form_id' => $form->id, 'revision_id' => $form->live_id, 'user_id' => $actor->id, 'slot_key' => 'probe'];

        $this->assertRejected(fn() => (new FormSubmission())->transition(FormSubmissionStatus::Approved, $start, $actor, 0));

        $submission = (new FormSubmission())->transition(FormSubmissionStatus::Draft, $start, $actor, 0);
        $this->assertSame(0, $submission->lock_version);

        $submission->transition(FormSubmissionStatus::Draft, [], $actor, 0);
        $this->assertSame(1, $submission->lock_version);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Draft, [], $actor, 0));

        config(['app.off' => ['forms']]);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Submitted, $sending, $actor, 1));
        config(['app.off' => []]);

        $submission->transition(FormSubmissionStatus::Submitted, $sending, $actor, 1);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Draft, [], $actor, 2));

        $stored = FormSubmission::findOrFail($submission->id);
        $this->assertSame(FormSubmissionStatus::Submitted, $stored->status);
        $this->assertSame(['draft', 'submitted'], array_column($stored->history, 'action'));

        $submission->transition(FormSubmissionStatus::Submitted, ['awaiting' => [$second->id]], $first, 2);
        $submission->transition(FormSubmissionStatus::Approved, ['awaiting' => []], $second, 3);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Submitted, $sending, $actor, 4));
        $submission->transition(FormSubmissionStatus::Returned, [], $manager, 4, 'fix');
        $submission->transition(FormSubmissionStatus::Returned, [], $actor, 5);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Draft, [], $actor, 6));
        $submission->transition(FormSubmissionStatus::Cancelled, [], $manager, 6, 'void');
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Returned, [], $manager, 7, 'fix'));

        $this->assertSame(
            ['draft', 'submitted', 'approved_step', 'approved', 'returned', 'cancelled'],
            array_column($submission->history, 'action'),
        );
    }
}
