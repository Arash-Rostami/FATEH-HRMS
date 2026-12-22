<?php

namespace App\Services\Ai;

use DomainException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;

class AiClient
{
    public const DEMO_OFF = 'این قابلیت در نسخهٔ نمایشی غیرفعال است.';

    private int $tokens = 0;

    public static function disabled(string $feature): bool
    {
        return (int) self::setting($feature, 'daily_cap') < 0;
    }

    public static function isConfigured(): bool
    {
        return filled(config('ai.gateway.key')) && filled(config('ai.gateway.url'));
    }

    public function lastTokens(): int
    {
        return $this->tokens;
    }

    public function json(array $messages, array $schema, string $feature, ?string $settings = null): array
    {
        $this->tokens = 0;
        $settings ??= $feature;

        if (self::disabled($settings)) {
            throw new DomainException('disabled');
        }

        if ((int) self::setting($settings, 'daily_cap') === 0) {
            throw new DomainException('quota');
        }

        if (!self::isConfigured()) {
            Log::error('ai-client', ['feature' => $feature, 'problem' => 'gateway key or url is empty']);
            throw new DomainException('unreachable');
        }

        $model = (string) self::setting($settings, 'model');
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => (int) self::setting($settings, 'max_output'),
            'temperature' => (float) (config("ai.{$settings}.temperature") ?? 0.2),
        ];
        $format = (string) config('ai.gateway.response_format', 'json_object');
        if ($format === 'strict') {
            $payload['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => ['name' => $feature, 'strict' => true, 'schema' => $schema],
            ];
        } elseif ($format === 'json_object') {
            $payload['response_format'] = ['type' => 'json_object'];
        }
        $extra = $model !== (string) config('ai.gateway.model') ? (array) config("ai.{$settings}.extra", []) : [];
        $payload += $extra;
        $formatSwapped = false;

        $started = microtime(true);
        $retryWithin = (int) self::setting($settings, 'retry_within');

        $retried = false;
        $timeout = (int) self::setting($settings, 'timeout');

