<?php

namespace Tests\Feature\Livewire\Dashboard;

use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Models\Form;
use App\Models\Permission;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

        $this->fail("Publish was not refused: {$case}");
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
