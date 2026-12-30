<?php

namespace Tests\Feature\Services\Form;

use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Services\Form\AnswerEngine;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AnswerEngineTest extends TestCase
{
    private function field(string $key, string $type, array $extra = []): array
    {
        return $extra + ['key' => $key, 'type' => $type, 'label' => $key];
    }

    private function engine(): AnswerEngine
    {
        return new AnswerEngine();
    }

    public function test_normalize_drops_unknown_keys_and_malformed_values(): void
    {
        $definition = ['fields' => [
            $this->field('name', 'short_text'),
            $this->field('qty', 'integer'),
            $this->field('weight', 'decimal'),
            $this->field('ok', 'boolean'),
            $this->field('day', 'date'),
            $this->field('doc', 'file'),
            $this->field('total', 'calculated'),
            $this->field('lines', 'rows', ['fields' => [$this->field('amount', 'decimal')]]),
        ]];

        $answers = $this->engine()->normalize($definition, [
            'name' => ['nested'],
            'qty' => '42oops',
            'weight' => '۱۲٫۵۰',
            'ok' => 'yes',
            'day' => '2026-02-30',
            'doc' => [['id' => 'abc', 'path' => 'forms/1/secret'], '../x', 7],
            'total' => '99',
            'intruder' => 'x',
            'lines' => ['oops', ['_id' => 'a.b', 'amount' => true], ['_id' => 'r2', 'amount' => 0.5]],
        ]);

        $this->assertSame(['weight', 'doc', 'lines'], array_keys($answers));
        $this->assertSame('12.5', $answers['weight']);
        $this->assertSame(['abc'], $answers['doc']);
        $this->assertMatchesRegularExpression(AnswerEngine::ID_PATTERN, $answers['lines'][0]['_id']);
        $this->assertArrayNotHasKey('amount', $answers['lines'][0]);
        $this->assertSame(['_id' => 'r2', 'amount' => '0.5'], $answers['lines'][1]);
    }

    public function test_a_hidden_source_hides_its_dependants_and_their_answers_are_removed(): void
    {
        $definition = ['fields' => [
            $this->field('has', 'boolean'),
            $this->field('count', 'integer', ['show_if' => ['field' => 'has', 'op' => 'equals', 'value' => true]]),
            $this->field('why', 'short_text', ['required' => true, 'show_if' => ['field' => 'count', 'op' => 'filled']]),
        ]];
        $answers = ['has' => false, 'count' => 3, 'why' => 'stale'];

        $this->assertSame(['has' => true, 'count' => false, 'why' => false], $this->engine()->visibility($definition, $answers));
        $this->assertSame(['has' => false], $this->engine()->compute($definition, $answers));
        $this->assertSame([], $this->engine()->errors($definition, ['has' => false]));
        $this->assertSame(['why'], array_keys($this->engine()->errors($definition, ['has' => true, 'count' => 3])));
    }

    public function test_compute_fills_calculated_fields_and_divide_by_zero_stays_empty(): void
    {
        $calc = fn(string $key, string $op, array $args) => $this->field($key, 'calculated', ['calc' => ['op' => $op, 'args' => $args]]);
        $definition = ['fields' => [
            $this->field('a', 'decimal'),
            $this->field('b', 'decimal'),
            $this->field('from', 'time'),
            $this->field('to', 'time'),
            $this->field('grade', 'choice', ['options' => [['key' => 'g1', 'label' => 'g1', 'number' => 3]]]),
            $this->field('lines', 'rows', ['fields' => [
                $this->field('n', 'integer'),
                $calc('double', 'sum', ['n', 'n']),
            ]]),
            $calc('sum', 'sum', ['a', 'b']),
            $calc('ratio', 'divide', ['a', 'b']),
            $calc('less', 'subtract', ['a', 'b']),
            $calc('minutes', 'duration', ['from', 'to']),
            $calc('rows_total', 'row_sum', ['lines', 'double']),
            $calc('score', 'option_number', ['grade']),
            $calc('running', 'running_total', ['a']),
        ]];

        $answers = $this->engine()->compute($definition, [
            'a' => '0.2', 'b' => '0', 'from' => '08:00', 'to' => '09:30', 'grade' => 'g1',
            'lines' => [['_id' => 'r1', 'n' => 2], ['_id' => 'r2', 'n' => 3]],
            'sum' => '1000', 'ratio' => '1000',
        ]);

        $this->assertSame('0.2', $answers['sum']);
        $this->assertArrayNotHasKey('ratio', $answers);
        $this->assertSame('0.2', $answers['less']);
        $this->assertSame('90', $answers['minutes']);
        $this->assertSame('10', $answers['rows_total']);
        $this->assertSame('3', $answers['score']);
        $this->assertArrayNotHasKey('running', $answers);
        $this->assertSame('1.7', $this->engine()->compute($definition, ['a' => '0.2'], ['running' => '1.500000'])['running']);
        $this->assertSame('0.2', $this->engine()->compute($definition, ['a' => '0.2'], ['other' => '1'])['running']);
    }

    public function test_night_shifts_wrap_bad_dates_are_dropped_and_row_and_path_edges_are_safe(): void
    {
        $definition = ['fields' => [
            $this->field('from', 'time'),
            $this->field('to', 'time'),
            $this->field('day', 'date'),
            $this->field('minutes', 'calculated', ['calc' => ['op' => 'duration', 'args' => ['from', 'to']]]),
            $this->field('lines', 'rows', ['fields' => [$this->field('path', 'short_text')]]),
        ]];
        $night = $this->engine()->compute($definition, ['from' => '22:00', 'to' => '06:00']);

        $this->assertSame('480', $night['minutes']);
        $this->assertSame([], $this->engine()->normalize($definition, ['day' => "2026\0-01-01"]));
        $this->assertSame([], FillRules::files(['lines' => [['_id' => 'r1', 'path' => 'typed text']]]));

        $this->expectException(ValidationException::class);
        $this->engine()->assertRowLimit($definition, ['lines' => array_fill(0, AnswerEngine::MAX_ROWS + 1, [])]);
    }

    public function test_a_calculated_result_outside_the_stored_decimal_range_stays_empty(): void
    {
        $definition = ['fields' => [
            $this->field('a', 'decimal'),
            $this->field('b', 'decimal'),
            $this->field('product', 'calculated', ['calc' => ['op' => 'multiply', 'args' => ['a', 'b']]]),
            $this->field('running', 'calculated', ['calc' => ['op' => 'running_total', 'args' => ['a']]]),
        ]];
        $big = '999999999999999';

        $this->assertArrayNotHasKey('product', $this->engine()->compute($definition, ['a' => $big, 'b' => $big]));
        $this->assertSame('999999999999999000000000', $this->engine()->compute($definition, ['a' => $big, 'b' => '1000000000'])['product']);
        $this->assertArrayNotHasKey('running', $this->engine()->compute($definition, ['a' => '1'], ['running' => '999999999999999999999999.000000']));
    }

    public function test_a_phone_needs_digits_not_only_punctuation(): void
    {
        $definition = ['fields' => [$this->field('tel', 'phone', ['required' => true])]];
        $refused = fn(string $value) => array_keys($this->engine()->errors($definition, $this->engine()->normalize($definition, ['tel' => $value])));

        $this->assertSame(['tel'], $refused('-----'));
        $this->assertSame(['tel'], $refused('+ (1) - 2'));
        $this->assertSame([], $refused('۰۲۱-۱۲۳۴'));
    }

    public function test_errors_are_keyed_by_field_and_row(): void
    {
        $definition = ['fields' => [
            $this->field('title', 'short_text', ['required' => true]),
            $this->field('mail', 'email'),
            $this->field('level', 'slider', ['min' => 1, 'max' => 5]),
            $this->field('pick', 'multi_choice', ['options' => [['key' => 'o1', 'label' => 'o1']]]),
            $this->field('lines', 'rows', ['fields' => [$this->field('n', 'integer', ['required' => true])]]),
        ]];

        $errors = $this->engine()->errors($definition, [
            'mail' => 'nope', 'level' => 9, 'pick' => ['o1', 'removed'], 'lines' => [['_id' => 'r1']],
        ]);

        $this->assertSame(['title', 'mail', 'level', 'pick', 'lines.r1.n'], array_keys($errors));
    }
}
