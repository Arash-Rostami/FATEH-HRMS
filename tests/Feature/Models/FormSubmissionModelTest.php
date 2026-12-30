<?php

namespace Tests\Feature\Models;

use App\Enums\FormSubmissionStatus;
use App\Models\Form;
use App\Models\FormSubmission;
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

    private function published(array $audience): Form
    {
        $owner = $this->member();
        $form = Form::create(['user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $this->audience(true)]);
        $revision = Form::create(['root_id' => $form->id, 'version' => 1, 'user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $audience]);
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

    public function test_transition_allows_only_legal_moves_on_the_current_version(): void
    {
        $form = $this->published($this->audience(true));
        $actor = User::findOrFail($form->user_id);
        $start = ['form_id' => $form->id, 'revision_id' => $form->live_id, 'user_id' => $actor->id, 'slot_key' => 'probe'];

        $this->assertRejected(fn() => (new FormSubmission())->transition(FormSubmissionStatus::Approved, $start, $actor, 0));

        $submission = (new FormSubmission())->transition(FormSubmissionStatus::Draft, $start, $actor, 0);
        $this->assertSame(0, $submission->lock_version);

        $submission->transition(FormSubmissionStatus::Draft, [], $actor, 0);
        $this->assertSame(1, $submission->lock_version);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Draft, [], $actor, 0));

        config(['app.off' => ['forms']]);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Submitted, [], $actor, 1));
        config(['app.off' => []]);

        $submission->transition(FormSubmissionStatus::Submitted, [], $actor, 1);
        $this->assertRejected(fn() => $submission->transition(FormSubmissionStatus::Draft, [], $actor, 2));

        $stored = FormSubmission::findOrFail($submission->id);
        $this->assertSame(FormSubmissionStatus::Submitted, $stored->status);
        $this->assertSame(['draft', 'submitted'], array_column($stored->history, 'action'));
    }
}
