<?php

namespace Tests\Feature\Support;

use App\Models\Department;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\Profile;
use App\Models\User;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FormAccessPolicyTest extends TestCase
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
        Auth::logout();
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

    private function member(array $abilities = [], array $attributes = []): User
    {
        $user = User::factory()->create($attributes + ['status' => 'active', 'role' => 'user', 'type' => 'employee']);

        if ($abilities) {
            Permission::create(['user_id' => $user->id, 'abilities' => collect($abilities)
                ->map(fn(array $actions, string $module) => ['module' => $module, 'actions' => $actions])
                ->values()
                ->all()]);
        }

        return User::findOrFail($user->id);
    }

    private function full(array $attributes = []): User
    {
        return $this->member(['form' => ['create', 'update'], 'form_submission' => ['view', 'update']], $attributes);
    }

    private function terminated(): User
    {
        $user = $this->full();
        Department::firstOrCreate(['code' => 'FPA'], ['name' => 'FPA', 'description' => 'FPA']);
        Profile::factory()->create(['user_id' => $user->id, 'department_id' => 'FPA', 'employment_status' => 'terminated', 'position' => 'expert']);
        User::query()->whereKey($user->id)->update(['status' => 'active']);

        return User::findOrFail($user->id);
    }

    private function submission(User $owner, array $awaiting = [], array $attributes = [], array $approvers = []): FormSubmission
    {
        $submission = new FormSubmission($attributes + [
            'user_id' => $owner->id,
            'status' => 'submitted',
            'awaiting' => $awaiting,
            'submitted_at' => now(),
        ]);

        return $submission->setRelation('revision', new Form(['settings' => ['approver_ids' => $approvers]]));
    }

    private function published(array $users): Form
    {
        $owner = $this->member();
        $audience = ['all' => false, 'users' => $users, 'departments' => []];
        $form = Form::create(['user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $audience]);
        $revision = Form::create(['root_id' => $form->id, 'version' => 1, 'user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $audience]);
        $form->update(['live_id' => $revision->id]);

        return $form;
    }

    private function verbs(User $user, Form $form, FormSubmission $own, FormSubmission $other): array
    {
        return [
            'build' => FormAccessPolicy::canBuild($user),
            'responses' => FormAccessPolicy::canViewResponses($user),
            'export' => FormAccessPolicy::canExport($user),
            'manage' => FormAccessPolicy::canManageResponses($user),
            'fill' => FormAccessPolicy::canFill($form, $user),
            'viewOwn' => FormAccessPolicy::canView($own, $user),
            'viewOther' => FormAccessPolicy::canView($other, $user),
            'decide' => FormAccessPolicy::canDecide($other, $user),
        ];
    }

    private function assertNoRights(User $user): void
    {
        $verbs = $this->verbs($user, $this->published([$user->id]), $this->submission($user), $this->submission($this->member(), [$user->id], [], [$user->id]));

        $this->assertSame([], array_keys(array_filter($verbs)));
    }

    public function test_every_verb_is_false_when_the_module_is_off(): void
    {
        $user = $this->full();
        config(['app.off' => ['forms']]);

        $this->assertNoRights($user);
    }

    public function test_former_staff_and_guests_lose_every_right(): void
    {
        $this->assertNoRights($this->full(['status' => 'inactive']));
        $this->assertNoRights($this->full(['type' => 'guest']));
        $this->assertNoRights($this->terminated());
    }

    public function test_build_permission_never_reads_answers(): void
    {
        $builder = $this->member(['form' => ['create']]);
        $reader = $this->member(['form_submission' => ['view']]);
        $submission = $this->submission($this->member());

        $this->assertTrue(FormAccessPolicy::canBuild($builder));
        $this->assertFalse(FormAccessPolicy::canViewResponses($builder));
        $this->assertFalse(FormAccessPolicy::canExport($builder));
        $this->assertFalse(FormAccessPolicy::canManageResponses($builder));
        $this->assertFalse(FormAccessPolicy::canView($submission, $builder));

        $this->assertFalse(FormAccessPolicy::canBuild($reader));
        $this->assertTrue(FormAccessPolicy::canExport($reader));
        $this->assertFalse(FormAccessPolicy::canManageResponses($reader));
        $this->assertTrue(FormAccessPolicy::canView($submission, $reader));
    }

    public function test_a_never_submitted_draft_is_private_to_owner_and_developer(): void
    {
        $owner = $this->member();
        $approver = $this->full();
        $draft = $this->submission($owner, [$approver->id], ['status' => 'draft', 'submitted_at' => null], [$approver->id]);

        $developer = $this->member();
        $developer->role = 'developer';

        $this->actingAs($owner);
        $this->assertTrue(FormAccessPolicy::canView($draft));
        $this->assertTrue(FormAccessPolicy::canView($draft, $developer));
        $this->assertFalse(FormAccessPolicy::canView($draft, $approver));
    }

    public function test_only_approvers_of_a_submitted_report_can_view_it(): void
    {
        $seated = $this->member();
        $named = $this->member();
        $submission = $this->submission($this->member(), [$seated->id], [], [$named->id]);

        $this->assertTrue(FormAccessPolicy::canView($submission, $seated));
        $this->assertTrue(FormAccessPolicy::canView($submission, $named));
        $this->assertFalse(FormAccessPolicy::canView($submission, $this->member()));
    }

    public function test_a_cancelled_report_is_closed_to_approvers(): void
    {
        [$owner, $seated, $named] = [$this->member(), $this->member(), $this->member()];
        $submission = $this->submission($owner, [$seated->id], ['status' => 'cancelled'], [$named->id]);

        $this->assertTrue(FormAccessPolicy::canView($submission, $owner));
        $this->assertFalse(FormAccessPolicy::canView($submission, $this->member(['form_submission' => ['view']])));
        $this->assertTrue(FormAccessPolicy::canView($submission, $this->member(['form_submission' => ['view', 'update']])));
        $this->assertFalse(FormAccessPolicy::canView($submission, $seated));
        $this->assertFalse(FormAccessPolicy::canView($submission, $named));
    }

    public function test_only_a_sent_and_uncancelled_report_can_be_cancelled(): void
    {
        [$owner, $manager] = [$this->member(), $this->member(['form_submission' => ['update']])];

        foreach (['draft' => false, 'submitted' => true, 'returned' => true, 'approved' => true, 'cancelled' => false] as $status => $allowed) {
            $this->assertSame($allowed, FormAccessPolicy::canCancel($this->submission($owner, [], ['status' => $status]), $manager), $status);
        }
    }

    public function test_response_viewers_are_allowed_without_loading_the_revision(): void
    {
        $submission = new FormSubmission([
            'user_id' => $this->member()->id,
            'revision_id' => 1,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->assertTrue(FormAccessPolicy::canView($submission, $this->member(['form_submission' => ['view']])));
        $this->assertFalse($submission->relationLoaded('revision'));
    }

    public function test_the_submitter_cannot_decide_their_own_report_whatever_the_id_type(): void
    {
        $owner = $this->full();
        $submission = $this->submission($owner, [$owner->id], ['user_id' => (string) $owner->id]);

        $this->assertFalse(FormAccessPolicy::canDecide($submission, $owner));
        $this->assertFalse(FormAccessPolicy::canDecide($this->submission($owner, [true]), $this->member()));
    }

    public function test_a_seated_approver_decides_only_while_the_report_is_submitted(): void
    {
        $approver = $this->member();
        $owner = $this->member();

        $this->assertTrue(FormAccessPolicy::canDecide($this->submission($owner, [$approver->id]), $approver));

        foreach (['draft', 'returned', 'approved', 'cancelled'] as $status) {
            $this->assertFalse(FormAccessPolicy::canDecide($this->submission($owner, [$approver->id], ['status' => $status]), $approver), $status);
        }
    }

    public function test_a_response_manager_decides_only_when_a_seat_cannot_act(): void
    {
        $manager = $this->member(['form_submission' => ['update']]);
        $owner = $this->member();
        $active = $this->member();
        $gone = $this->member([], ['status' => 'inactive']);

        $this->assertFalse(FormAccessPolicy::canDecide($this->submission($owner, [$active->id]), $manager));
        $this->assertFalse(FormAccessPolicy::canDecide($this->submission($owner), $manager));
        $this->assertTrue(FormAccessPolicy::canDecide($this->submission($owner, [$active->id, $gone->id]), $manager));
        $this->assertTrue(FormAccessPolicy::canDecide($this->submission($owner, [$owner->id]), $manager));
        $this->assertFalse(FormAccessPolicy::canDecide($this->submission($owner, [$gone->id]), $this->member()));
    }

    public function test_can_fill_matches_the_live_audience(): void
    {
        $invited = $this->member();
        $form = $this->published([$invited->id]);

        $this->assertTrue(FormAccessPolicy::canFill($form, $invited));
        $this->assertFalse(FormAccessPolicy::canFill($form, $this->member()));
    }
}