        while (true) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'apikey ' . (string) config('ai.gateway.key'),
                ])->timeout(max(1, min($timeout, (int) ceil($timeout + $retryWithin - (microtime(true) - $started)))))
                    ->connectTimeout((int) self::setting($settings, 'connect_timeout'))
                    ->acceptJson()
                    ->post(rtrim((string) config('ai.gateway.url'), '/') . '/chat/completions', $payload);
            } catch (GuzzleException | ConnectionException $e) {
                if (!$retried) {
                    $retried = true;
                    usleep(300000);

                    continue;
                }

                Log::warning('ai-client', ['feature' => $feature, 'model' => $model, 'problem' => 'connection', 'detail' => class_basename($e)]);

                throw new DomainException('unreachable');
            }

            if ($extra !== [] && in_array($response->status(), [400, 422], true)) {
                Log::warning('ai-client', ['feature' => $feature, 'model' => $model, 'problem' => 'extra params rejected, retrying without', 'status' => $response->status()]);
                $payload = array_diff_key($payload, $extra);
                $extra = [];

                continue;
            }

            if (isset($payload['response_format']) && in_array($response->status(), [400, 422], true)) {
                if (!$formatSwapped) {
                    $formatSwapped = true;
                    Log::warning('ai-client', ['feature' => $feature, 'model' => $model, 'problem' => 'response_format rejected, retrying with the alternate format', 'status' => $response->status()]);
                    $payload['response_format'] = $format === 'json_object'
                        ? ['type' => 'json_schema', 'json_schema' => ['name' => $feature, 'strict' => true, 'schema' => $schema]]
                        : ['type' => 'json_object'];
                } else {
                    Log::warning('ai-client', ['feature' => $feature, 'model' => $model, 'problem' => 'response_format rejected, retrying without', 'status' => $response->status()]);
                    unset($payload['response_format']);
                }

                continue;
            }

            if ($response->status() >= 500 && !$retried) {
                $retried = true;
                usleep(300000);

                continue;
            }

            break;
        }

        if ($response->failed()) {
            Log::warning('ai-client', ['feature' => $feature, 'model' => $model, 'problem' => 'http', 'status' => $response->status()]);
            $response->throw();
        }

        $json = $response->json();

        return $this->read(is_array($json) ? $json : [], $feature, $model);
    }

    public static function parseJson(string $content): array
    {
        try {
            $strict = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            return is_array($strict) ? $strict : throw new JsonException('not an object');
        } catch (JsonException $e) {
            $start = strpos($content, '{');
            $end = strrpos($content, '}');
            if ($start === false || $end === false || $end <= $start) {
                throw $e;
            }
            $decoded = json_decode(substr($content, $start, $end - $start + 1), true, 512);

            return is_array($decoded) ? $decoded : throw $e;
        }
    }

    public static function cleanText(string $text, bool $multiline, int $max, bool $bullets = false): string
    {
        $markers = $bullets ? '#{1,6}' : '#{1,6}|[*\-•]|\d{1,2}[.)]';
        $text = preg_replace(['/[\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}\x{061C}\x{2060}\x{00AD}\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '/^[ \t]*(?:' . $markers . ')[ \t]+/mu', '/\*\*|`+/u'], '', $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text);
        $text = $bullets ? preg_replace('/ ?•[ \t]*/u', "\n• ", $text) : $text;
        $text = $multiline ? preg_replace('/ ?\R\s*/u', "\n", $text) : preg_replace('/\s+/u', ' ', $text);

        return mb_substr(convertToPersian(trim($text)) ?? '', 0, $max);
    }

    public static function setting(string $feature, string $key): mixed
    {
        return config("ai.{$feature}.{$key}") ?? config("ai.gateway.{$key}")
            ?? throw new RuntimeException("AI setting missing: ai.{$feature}.{$key} and ai.gateway.{$key} are both unset; run `php artisan config:clear` and check config/ai.php.");
    }

    public static function cooldownActive(string $feature, int $userId): bool
    {
        return Cache::has("{$feature}:ai:cooldown:{$userId}");
    }

    public static function startCooldown(string $feature, int $userId): void
    {
        Cache::put("{$feature}:ai:cooldown:{$userId}", 1, (int) self::setting($feature, 'cooldown'));
    }

    private function read(array $json, string $feature = '', string $model = ''): array
    {
        $content = data_get($json, 'choices.0.message.content');
        if (is_array($content)) {
            $content = collect($content)->map(fn ($part) => is_array($part) ? ($part['text'] ?? '') : (string) $part)->implode('');
        }
        $finish = data_get($json, 'choices.0.finish_reason');
        $finish = is_string($finish) ? strtolower($finish) : null;
        $finish = in_array($finish, ['stop', 'length', 'content_filter', 'tool_calls', 'function_call'], true) ? $finish : ($finish === null ? null : 'other');
        $tokens = $this->tokens = (int) data_get($json, 'usage.total_tokens', 0);
        $context = ['feature' => $feature, 'model' => $model, 'finish' => $finish, 'tokens' => $tokens];
        if (data_get($json, 'error') !== null && empty(data_get($json, 'choices.0'))) {
            Log::warning('ai-client', $context + ['problem' => 'error body without choices']);

            throw new DomainException('unreachable');
        }
        if ($finish === 'length') {
            Log::warning('ai-client', $context + ['problem' => 'cut off at max_tokens']);

            throw new DomainException('too_large');
        }
        if ($finish === 'content_filter') {
            Log::warning('ai-client', $context + ['problem' => 'content filter']);

            throw new DomainException('blocked');
        }
        if (!is_string($content) || trim($content) === '' || (is_string($finish) && $finish !== 'stop')) {
            Log::warning('ai-client', $context + ['problem' => 'empty content']);

            return ['content' => null, 'tokens' => $tokens];
        }

        return ['content' => $content, 'tokens' => $tokens];
    }
}
