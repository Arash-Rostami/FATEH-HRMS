<?php

namespace Tests\Feature\Services\Form;

use App\Models\User;
use App\Services\Form\FieldCatalog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FieldCatalogTest extends TestCase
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

    private function field(string $key, string $type, array $extra = []): array
    {
        return $extra + ['key' => $key, 'type' => $type, 'label' => $key];
    }

    private function definition(array ...$fields): array
    {
        return ['v' => 1, 'fields' => $fields];
    }

    private function errors(mixed $definition, mixed $settings = [], ?array $previous = null): array
    {
        return app(FieldCatalog::class)->errors($definition, $settings, $previous);
    }

    private function assertError(string $error, array $errors, string $field = '', string $case = ''): void
    {
        $this->assertContains(__("resources/form/strings.errors.{$error}", ['field' => $field]), $errors, $case);
    }

    public function test_a_complete_valid_definition_has_no_errors(): void
    {
        $options = [['key' => 'a', 'label' => 'A', 'number' => 1], ['key' => 'b', 'label' => 'B', 'number' => 2]];
        $definition = $this->definition(
            $this->field('day', 'date', ['required' => true]),
            $this->field('shift', 'choice', ['required' => true, 'options' => $options]),
            $this->field('qty', 'integer', ['carry_from' => 'qty']),
            $this->field('rate', 'decimal', ['carry_from' => 'qty']),
            $this->field('begin', 'time'),
            $this->field('finish', 'time'),
            $this->field('spent', 'calculated', ['calc' => ['op' => 'duration', 'args' => ['begin', 'finish']]]),
            $this->field('items', 'rows', ['fields' => [
                $this->field('amount', 'integer'),
                $this->field('price', 'decimal'),
                $this->field('line', 'calculated', ['calc' => ['op' => 'multiply', 'args' => ['amount', 'price']]]),
            ]]),
            $this->field('total', 'calculated', ['calc' => ['op' => 'row_sum', 'args' => ['items', 'line']]]),
            $this->field('weight', 'calculated', ['calc' => ['op' => 'option_number', 'args' => ['shift']]]),
            $this->field('gap', 'calculated', ['calc' => ['op' => 'subtract', 'args' => ['total', 'weight']]]),
            $this->field('running', 'calculated', ['calc' => ['op' => 'running_total', 'args' => ['qty']]]),
            $this->field('why', 'short_text', ['show_if' => ['field' => 'shift', 'op' => 'equals', 'value' => 'a']]),
        );
        $settings = [
            'unique_by' => ['@person', '@date', 'shift'],
            'series_by' => ['shift'],
            'date_field' => 'day',
            'late_days' => 0,
            'approver_ids' => [$this->member()->id],
        ];

        $this->assertSame([], $this->errors($definition, $settings));
    }

    public function test_version_list_shape_labels_and_required_flags_are_enforced(): void
    {
        $field = $this->field('name', 'short_text');

        $this->assertError('version', $this->errors(['v' => 2, 'fields' => [$field]]));
        $this->assertError('version', $this->errors(['fields' => [$field]]));
        $this->assertError('empty', $this->errors(['v' => 1, 'fields' => ['name' => $field]]));
        $this->assertError('label', $this->errors($this->definition(['label' => ' '] + $field)), 'name');
        $this->assertError('required', $this->errors($this->definition($field + ['required' => 'false'])), 'name');
        $this->assertError('required', $this->errors($this->definition($field + ['required' => null])), 'name');
        $this->assertError('duplicate_key', $this->errors($this->definition($field, $field)), 'name');
        $this->assertError('options_invalid', $this->errors($this->definition(
            $this->field('pick', 'choice', ['options' => [['key' => 'a', 'label' => ['A']]]]),
        )), 'pick');
    }

    public function test_broken_input_returns_errors_instead_of_crashing(): void
    {
        $name = $this->field('name', 'short_text');

        $this->assertError('field', $this->errors(['v' => 1, 'fields' => ['oops']]));
        $this->assertError('settings', $this->errors($this->definition($name), 'oops'));
        $this->assertError('fields', $this->errors($this->definition($this->field('qty', 'integer', ['fields' => 'oops']))), 'qty');
        $this->assertError('rows_empty', $this->errors($this->definition($this->field('items', 'rows', ['fields' => 'oops']))), 'items');

        $errors = $this->errors($this->definition(
            $this->field('items', 'rows', ['fields' => ['x', 'y']]),
            $this->field('total', 'calculated', ['calc' => ['op' => 'row_sum', 'args' => ['items', 'x']]]),
        ));

        $this->assertError('field', $errors);
        $this->assertError('calc', $errors, 'total');
    }

    public function test_sources_of_show_if_calc_and_carry_from_are_checked(): void
    {
        $qty = $this->field('qty', 'integer');
        $tags = $this->field('tags', 'multi_choice', ['options' => [['key' => 'a', 'label' => 'A']]]);
        $pick = $this->field('pick', 'choice', ['options' => [['key' => 'a', 'label' => 'A']]]);
        $items = $this->field('items', 'rows', ['fields' => [$this->field('amount', 'integer')]]);
        $show = fn(array $rule) => $this->field('why', 'short_text', ['show_if' => $rule]);
        $calc = fn(string $op, array $args) => $this->field('out', 'calculated', ['calc' => ['op' => $op, 'args' => $args]]);

        $cases = [
            'later show_if source' => ['show_if', 'why', [$show(['field' => 'qty', 'op' => 'filled']), $qty]],
            'rows show_if source' => ['show_if', 'why', [$items, $show(['field' => 'items', 'op' => 'filled'])]],
            'multi choice equals' => ['show_if', 'why', [$tags, $show(['field' => 'tags', 'op' => 'equals', 'value' => 'a'])]],
            'nested in value' => ['show_if', 'why', [$qty, $show(['field' => 'qty', 'op' => 'in', 'value' => [['a']]])]],
            'later calc argument' => ['calc', 'out', [$calc('sum', ['qty', 'qty']), $qty]],
            'typed expression' => ['calc', 'out', [$qty, $calc('qty * 2', ['qty'])]],
            'option without number' => ['calc', 'out', [$pick, $calc('option_number', ['pick'])]],
            'running total in rows' => ['calc', 'out', [$this->field('items', 'rows', ['fields' => [$qty, $calc('running_total', ['qty'])]])]],
            'unknown carry_from' => ['carry_from', 'qty', [$qty + ['carry_from' => 'ghost']]],
            'carry_from on a column' => ['carry_from', 'amount', [$qty, $this->field('items', 'rows', ['fields' => [$this->field('amount', 'integer', ['carry_from' => 'qty'])]])]],
            'carry_from a total' => ['carry_from', 'qty', [$this->field('sum', 'calculated', ['calc' => ['op' => 'running_total', 'args' => ['base']]]), $qty + ['carry_from' => 'sum']]],
            'mismatched carry_from' =>['carry_from', 'day', [$qty, $this->field('day', 'date', ['carry_from' => 'qty'])]],
        ];

        foreach ($cases as $case => [$error, $field, $fields]) {
            $this->assertError($error, $this->errors($this->definition(...$fields)), $field, $case);
        }
    }

    public function test_date_field_must_be_a_required_always_shown_date(): void
    {
        $day = $this->field('day', 'date', ['required' => true]);
        $flag = $this->field('flag', 'boolean');

        $this->assertError('date_field', $this->errors($this->definition($this->field('day', 'date')), ['date_field' => 'day']));
        $this->assertError('date_field', $this->errors($this->definition($flag, $day + ['show_if' => ['field' => 'flag', 'op' => 'filled']]), ['date_field' => 'day']));
        $this->assertError('date_field', $this->errors($this->definition($flag), ['date_field' => 'flag']));
        $this->assertError('date_field_required', $this->errors($this->definition($day), ['unique_by' => ['@date']]));
        $this->assertError('date_field_required', $this->errors($this->definition($day), ['series_by' => ['@date']]));
        $this->assertError('date_field_required', $this->errors($this->definition($day), ['late_days' => 3]));
        $this->assertError('late_days', $this->errors($this->definition($day), ['date_field' => 'day', 'late_days' => -1]));
        $this->assertError('late_days', $this->errors($this->definition($day), ['date_field' => 'day', 'late_days' => '3']));
    }

    public function test_identity_lists_and_approvers_are_checked(): void
    {
        $definition = $this->definition($this->field('qty', 'integer'), $this->field('name', 'short_text', ['required' => true]));
        $active = $this->member()->id;

        $this->assertError('unique_by', $this->errors($definition, ['unique_by' => ['qty']]));
        $this->assertError('unique_by', $this->errors($definition, ['unique_by' => ['name']]));
        $this->assertError('series_by', $this->errors($definition, ['series_by' => ['@person', '@person']]));

        foreach ([[(string) $active], [$active, $active], [$this->member(['status' => 'inactive'])->id], [$this->member(['type' => 'guest'])->id]] as $ids) {
            $this->assertError('approvers', $this->errors($definition, ['approver_ids' => $ids]), '', json_encode($ids));
        }
    }

    public function test_numeric_bounds_and_help_are_checked(): void
    {
        foreach (['integer', 'decimal'] as $type) {
            $bounded = fn(array $extra) => $this->errors($this->definition($this->field('qty', $type, $extra)));

            $this->assertError('bounds', $bounded(['min' => 10, 'max' => 2]), 'qty', $type);
            $this->assertSame([], $bounded(['min' => 2, 'max' => 2]), $type);
            $this->assertSame([], $bounded(['min' => 10]), $type);
        }

        $help = fn(mixed $value) => $this->errors($this->definition($this->field('name', 'short_text', ['help' => $value])));

        $this->assertError('help', $help(['x']), 'name');
        $this->assertSame([], $help('Why'));
    }

    public function test_show_if_accepts_only_operators_and_values_that_fit_the_source(): void
    {
        $options = [['key' => 'a', 'label' => 'A']];
        $sources = [
            'text' => 'short_text',
            'flag' => 'boolean',
            'num' => 'integer',
            'pick' => 'choice',
            'tags' => 'multi_choice',
        ];
        $errors = fn(string $source, array $rule) => $this->errors($this->definition(
            $this->field($source, $sources[$source], in_array($source, ['pick', 'tags'], true) ? ['options' => $options] : []),
            $this->field('why', 'short_text', ['show_if' => ['field' => $source] + $rule]),
        ));

        $refused = [
            ['text', ['op' => 'equals', 'value' => 'a']],
            ['flag', ['op' => 'equals', 'value' => '1']],
            ['num', ['op' => 'equals', 'value' => '2']],
            ['num', ['op' => 'in', 'value' => [2]]],
            ['pick', ['op' => 'equals', 'value' => 'gone']],
            ['pick', ['op' => 'in', 'value' => ['a', 'gone']]],
            ['pick', ['op' => 'in', 'value' => []]],
            ['tags', ['op' => 'not_equals', 'value' => 'a']],
        ];
        $accepted = [
            ['text', ['op' => 'filled']],
            ['flag', ['op' => 'not_equals', 'value' => false]],
            ['num', ['op' => 'equals', 'value' => 2.5]],
            ['pick', ['op' => 'equals', 'value' => 'a']],
            ['tags', ['op' => 'in', 'value' => ['a']]],
        ];

        foreach ($refused as [$source, $rule]) {
            $this->assertError('show_if', $errors($source, $rule), 'why', $source . json_encode($rule));
        }

        foreach ($accepted as [$source, $rule]) {
            $this->assertSame([], $errors($source, $rule), $source . json_encode($rule));
        }
    }

    public function test_approvers_preview_uses_the_given_active_ids_without_querying(): void
    {
        $definition = $this->definition($this->field('name', 'short_text'));
        $preview = fn(array $approvers, array $active) => app(FieldCatalog::class)->errors($definition, ['approver_ids' => $approvers], null, $active);

        DB::enableQueryLog();

        $this->assertSame([], $preview([5, 6], [4, 5, 6]));
        $this->assertError('approvers', $preview([5, 7], [5]));
        $this->assertError('approvers', $preview([5], []));
        $this->assertCount(0, DB::getQueryLog());

        DB::disableQueryLog();
    }
}
