<?php

namespace Tests\Feature\Services;

use App\Services\Template\Words\Greetings;
use App\Services\Template\Words\Quotes;
use App\Services\Template\Words\Sms;
use Tests\TestCase;

class TemplateServiceTest extends TestCase
{
    public function test_every_bank_answers_all_for_and_pick_the_same_way(): void
    {
        foreach ([Quotes::class => 'general', Sms::class => 'birthday', Greetings::class => 'morning'] as $bank => $key) {
            $this->assertArrayHasKey($key, $bank::all());
            $this->assertSame($bank::all()[$key], $bank::for($key));
            $this->assertContains($bank::pick($key, ['name' => '{name}']), $bank::for($key));
        }
    }

    public function test_an_unknown_key_gives_an_empty_list_and_an_empty_pick(): void
    {
        foreach ([Quotes::class, Sms::class, Greetings::class] as $bank) {
            $this->assertSame([], $bank::for('nope'));
            $this->assertSame('', $bank::pick('nope'));
        }
    }

    public function test_pick_fills_the_placeholders_it_is_given(): void
    {
        $line = Greetings::pick('night', ['name' => 'Sara']);

        $this->assertStringNotContainsString('{name}', $line);
        $this->assertStringContainsString('Sara', $line);
    }

    public function test_all_returns_array_of_quotes(): void
    {
        $quotes = Quotes::for('general');

        $this->assertIsArray($quotes);
    }

    public function test_all_returns_non_empty_array(): void
    {
        $this->assertNotEmpty(Quotes::for('general'));
    }

    public function test_all_returns_string_values_only(): void
    {
        foreach (Quotes::for('general') as $quote) {
            $this->assertIsString($quote);
        }
    }

    public function test_all_quotes_are_non_empty_strings(): void
    {
        foreach (Quotes::for('general') as $quote) {
            $this->assertNotSame('', $quote);
        }
    }

    public function test_all_returns_sequential_zero_indexed_list(): void
    {
        $quotes = Quotes::for('general');

        $this->assertSame($quotes === [] ? [] : range(0, count($quotes) - 1), array_keys($quotes));
    }

    public function test_all_is_deterministic_across_calls(): void
    {
        $first = Quotes::for('general');
        $second = Quotes::for('general');

        $this->assertSame($first, $second);
    }

    public function test_all_count_matches_constant(): void
    {
        $reflection = new \ReflectionClass(Quotes::class);
        $constant = $reflection->getConstant('QUOTES');

        $this->assertCount(count($constant), Quotes::for('general'));
    }

    public function test_all_returns_exact_constant_contents(): void
    {
        $reflection = new \ReflectionClass(Quotes::class);
        $constant = $reflection->getConstant('QUOTES');

        $this->assertSame($constant, Quotes::for('general'));
    }

    public function test_all_contains_known_first_quote(): void
    {
        $quotes = Quotes::for('general');

        $this->assertContains('مقیاس‌پذیریِ یک کسب‌وکار، پیش از زیرساخت‌های فنی، به وسعتِ ظرفیتِ روانیِ رهبرانش گره خورده است.', $quotes);
    }

    public function test_all_contains_known_last_quote(): void
    {
        $quotes = Quotes::for('general');

        $this->assertContains('پایان هر جستجو، شناختن همان نقطه‌ای است که از آن آغاز کرده‌ایم.', $quotes);
    }

    public function test_all_first_element_is_first_constant_entry(): void
    {
        $reflection = new \ReflectionClass(Quotes::class);
        $constant = $reflection->getConstant('QUOTES');

        $this->assertSame($constant[0], Quotes::for('general')[0]);
    }

    public function test_all_last_element_is_last_constant_entry(): void
    {
        $reflection = new \ReflectionClass(Quotes::class);
        $constant = $reflection->getConstant('QUOTES');
        $lastIndex = count($constant) - 1;

        $this->assertSame($constant[$lastIndex], Quotes::for('general')[$lastIndex]);
    }

    public function test_all_quotes_are_unique(): void
    {
        $quotes = Quotes::for('general');

        $this->assertSame(count($quotes), count(array_unique($quotes)));
    }

    public function test_all_preserves_persian_text_intact(): void
    {
        $quotes = Quotes::for('general');

        foreach ($quotes as $quote) {
            $this->assertNotEmpty(trim($quote));
            $this->assertTrue(mb_strlen($quote) > 5);
        }
    }

    public function test_all_quotes_contain_only_persian_and_punctuation_chars(): void
    {
        foreach (Quotes::for('general') as $quote) {
            $this->assertMatchesRegularExpression('/^[\p{Arabic}\p{P}\p{M}\s\.\,\«\»\:\؛\،\-\؟\x{200C}\x{200D}]+$/u', $quote);
        }
    }

    public function test_quote_count_is_reasonably_large(): void
    {
        $this->assertGreaterThan(100, count(Quotes::for('general')));
    }
}
