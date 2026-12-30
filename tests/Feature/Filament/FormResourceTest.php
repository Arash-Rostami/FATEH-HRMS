<?php

namespace Tests\Feature\Filament;

use App\Enums\FormSubmissionStatus;
use App\Filament\Pages\CreateRecord;
use App\Filament\Pages\EditRecord;
use App\Filament\Pages\ListRecords;
use App\Filament\Pages\ViewRecord;
use App\Filament\Resources\FormResource;
use App\Filament\Resources\FormResource\Pages\CreateForm;
use App\Filament\Resources\FormResource\Pages\EditForm;
use App\Filament\Resources\FormResource\Pages\ListForms;
use App\Filament\Resources\FormResource\Pages\ViewForm;
use App\Filament\Resources\FormResource\Schemas\FormTablePresenter;
use App\Livewire\Dashboard\Form\Actions\PublishFormAction;
use App\Livewire\Dashboard\Form\Actions\ToggleIntakeAction;
use App\Models\Department;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Permission;
use App\Models\Profile;
use App\Models\User;
use App\Traits\Filament\HandlesActionExceptions;
use App\Traits\Filament\HandlesSaveExceptions;
use Closure;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FormResourceTest extends TestCase
{
    private const ALL = ['view', 'create', 'update', 'delete'];

    private ?Closure $undoRepeaterFake = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useMysql();
        config(['app.off' => []]);
        app()->setLocale('fa');
        Cache::flush();
        DB::beginTransaction();
        $this->undoRepeaterFake = Repeater::fake();
    }

    protected function tearDown(): void
    {
        ($this->undoRepeaterFake)();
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

    private function admin(array $actions = self::ALL, array $attributes = []): User
    {
        $user = $this->member($attributes + ['role' => 'admin']);
        Permission::create(['user_id' => $user->id, 'abilities' => [['module' => 'form', 'actions' => $actions]]]);

        return $user;
    }

    private function field(string $key, string $type, array $extra = []): array
    {
        return $extra + ['key' => $key, 'type' => $type, 'label' => $key, 'width' => 'full', 'required' => false];
    }

    private function definition(array ...$fields): array
    {
        return ['v' => 1, 'fields' => $fields];
    }

    private function form(User $owner, array $attributes = []): Form
    {
        $form = Form::create($attributes + [
            'user_id' => $owner->id,
            'title' => '0-Probe form',
            'definition' => $this->definition($this->field('name', 'short_text')),
            'audience' => ['all' => true, 'users' => [], 'departments' => []],
            'settings' => [],
        ]);

        return Form::findOrFail($form->id);
    }

    private function publish(Form $form, User $actor): Form
    {
        app(PublishFormAction::class)->execute($form, $actor, $form->lock_version);

        return Form::findOrFail($form->id);
    }

    private function published(User $owner, array $attributes = []): Form
    {
        return $this->publish($this->form($owner, $attributes), $owner);
    }

    private function viewPage(User $user, Form $form): Testable
    {
        return Livewire::actingAs($user)->test(ViewForm::class, ['record' => $form->id]);
    }

    private function edit(User $user, Form $form): Testable
    {
        return Livewire::actingAs($user)->test(EditForm::class, ['record' => $form->id]);
    }

    private function fieldAction(string $name, array $arguments = []): TestAction
    {
        return TestAction::make($name)->schemaComponent('definition.fields', schema: 'form')->arguments($arguments);
    }

    public function test_pages_are_reparented_and_wired_for_exception_presentation(): void
    {
        $this->assertSame(ListRecords::class, get_parent_class(ListForms::class));
        $this->assertSame(CreateRecord::class, get_parent_class(CreateForm::class));
        $this->assertSame(EditRecord::class, get_parent_class(EditForm::class));
        $this->assertSame(ViewRecord::class, get_parent_class(ViewForm::class));

        foreach ([CreateForm::class, EditForm::class] as $page) {
            $this->assertContains(HandlesActionExceptions::class, class_uses_recursive($page));
            $this->assertContains(HandlesSaveExceptions::class, class_uses_recursive($page));
        }
    }

    public function test_guest_inactive_and_terminated_admins_are_refused_despite_their_grants(): void
    {
        $form = $this->form($this->admin());
        $terminated = $this->admin();
        Profile::factory()->create(['user_id' => $terminated->id, 'department_id' => 'FPA', 'employment_status' => 'terminated', 'position' => 'expert']);

        $refused = [
            'guest' => $this->admin(attributes: ['type' => 'guest']),
            'inactive' => $this->admin(attributes: ['status' => 'inactive']),
            'terminated' => $terminated->fresh(),
        ];

        foreach ($refused as $case => $user) {
            $this->actingAs($user);

            $this->assertFalse(FormResource::canViewAny(), $case);
            $this->assertFalse(FormResource::canCreate(), $case);
            $this->assertFalse(FormResource::canEdit($form), $case);
            $this->assertFalse(FormResource::canDelete($form), $case);
            Livewire::actingAs($user)->test(ListForms::class)->assertForbidden();
            $this->edit($user, $form)->assertForbidden();
        }
    }

    public function test_view_only_admin_reads_but_cannot_change_anything(): void
    {
        $form = $this->published($this->admin());
        $form->update(['title' => '0-Changed title']);
        $viewer = $this->admin(['view']);

        Livewire::actingAs($viewer)->test(ListForms::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$form])
            ->assertTableActionHidden('copy', $form)
            ->assertTableActionHidden('delete', $form);

        $this->viewPage($viewer, $form)
            ->assertSuccessful()
            ->assertActionHidden('publish')
            ->assertActionHidden('closeIntake')
            ->assertActionHidden('copy')
            ->assertActionHidden('saveTemplate');

        $this->edit($viewer, $form)->assertForbidden();
        Livewire::actingAs($viewer)->test(CreateForm::class)->assertForbidden();
    }

    public function test_statistics_count_submitted_reports_and_need_the_response_view_permission(): void
    {
        $admin = $this->admin();
        $form = $this->published($admin);

        foreach ([['submitted', now()], ['approved', now()], ['approved', now()], ['draft', null]] as $i => [$status, $submittedAt]) {
            FormSubmission::create([
                'form_id' => $form->id,
                'revision_id' => $form->live_id,
                'user_id' => $this->member()->id,
                'status' => $status,
                'slot_key' => "u:probe{$i}",
                'answers' => [],
                'submitted_at' => $submittedAt,
            ]);
        }

        $this->viewPage($admin, $form)->assertDontSee(__('resources/form/strings.sections.statistics'));

        $reader = $this->admin();
        $reader->permissions()->first()->update(['abilities' => [['module' => 'form', 'actions' => ['view']], ['module' => 'form_submission', 'actions' => ['view']]]]);

        $this->viewPage($reader->fresh(), $form)
            ->assertSee(__('resources/form/strings.submitted_total', ['count' => convertToPersian(3)]))
            ->assertSee(FormSubmissionStatus::Approved->getLabel() . ': ' . convertToPersian(2))
            ->assertSee(FormSubmissionStatus::Submitted->getLabel() . ': ' . convertToPersian(1));
    }

    public function test_module_off_refuses_even_a_developer(): void
    {
        $developer = $this->member(['role' => 'developer']);
        config(['app.off' => ['forms']]);
        $this->actingAs($developer);

        $this->assertFalse(FormResource::canViewAny());
        $this->assertFalse(FormResource::canCreate());
        Livewire::actingAs($developer)->test(ListForms::class)->assertForbidden();
    }

    public function test_list_holds_roots_and_keeps_templates_private_to_their_owner(): void
    {
        $admin = $this->admin();
        $other = $this->admin();
        $published = $this->published($other);
        $mine = $this->form($admin, ['is_template' => true]);
        $theirs = $this->form($other, ['is_template' => true]);
        $revision = $published->live;

        Livewire::actingAs($admin)->test(ListForms::class)
            ->assertCanSeeTableRecords([$published])
            ->assertCanNotSeeTableRecords([$mine, $theirs, $revision])
            ->filterTable('is_template', true)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$published, $theirs]);

        foreach ([$theirs, $revision] as $hidden) {
            try {
                $this->viewPage($admin, $hidden);
                $this->fail("Form {$hidden->id} was reachable by URL.");
            } catch (ModelNotFoundException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_published_form_cannot_be_deleted_while_a_draft_can(): void
    {
        $admin = $this->admin();
        $published = $this->published($admin);
        $draft = $this->form($admin);
        $this->actingAs($admin);

        $this->assertFalse(FormResource::canDelete($published));
        Livewire::actingAs($admin)->test(ListForms::class)
            ->assertTableActionHidden('delete', $published)
            ->callTableAction('delete', $draft);

        $this->assertNull(Form::find($draft->id));

        try {
            $published->delete();
            $this->fail('A published form was deleted.');
        } catch (ValidationException) {
            $this->assertNotNull(Form::find($published->id));
        }
    }

    public function test_create_saves_the_builder_state_as_real_types(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        Livewire::actingAs($admin)->test(CreateForm::class)
            ->fillForm([
                'title' => '  0-Created form  ',
                'definition' => ['fields' => [
                    $this->field('day', 'date', ['required' => true]),
                    $this->field('flag', 'boolean'),
                    $this->field('qty', 'integer', ['min' => '1', 'max' => '9', 'help' => '  ']),
                    $this->field('rate', 'decimal', ['carry_from' => 'qty', 'show_if' => ['field' => 'flag', 'op' => 'equals', 'value' => '1']]),
                    $this->field('why', 'short_text', ['help' => 'Because', 'show_if' => ['field' => 'qty', 'op' => 'equals', 'number' => '2']]),
                    $this->field('total', 'calculated', ['calc' => ['op' => 'sum', 'args' => ['qty', 'rate']]]),
                    $this->field('gap', 'calculated', ['calc' => ['op' => 'subtract', 'first' => 'total', 'second' => 'qty']]),
                    $this->field('items', 'rows', ['fields' => [$this->field('amount', 'integer')]]),
                ]],
                'settings' => ['date_field' => 'day', 'late_days' => '3', 'approver_ids' => [(string) $member->id]],
                'audience' => ['all' => false, 'users' => [(string) $member->id]],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $form = Form::query()->where('user_id', $admin->id)->sole();
        $fields = collect($form->definition['fields'])->keyBy('key');

        $this->assertSame('0-Created form', $form->title);
        $this->assertNull($form->live_id);
        $this->assertSame(1, $form->definition['v']);
        $this->assertTrue(array_is_list($form->definition['fields']));
        $this->assertTrue($fields['day']['required']);
        $this->assertFalse($fields['flag']['required']);
        $this->assertSame([1, 9], [$fields['qty']['min'], $fields['qty']['max']]);
        $this->assertArrayNotHasKey('help', $fields['qty']);
        $this->assertSame('Because', $fields['why']['help']);
        $this->assertTrue($fields['rate']['show_if']['value']);
        $this->assertSame(2, $fields['why']['show_if']['value']);
        $this->assertSame(['qty', 'rate'], $fields['total']['calc']['args']);
        $this->assertSame(['total', 'qty'], $fields['gap']['calc']['args']);
        $this->assertSame('amount', $fields['items']['fields'][0]['key']);
        $this->assertSame(3, $form->settings['late_days']);
        $this->assertSame([$member->id], $form->settings['approver_ids']);
        $this->assertSame([$member->id], $form->audience['users']);
        $this->assertFalse($form->audience['all']);
    }

    public function test_edit_round_trips_the_definition_and_refuses_a_stale_save(): void
    {
        $admin = $this->admin();
        $form = $this->form($admin, ['definition' => $this->definition(
            $this->field('flag', 'boolean'),
            $this->field('why', 'short_text', ['show_if' => ['field' => 'flag', 'op' => 'equals', 'value' => false]]),
        )]);

        $edit = $this->edit($admin, $form)
            ->fillForm(['title' => '0-First save'])
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = Form::findOrFail($form->id);
        $this->assertSame('0-First save', $stored->title);
        $this->assertSame(1, $stored->lock_version);
        $this->assertFalse($stored->definition['fields'][1]['show_if']['value']);

        Form::query()->whereKey($form->id)->update(['lock_version' => 7]);

        $edit->fillForm(['title' => '0-Stale save'])
            ->call('save')
            ->assertNotified(__('resources/form/strings.errors.stale'));

        $stored = Form::findOrFail($form->id);
        $this->assertSame('0-First save', $stored->title);
        $this->assertSame(7, $stored->lock_version);
    }

    public function test_saving_refuses_a_code_shared_by_a_column_and_a_top_level_field(): void
    {
        $admin = $this->admin();
        $clash = [
            $this->field('qty', 'integer'),
            $this->field('items', 'rows', ['fields' => [$this->field('qty', 'integer')]]),
        ];
        $leftover = [
            $this->field('qty', 'integer'),
            $this->field('note_text', 'short_text', ['fields' => [$this->field('qty', 'integer')]]),
        ];
        $keys = ['definition.fields.0.key', 'definition.fields.1.fields.0.key'];
        $message = __('resources/form/strings.errors.duplicate_key', ['field' => 'qty']);
        $stored = fn() => Form::query()->where('user_id', $admin->id);

        $create = Livewire::actingAs($admin)->test(CreateForm::class)
            ->fillForm(['title' => '0-Clash', 'definition' => ['fields' => $clash]])
            ->call('create')
            ->assertHasFormErrors($keys);

        $this->assertSame($message, $create->errors()->first('data.definition.fields.1.fields.0.key'));
        $this->assertSame(0, $stored()->count());

        Livewire::actingAs($admin)->test(CreateForm::class)
            ->fillForm(['title' => '0-Leftover', 'definition' => ['fields' => $leftover]])
            ->call('create')
            ->assertHasNoFormErrors();

        $form = $stored()->sole();

        $this->edit($admin, $form)
            ->set('data.definition.fields.1.type', 'rows')
            ->set('data.definition.fields.1.fields', [$this->field('qty', 'integer')])
            ->call('save')
            ->assertHasFormErrors($keys);

        $this->assertSame(0, Form::findOrFail($form->id)->lock_version);

        $this->edit($admin, $form)
            ->set('data.definition.fields.1.fields', [$this->field('qty', 'integer')])
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = Form::findOrFail($form->id);
        $this->assertSame(1, $saved->lock_version);
        $this->assertArrayNotHasKey('fields', $saved->definition['fields'][1]);
    }

    public function test_publish_from_the_view_page_goes_live_and_keeps_the_page_usable(): void
    {
        $admin = $this->admin();
        $form = $this->form($admin, ['settings' => ['approver_ids' => [$this->member()->id]]]);

        $view = $this->viewPage($admin, $form)
            ->callAction('publish')
            ->assertNotified(__('resources/form/strings.notifications.published'));

        $stored = Form::findOrFail($form->id);
        $this->assertSame(1, $stored->live->version);
        $this->assertSame($stored->lock_version, $view->get('lockVersion'));
        $view->assertActionHidden('publish')->assertActionVisible('closeIntake');
    }

    public function test_publish_of_a_form_changed_elsewhere_is_refused(): void
    {
        $admin = $this->admin();
        $form = $this->form($admin);
        $view = $this->viewPage($admin, $form);
        Form::query()->whereKey($form->id)->update(['lock_version' => 4]);

        $view->callAction('publish')->assertNotified(__('resources/form/strings.errors.stale'));

        $this->assertNull(Form::findOrFail($form->id)->live_id);
    }

    public function test_a_second_close_confirmation_neither_reopens_nor_writes_history(): void
    {
        $admin = $this->admin();
        $form = $this->published($admin);
        $first = $this->viewPage($admin, $form)->mountAction('closeIntake');
        $second = $this->viewPage($admin, $form)->mountAction('closeIntake');

        $first->callMountedAction();
        $closedAt = Form::findOrFail($form->id)->closed_at;
        $this->assertNotNull($closedAt);

        $second->callMountedAction();
        app(ToggleIntakeAction::class)->execute(Form::findOrFail($form->id), $admin, false);

        $stored = Form::findOrFail($form->id);
        $this->assertEquals($closedAt, $stored->closed_at);
        $this->assertSame(['publish', 'close'], array_column($stored->history, 'action'));

        $this->viewPage($admin, $form)->assertActionHidden('closeIntake')->callAction('openIntake');
        app(ToggleIntakeAction::class)->execute(Form::findOrFail($form->id), $admin, true);

        $stored = Form::findOrFail($form->id);
        $this->assertNull($stored->closed_at);
        $this->assertSame(['publish', 'close', 'open'], array_column($stored->history, 'action'));
    }

    public function test_copy_and_template_start_a_clean_draft_owned_by_the_actor(): void
    {
        $owner = $this->admin();
        $actor = $this->admin();
        $form = $this->published($owner, ['closes_at' => now()->addWeek(), 'definition' => $this->definition(
            $this->field('name', 'short_text'),
            $this->field('qty', 'integer'),
        )]);
        $form->update(['definition' => $this->definition($this->field('name', 'short_text'))]);
        $form = $this->publish($form, $owner);
        app(ToggleIntakeAction::class)->execute($form, $owner, false);
        $this->assertArrayHasKey('retired', $form->definition);

        $this->viewPage($actor, $form)->callAction('copy');
        Livewire::actingAs($actor)->test(ListForms::class)->callTableAction('copy', $form);
        $this->viewPage($actor, $form)->callAction('saveTemplate');

        $copies = Form::query()->where('user_id', $actor->id)->orderBy('id')->get();
        $this->assertSame([false, false, true], $copies->pluck('is_template')->all());

        foreach ($copies as $copy) {
            $this->assertNull($copy->root_id);
            $this->assertNull($copy->live_id);
            $this->assertNull($copy->version);
            $this->assertNull($copy->closes_at);
            $this->assertNull($copy->closed_at);
            $this->assertSame([], $copy->history);
            $this->assertSame(0, $copy->lock_version);
            $this->assertArrayNotHasKey('retired', $copy->definition);
        }

        $template = $copies->last();
        $this->viewPage($actor, $template)
            ->assertActionHidden('publish')
            ->assertActionHidden('closeIntake')
            ->assertActionHidden('saveTemplate')
            ->callAction('copy');

        $this->assertFalse(Form::query()->where('user_id', $actor->id)->latest('id')->first()->is_template);
    }

    public function test_duplicating_a_question_renews_keys_and_remaps_inner_references(): void
    {
        $admin = $this->admin();
        $form = $this->form($admin, ['definition' => $this->definition(
            $this->field('flag', 'boolean'),
            $this->field('items', 'rows', [
                'show_if' => ['field' => 'flag', 'op' => 'filled'],
                'fields' => [
                    $this->field('amount', 'integer'),
                    $this->field('price', 'integer', ['show_if' => ['field' => 'amount', 'op' => 'filled']]),
                    $this->field('line', 'calculated', ['calc' => ['op' => 'multiply', 'args' => ['amount', 'price']]]),
                ],
            ]),
        )]);

        $state = $this->edit($admin, $form)
            ->callAction($this->fieldAction('clone', ['item' => 1]))
            ->get('data.definition.fields');

        $this->assertCount(3, $state);
        [, $original, $copy] = array_values($state);
        $originalKeys = [$original['key'], ...array_column($original['fields'], 'key')];
        $copyFields = array_values($copy['fields']);
        $copyKeys = [$copy['key'], ...array_column($copyFields, 'key')];

        $this->assertSame(['items', 'amount', 'price', 'line'], $originalKeys);
        $this->assertSame([], array_intersect($originalKeys, $copyKeys));
        $this->assertCount(4, array_unique($copyKeys));
        $this->assertSame('flag', $copy['show_if']['field']);
        $this->assertSame($copyFields[0]['key'], $copyFields[1]['show_if']['field']);
        $this->assertSame([$copyFields[0]['key'], $copyFields[1]['key']], array_values($copyFields[2]['calc']['args']));
    }

    public function test_key_and_type_lock_only_for_a_field_matching_a_live_key_and_type(): void
    {
        $admin = $this->admin();
        $form = $this->published($admin, ['definition' => $this->definition(
            $this->field('name', 'short_text'),
            $this->field('qty', 'integer'),
        )]);
        $form->update(['definition' => $this->definition(
            $this->field('name', 'short_text'),
            $this->field('qty', 'short_text'),
            $this->field('fresh', 'short_text'),
        )]);

        $this->edit($admin, $form)
            ->assertFormFieldDisabled('definition.fields.0.key')
            ->assertFormFieldDisabled('definition.fields.0.type')
            ->assertFormFieldEnabled('definition.fields.1.key')
            ->assertFormFieldEnabled('definition.fields.1.type')
            ->assertFormFieldEnabled('definition.fields.2.key')
            ->set('data.definition.fields.2.key', 'name')
            ->assertFormFieldEnabled('definition.fields.2.key');
    }

    public function test_sortable_columns_order_the_table(): void
    {
        $admin = $this->admin();
        $first = $this->form($admin, ['title' => '0-Sort a']);
        $second = $this->form($admin, ['title' => '0-Sort b']);
        Form::query()->whereKey($first->id)->toBase()->update(['created_at' => '2026-01-01 10:00:00', 'updated_at' => '2026-01-02 10:00:00']);
        Form::query()->whereKey($second->id)->toBase()->update(['created_at' => '2026-02-01 10:00:00', 'updated_at' => '2026-02-02 10:00:00']);

        $list = Livewire::actingAs($admin)->test(ListForms::class)->searchTable('0-Sort');

        foreach (['title', 'created_at', 'updated_at'] as $column) {
            foreach (['asc' => [$first->id, $second->id], 'desc' => [$second->id, $first->id]] as $direction => $expected) {
                $list->sortTable($column, $direction);

                $this->assertSame($expected, $list->instance()->getTableRecords()->pluck('id')->all(), "{$column} {$direction}");
            }
        }
    }

    public function test_created_at_filter_scopes_the_list_from_either_side(): void
    {
        $admin = $this->admin();
        $old = $this->form($admin, ['title' => '0-Old']);
        $new = $this->form($admin, ['title' => '0-New']);
        Form::query()->whereKey($old->id)->toBase()->update(['created_at' => '2026-01-10 10:00:00']);
        Form::query()->whereKey($new->id)->toBase()->update(['created_at' => '2026-03-10 10:00:00']);

        Livewire::actingAs($admin)->test(ListForms::class)
            ->filterTable('created_at', ['from' => '2026-02-01'])
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$old])
            ->filterTable('created_at', ['until' => '2026-02-01'])
            ->assertCanSeeTableRecords([$old])
            ->assertCanNotSeeTableRecords([$new]);
    }

    public function test_group_and_query_closures_use_correct_param_names(): void
    {
        $contents = file_get_contents(base_path('app/Filament/Resources/FormResource/Schemas/FormTablePresenter.php'));

        preg_match_all('/\b(?:modifyQueryUsing|query)\s*\(\s*(?:static\s+)?(?:function|fn)\s*\(([^)]*)\)/', $contents, $single);
        preg_match_all('/\b(?:true|false|blank):\s*fn\s*\(([^)]*)\)/', $contents, $ternary);

        $this->assertCount(3, $ternary[1]);

        foreach ([...$single[1], ...$ternary[1]] as $parameters) {
            $this->assertMatchesRegularExpression('/\$(?:query|q)\b/', $parameters);
        }
    }

    public function test_edit_heading_names_the_form(): void
    {
        $admin = $this->admin();
        $form = $this->form($admin, ['title' => '0-Heading form']);

        $this->assertStringContainsString($form->title, (string) $this->edit($admin, $form)->instance()->getHeading());
    }

    public function test_intake_and_publish_actions_refuse_a_view_only_admin_even_when_invoked_directly(): void
    {
        $form = $this->published($this->admin());
        $this->actingAs($this->admin(['view']));
        $page = new ViewForm;

        foreach ([
            'publish' => fn() => (FormTablePresenter::publishAction()->getActionFunction())($form, $page),
            'close' => fn() => (FormTablePresenter::closeAction()->getActionFunction())($form),
            'open' => fn() => (FormTablePresenter::openAction()->getActionFunction())($form),
        ] as $name => $invoke) {
            try {
                $invoke();
                $this->fail("{$name} ran for a view-only admin.");
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode(), $name);
            }
        }

        $this->assertNull(Form::findOrFail($form->id)->closed_at);
    }

    public function test_changing_a_field_type_clears_its_carry_over_source(): void
    {
        $admin = $this->admin();
        $form = $this->form($admin, ['definition' => $this->definition(
            $this->field('qty', 'integer'),
            $this->field('rate', 'integer', ['carry_from' => 'qty']),
        )]);

        $this->edit($admin, $form)
            ->assertSet('data.definition.fields.1.carry_from', 'qty')
            ->set('data.definition.fields.1.type', 'short_text')
            ->assertSet('data.definition.fields.1.carry_from', null)
            ->call('save')
            ->assertHasNoFormErrors();
    }

    public function test_saving_a_published_form_with_a_retired_field_unchanged_adds_no_changes(): void
    {
        $admin = $this->admin();
        $form = $this->published($admin, [
            'settings' => ['approver_ids' => [$this->member()->id]],
            'definition' => $this->definition($this->field('name', 'short_text'), $this->field('qty', 'integer')),
        ]);
        $form->update(['definition' => $this->definition($this->field('name', 'short_text'))]);
        $form = $this->publish($form, $admin);
        $this->assertArrayHasKey('retired', $form->definition);
        $this->assertFalse($form->hasUnpublishedChanges());

        $this->edit($admin, $form)->call('save')->assertHasNoFormErrors();

        $this->assertFalse(Form::findOrFail($form->id)->hasUnpublishedChanges());
    }

    public function test_query_budget_per_form_action_stays_at_the_recorded_ceiling(): void
    {
        $admin = $this->admin();
        $approvers = [$this->member()->id, $this->member()->id];
        $fields = [
            $this->field('day', 'date', ['required' => true]),
            $this->field('flag', 'boolean'),
            $this->field('pick', 'choice', ['options' => [['key' => 'a', 'label' => 'A', 'number' => 1]]]),
            ...array_map(fn(int $i) => $this->field("qty_{$i}", 'integer', ['show_if' => ['field' => 'flag', 'op' => 'filled']]), range(1, 20)),
            $this->field('items', 'rows', ['fields' => [$this->field('amount', 'integer'), $this->field('price', 'integer')]]),
        ];
        $settings = ['date_field' => 'day', 'approver_ids' => $approvers];
        $definition = $this->definition(...$fields);
        $attributes = ['definition' => $definition, 'settings' => $settings, 'audience' => ['all' => false, 'users' => $approvers, 'departments' => [(string) Department::getCachedOptions()->keys()->first()]]];
        $form = $this->published($admin, $attributes);
        $copyable = $this->published($admin, $attributes);
        $draft = $this->form($admin, $attributes);
        $large = $this->published($admin, $attributes);
        $this->actingAs($admin);

        $list = $view = $create = $edit = $blurred = null;

        $this->assertQueryBudget([
            'list_mount_few' => 4,
            'list_mount_many' => 4,
            'list_search' => 4,
            'list_sort' => 4,
            'list_template_filter' => 1,
            'list_row_copy' => 11,
            'list_row_delete' => 11,
            'create_mount' => 0,
            'create_submit' => 1,
            'view_mount' => 3,
            'view_publish_modal' => 2,
            'view_publish' => 10,
            'view_close' => 6,
            'view_open' => 6,
            'view_copy' => 5,
            'view_save_template' => 5,
            'edit_mount' => 3,
            'edit_label_blur' => 2,
            'edit_type_change' => 2,
            'edit_add_field' => 2,
            'edit_duplicate_field' => 2,
            'edit_save' => 4,
            'edit_stale_save' => 3,
            'draft_blur' => 1,
            'global_search' => 3,
            'menu_off' => 0,
        ], [
            '_warm' => function () {
                User::getCachedActiveOptions();
                User::getCachedAllOptions();
                Department::getCachedOptions();
            },
            'list_mount_few' => function () use (&$list) {
                $list = Livewire::test(ListForms::class)->assertSuccessful();
            },
            '_many' => function () use ($attributes) {
                foreach (range(1, 8) as $i) {
                    $this->published($this->admin(), $attributes);
                }
                User::getCachedActiveOptions();
                User::getCachedAllOptions();
            },
            'list_mount_many' => function () use (&$list) {
                $list = Livewire::test(ListForms::class)->assertSuccessful();
            },
            'list_search' => function () use (&$list) {
                $list->searchTable('0-Probe');
            },
            'list_sort' => function () use (&$list) {
                $list->sortTable('title');
            },
            'list_template_filter' => function () use (&$list) {
                $list->filterTable('is_template', true);
            },
            '_reset' => function () use (&$list) {
                $list = Livewire::test(ListForms::class);
            },
            'list_row_copy' => function () use (&$list, $draft) {
                $list->callTableAction('copy', $draft);
            },
            'list_row_delete' => function () use (&$list, $draft) {
                $list->callTableAction('delete', $draft);
            },
            'create_mount' => function () use (&$create) {
                $create = Livewire::test(CreateForm::class)->assertSuccessful();
            },
            '_fill' => function () use (&$create, $definition, $settings) {
                $create->fillForm(['title' => '0-Budget created', 'definition' => ['fields' => $definition['fields']], 'settings' => $settings]);
            },
            'create_submit' => function () use (&$create) {
                $create->call('create')->assertHasNoFormErrors();
            },
            'view_mount' => function () use (&$view, $form) {
                $view = Livewire::test(ViewForm::class, ['record' => $form->id])->assertSuccessful();
            },
            '_change' => function () use (&$view, $form) {
                Form::findOrFail($form->id)->update(['title' => '0-Probe changed']);
                $view = Livewire::test(ViewForm::class, ['record' => $form->id]);
            },
            'view_publish_modal' => function () use (&$view) {
                $view->mountAction('publish');
            },
            'view_publish' => function () use (&$view) {
                $view->callMountedAction()->assertNotified(__('resources/form/strings.notifications.published'));
            },
            'view_close' => function () use (&$view) {
                $view->callAction('closeIntake');
            },
            'view_open' => function () use (&$view) {
                $view->callAction('openIntake');
            },
            'view_copy' => function () use (&$view) {
                $view->callAction('copy');
            },
            'view_save_template' => function () use (&$view) {
                $view->callAction('saveTemplate');
            },
            'edit_mount' => function () use (&$edit, $large) {
                $edit = Livewire::test(EditForm::class, ['record' => $large->id])->assertSuccessful();
            },
            'edit_label_blur' => function () use (&$edit) {
                $edit->set('data.definition.fields.3.label', 'Renamed');
            },
            'edit_type_change' => function () use (&$edit) {
                $edit->set('data.definition.fields.1.type', 'short_text');
            },
            '_restore' => function () use (&$edit) {
                $edit->set('data.definition.fields.1.type', 'boolean');
            },
            'edit_add_field' => function () use (&$edit) {
                $edit->callAction($this->fieldAction('add'));
            },
            '_label' => function () use (&$edit) {
                $edit->set('data.definition.fields.24.label', 'Added');
            },
            'edit_duplicate_field' => function () use (&$edit) {
                $edit->callAction($this->fieldAction('clone', ['item' => 3]));
            },
            'edit_save' => function () use (&$edit) {
                $edit->call('save')->assertHasNoFormErrors();
            },
            '_stale' => function () use (&$edit, $large) {
                $edit = Livewire::test(EditForm::class, ['record' => $large->id]);
                Form::query()->whereKey($large->id)->update(['lock_version' => 99]);
            },
            'edit_stale_save' => function () use (&$edit) {
                $edit->call('save')->assertNotified(__('resources/form/strings.errors.stale'));
            },
            '_draft' => function () use (&$blurred, $copyable, $admin) {
                $blurred = Livewire::test(EditForm::class, ['record' => $this->form($admin, ['definition' => $copyable->definition])->id]);
            },
            'draft_blur' => function () use (&$blurred) {
                $blurred->set('data.definition.fields.3.label', 'Renamed');
            },
            'global_search' => function () {
                $this->assertNotEmpty(FormResource::getGlobalSearchResults('0-Probe'));
            },
            '_off' => fn() => config(['app.off' => ['forms']]),
            'menu_off' => function () {
                $this->assertFalse(FormResource::canAccess());
            },
        ]);
    }
}
