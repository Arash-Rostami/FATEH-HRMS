<?php

namespace Tests\Feature\Services;

use App\Models\Message;
use App\Services\Ai\AiClient;
use Closure;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpClientFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class AiClientTest extends TestCase
{
    private const USER = 987002;

    public function test_zero_daily_cap_stops_the_call_before_any_request(): void
    {
        Http::fake();
        config(['ai.report.daily_cap' => 0]);

        try {
            (new AiClient())->json([], [], 'report');
            $this->fail('expected the quota stop');
        } catch (DomainException $e) {
            $this->assertSame('quota', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_negative_daily_cap_is_disabled_and_stops_before_any_request(): void
    {
        Http::fake();
        config(['ai.report.daily_cap' => -1]);

        $this->assertTrue(AiClient::disabled('report'));

        try {
            (new AiClient())->json([], [], 'report');
            $this->fail('expected the disabled stop');
        } catch (DomainException $e) {
            $this->assertSame('disabled', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    private function gateway(string $fast = 'Fast-Model'): void
    {
        config([
            'ai.gateway.key' => 'test-key',
            'ai.gateway.url' => 'https://gateway.test/v1',
            'ai.gateway.model' => 'Accuracy-Model',
            'ai.contact.model' => $fast,
            'ai.contact.extra' => ['chat_template_kwargs' => ['enable_thinking' => false]],
        ]);
    }

    private function ok(string $answer = 'x'): array
    {
        return ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['answer' => $answer])]]], 'usage' => ['total_tokens' => 9]];
    }

    public function test_one_transient_server_error_is_retried_once_inside_the_client(): void
    {
        $this->gateway();
        Http::fake(['*' => Http::sequence()->push([], 503)->push($this->ok('done'))]);

        $reply = (new AiClient())->json([], [], 'contact');

        $this->assertSame('done', json_decode($reply['content'], true)['answer']);
        Http::assertSentCount(2);
    }

    public function test_a_gateway_error_body_without_choices_is_unreachable_not_empty(): void
    {
        $this->gateway();
        Http::fake(['*' => Http::response(['error' => ['message' => 'model not found']], 200)]);

        try {
            (new AiClient())->json([], [], 'contact');
            $this->fail('expected unreachable');
        } catch (DomainException $e) {
            $this->assertSame('unreachable', $e->getMessage());
        }

        Http::assertSentCount(1);

        Http::fake(['*' => Http::response(['error' => ['message' => 'bad'], 'choices' => [null]], 200)]);

        try {
            (new AiClient())->json([], [], 'contact');
            $this->fail('expected unreachable');
        } catch (DomainException $e) {
            $this->assertSame('unreachable', $e->getMessage());
        }
    }

    public function test_content_given_as_text_parts_is_joined(): void
    {
        $this->gateway();
        Http::fake(['*' => Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => [['type' => 'text', 'text' => '{"answer":'], ['type' => 'text', 'text' => '"ok"}']]]]]])]);

        $reply = (new AiClient())->json([], [], 'contact');

        $this->assertSame('ok', json_decode($reply['content'], true)['answer']);
    }

    public function test_module_extra_params_go_to_the_speed_model_and_are_dropped_if_the_gateway_rejects_them(): void
    {
        $this->gateway();
        Http::fake(['*' => Http::sequence()->push(['error' => 'bad request'], 400)->push($this->ok())]);

        (new AiClient())->json([], [], 'contact');

        Http::assertSentCount(2);
        $sent = Http::recorded();
        $this->assertArrayHasKey('chat_template_kwargs', $sent[0][0]->data());
        $this->assertArrayNotHasKey('chat_template_kwargs', $sent[1][0]->data());
    }

    public function test_dropping_rejected_extra_params_keeps_a_core_key_of_the_same_name(): void
    {
        $this->gateway();
        config(['ai.contact.extra' => ['temperature' => 1]]);
        Http::fake(['*' => Http::sequence()->push([], 400)->push($this->ok())]);

        (new AiClient())->json([], [], 'contact');

        $this->assertSame(0.2, Http::recorded()[1][0]->data()['temperature']);
    }

    public function test_module_extra_params_are_not_sent_when_the_speed_model_is_the_accuracy_model(): void
    {
        $this->gateway('Accuracy-Model');
        Http::fake(['*' => Http::response($this->ok())]);

        (new AiClient())->json([], [], 'contact');

        Http::assertSent(fn ($request) => !array_key_exists('chat_template_kwargs', $request->data()));
    }

    public function test_on_screen_features_use_the_speed_master_and_heavy_ones_the_accuracy_master(): void
    {
        foreach (['channel', 'channel.enhance', 'contact', 'feed', 'ticket'] as $feature) {
            $this->assertSame(config('ai.gateway.fast_model'), AiClient::setting($feature, 'model'), $feature);
        }

        foreach (['report', 'correspondence'] as $feature) {
            $this->assertSame(config('ai.gateway.model'), AiClient::setting($feature, 'model'), $feature);
        }
    }

    public function test_a_rejected_response_format_falls_back_to_strict_then_to_none(): void
    {
        $this->gateway();
        Http::fake(['*' => Http::sequence()
            ->push(['error' => ['message' => 'Provider returned error', 'code' => 400]], 400)
            ->push(['error' => ['message' => 'Provider returned error', 'code' => 400]], 400)
            ->push($this->ok('recovered')),
        ]);

        $reply = (new AiClient())->json([], [], 'report');

        $this->assertSame('recovered', json_decode($reply['content'], true)['answer']);
        Http::assertSentCount(3);
        $sent = Http::recorded();
        $this->assertSame('json_object', $sent[0][0]->data()['response_format']['type'], 'the first attempt sends the configured json_object');
        $this->assertSame('json_schema', $sent[1][0]->data()['response_format']['type'], 'the first retry falls back to the strict schema');
        $this->assertArrayNotHasKey('response_format', $sent[2][0]->data(), 'the second retry drops response_format entirely');
    }

    public function test_a_connection_failure_is_retried_once_even_after_a_full_timeout(): void
    {
        $this->gateway();
        $calls = 0;
        Http::fake(['*' => function () use (&$calls) {
            if (++$calls === 1) {
                throw new ConnectionException('cURL error 28: Operation timed out');
            }

            return Http::response($this->ok('recovered'));
        }]);

        $reply = (new AiClient())->json([], [], 'report');

        $this->assertSame('recovered', json_decode($reply['content'], true)['answer']);
        $this->assertSame(2, $calls);
    }

    private function forgetThrottleKeys(): void
    {
        foreach (['ai:busy:' . self::USER, 'ai:cooldown:' . self::USER, 'ai:down'] as $key) {
            Cache::forget("probe:{$key}");
        }
        Cache::forget(Message::quotaKey(self::USER));
        config(['ai.contact.cooldown' => 60]);
    }

    private function charge(Closure $call, array $keep = []): array
    {
        return (new AiClient())->charge('probe', 'contact', Message::class, self::USER, $call, $keep);
    }

    private function throttle(AiClient $client, Closure $run): mixed
    {
        return $client->throttle('probe', 'contact', self::USER, $run, fn () => 'busy');
    }

    public function test_a_held_lock_or_a_fresh_cooldown_answers_busy_without_running(): void
    {
        $this->forgetThrottleKeys();
        $never = fn () => $this->fail('must not run');
        $lock = Cache::lock('probe:ai:busy:' . self::USER, 60);
        $this->assertTrue($lock->get());

        $this->assertSame('busy', $this->throttle(new AiClient(), $never));

        $lock->release();
        Cache::put('probe:ai:cooldown:' . self::USER, 1, 60);
        $this->assertSame('busy', $this->throttle(new AiClient(), $never));
        $this->forgetThrottleKeys();
    }

    public function test_the_cooldown_is_armed_only_after_a_charged_call_and_the_lock_is_released(): void
    {
        $this->forgetThrottleKeys();
        $client = new AiClient();

        $this->throttle($client, fn () => 'no call');
        $this->assertFalse(Cache::has('probe:ai:cooldown:' . self::USER));

        $charged = fn () => $client->charge('probe', 'contact', Message::class, self::USER, fn () => 'x');

        config(['ai.contact.cooldown' => 0]);
        $this->throttle($client, $charged);
        $this->assertFalse(Cache::has('probe:ai:cooldown:' . self::USER), 'the length comes from the settings, not the stem');

        config(['ai.contact.cooldown' => 60]);
        Cache::put(Message::quotaKey(self::USER), Message::quotaCap(), now()->endOfDay());
        $this->throttle($client, $charged);
        $this->assertFalse(Cache::has('probe:ai:cooldown:' . self::USER), 'a spent quota starts no cooldown');

        Cache::forget(Message::quotaKey(self::USER));
        $this->throttle($client, $charged);
        $this->assertTrue(Cache::has('probe:ai:cooldown:' . self::USER));

        $lock = Cache::lock('probe:ai:busy:' . self::USER, 60);
        $this->assertTrue($lock->get());
        $lock->release();
        $this->forgetThrottleKeys();
    }

    public function test_a_charged_call_takes_one_unit_and_a_spent_quota_never_calls(): void
    {
        $this->forgetThrottleKeys();

        $this->assertSame(['value' => 'x', 'error' => null, 'status' => null], $this->charge(fn () => 'x'));
        $this->assertSame(1, Message::quotaUsed(self::USER));

        Cache::put(Message::quotaKey(self::USER), Message::quotaCap(), now()->endOfDay());
        $this->assertSame('quota', $this->charge(fn () => $this->fail('must not call'))['error']);
        $this->assertSame(Message::quotaCap(), Message::quotaUsed(self::USER));
        $this->forgetThrottleKeys();
    }

    public function test_a_server_error_or_a_dead_connection_refunds_and_pauses_the_feature_but_a_client_error_does_not_pause(): void
    {
        $this->forgetThrottleKeys();
        $fail = fn (int $status) => fn () => Http::fake(['*' => Http::response('', $status)]) && Http::get('https://gateway.test')->throw();

        $this->assertSame(['value' => null, 'error' => 'unreachable', 'status' => 401], $this->charge($fail(401)));
        $this->assertFalse(Cache::has('probe:ai:down'));
        $this->assertSame(0, Message::quotaUsed(self::USER));

        Http::swap(new HttpClientFactory());
        $this->assertSame(503, $this->charge($fail(503))['status']);
        $this->assertTrue(Cache::has('probe:ai:down'));

        Cache::forget('probe:ai:down');
        $this->assertSame('unreachable', $this->charge(fn () => throw new DomainException('unreachable'))['error']);
        $this->assertTrue(Cache::has('probe:ai:down'));
        $this->assertSame(0, Message::quotaUsed(self::USER));
        $this->forgetThrottleKeys();
    }

    public function test_a_kept_code_keeps_the_unit_and_an_unexpected_failure_refunds_and_rethrows(): void
    {
        $this->forgetThrottleKeys();

        $this->assertSame('blocked', $this->charge(fn () => throw new DomainException('blocked'), ['blocked'])['error']);
        $this->assertSame(1, Message::quotaUsed(self::USER));

        try {
            $this->charge(fn () => throw new RuntimeException('boom'));
            $this->fail('expected the rethrow');
        } catch (RuntimeException) {
        }

        $this->assertSame(1, Message::quotaUsed(self::USER));
        $this->forgetThrottleKeys();
    }

    public function test_the_one_retry_goes_to_the_backup_model(): void
    {
        $this->gateway();
        config(['ai.gateway.backup_model' => 'Backup-Model']);
        Http::fake(['*' => Http::sequence()->push([], 429)->push($this->ok('done'))]);

        (new AiClient())->json([], [], 'report');

        $sent = Http::recorded();
        $this->assertSame('Accuracy-Model', $sent[0][0]->data()['model']);
        $this->assertSame('Backup-Model', $sent[1][0]->data()['model']);
    }

    public function test_a_backup_that_is_the_accuracy_master_gets_no_speed_extra_params(): void
    {
        $this->gateway();
        config(['ai.gateway.fast_model' => 'Fast-Model', 'ai.gateway.fast_backup_model' => 'Accuracy-Model']);
        Http::fake(['*' => Http::sequence()->push([], 503)->push($this->ok())]);

        (new AiClient())->json([], [], 'contact');

        $sent = Http::recorded();
        $this->assertArrayHasKey('chat_template_kwargs', $sent[0][0]->data());
        $this->assertSame('Accuracy-Model', $sent[1][0]->data()['model']);
        $this->assertArrayNotHasKey('chat_template_kwargs', $sent[1][0]->data());
    }

    public function test_the_400_ladder_is_bounded_and_fails_cleanly_when_the_gateway_keeps_rejecting(): void
    {
        $this->gateway();
        Http::fake(['*' => Http::sequence()->push(['error' => ['code' => 400]], 400)->push(['error' => ['code' => 400]], 400)->push(['error' => ['code' => 400]], 400)]);

        try {
            (new AiClient())->json([], [], 'report');
            $this->fail('expected RequestException');
        } catch (RequestException) {
        }

        Http::assertSentCount(3);
    }

    public function test_an_unconfigured_gateway_fails_fast_without_calling_the_gateway(): void
    {
        $this->gateway();
        config(['ai.gateway.key' => null, 'ai.gateway.url' => null]);
        Http::fake();

        try {
            (new AiClient())->json([], [], 'report');
            $this->fail('expected unreachable');
        } catch (DomainException $e) {
            $this->assertSame('unreachable', $e->getMessage());
        }

        Http::assertNothingSent();
    }
}
