<?php

namespace Tests\Feature\Services;

use App\Services\Ai\AiClient;
use DomainException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiClientTest extends TestCase
{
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
}
