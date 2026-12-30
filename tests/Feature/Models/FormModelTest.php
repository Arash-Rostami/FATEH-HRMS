<?php

namespace Tests\Feature\Models;

use App\Models\Department;
use App\Models\Form;
use App\Models\Profile;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FormModelTest extends TestCase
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

    private function member(array $attributes = [], ?string $department = null, string $employment = 'working'): User
    {
        $user = User::factory()->create($attributes + ['status' => 'active', 'role' => 'user', 'type' => 'employee']);

        if ($department) {
            Department::firstOrCreate(['code' => $department], ['name' => $department, 'description' => $department]);
            Profile::factory()->create(['user_id' => $user->id, 'department_id' => $department, 'employment_status' => $employment, 'position' => 'expert']);
        }

        return User::findOrFail($user->id);
    }

    private function audience(bool $all = false, array $users = [], array $departments = []): array
    {
        return ['all' => $all, 'users' => $users, 'departments' => $departments];
    }

    private function published(array $audience, array $root = []): Form
    {
        $owner = $this->member();
        $form = Form::create($root + ['user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $this->audience(true)]);
        $revision = Form::create(['root_id' => $form->id, 'version' => 1, 'user_id' => $owner->id, 'title' => 'Probe form', 'audience' => $audience]);
        $form->update(['live_id' => $revision->id]);

        return $form;
    }

    private function available(Form $form, User $user): bool
    {
        return Form::query()->availableTo($user)->whereKey($form->id)->exists();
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

    public function test_available_to_follows_only_the_live_revision_audience(): void
    {
        $member = $this->member([], 'FMA');
        $outsider = $this->member([], 'FMB');
        $unprofiled = $this->member();

        $this->assertTrue($this->available($this->published($this->audience(true)), $unprofiled));

        $named = $this->published($this->audience(false, [$member->id]));
        $this->assertTrue($this->available($named, $member));
        $this->assertFalse($this->available($named, $outsider));

        $departmental = $this->published($this->audience(false, [], ['FMA']));
        $this->assertTrue($this->available($departmental, $member));
        $this->assertFalse($this->available($departmental, $outsider));
        $this->assertFalse($this->available($departmental, $unprofiled));

        $this->assertFalse($this->available($this->published($this->audience()), $member));
    }

    public function test_available_to_respects_window_closure_template_publication_and_module_switch(): void
    {
        $user = $this->member();
        $everyone = $this->audience(true);

        $this->assertTrue($this->available($this->published($everyone, ['opens_at' => now()->subDay(), 'closes_at' => now()->addDay()]), $user));
        $this->assertFalse($this->available($this->published($everyone, ['opens_at' => now()->addDay()]), $user));
        $this->assertFalse($this->available($this->published($everyone, ['closes_at' => now()->subDay()]), $user));
        $this->assertFalse($this->available($this->published($everyone, ['closed_at' => now()]), $user));
        $this->assertFalse($this->available($this->published($everyone, ['is_template' => true]), $user));

        $draft = Form::create(['user_id' => $user->id, 'title' => 'Draft', 'audience' => $everyone]);
        $this->assertFalse($this->available($draft, $user));

        $live = $this->published($everyone);
        $this->assertFalse(Form::query()->availableTo($user)->whereKey($live->live_id)->exists());

        config(['app.off' => ['forms']]);
        $this->assertFalse($this->available($live, $user));
    }

    public function test_available_to_excludes_inactive_guest_and_terminated_users(): void
    {
        $form = $this->published($this->audience(true));

        $terminated = $this->member([], 'FMA', 'terminated');
        User::query()->whereKey($terminated->id)->update(['status' => 'active']);

        $this->assertFalse($this->available($form, $this->member(['status' => 'inactive'])));
        $this->assertFalse($this->available($form, $this->member(['type' => 'guest'])));
        $this->assertFalse($this->available($form, User::findOrFail($terminated->id)));
    }

    public function test_published_revision_cannot_be_changed_or_deleted_even_when_partly_loaded(): void
    {
        $form = $this->published($this->audience(true));

        $this->assertRejected(fn() => Form::findOrFail($form->live_id)->update(['title' => 'Changed']));
        $this->assertRejected(fn() => Form::query()->select('id', 'title')->findOrFail($form->live_id)->update(['title' => 'Changed']));
        $this->assertRejected(fn() => Form::findOrFail($form->live_id)->delete());
        $this->assertRejected(fn() => Form::query()->select('id', 'title')->findOrFail($form->live_id)->delete());
        $this->assertSame('Probe form', Form::findOrFail($form->live_id)->title);
    }

    public function test_published_root_cannot_be_deleted_but_a_draft_root_can(): void
    {
        $form = $this->published($this->audience(true));

        $this->assertRejected(fn() => Form::findOrFail($form->id)->delete());
        $this->assertRejected(fn() => Form::query()->select('id', 'title')->findOrFail($form->id)->delete());

        $draft = Form::create(['user_id' => $form->user_id, 'title' => 'Draft']);
        $draft->update(['title' => 'Edited']);
        $draft->delete();

        $this->assertNull(Form::find($draft->id));
    }
}
