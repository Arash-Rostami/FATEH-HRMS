<?php

namespace App\Services\Ai;

use Closure;
use DomainException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use RuntimeException;
use Throwable;

class AiClient
{
    public const DEMO_OFF = 'این قابلیت در نسخهٔ نمایشی غیرفعال است.';

    private const RETRY_DELAY = 300_000;

    private const REJECTED_STATUSES = [400, 422];

    private const EXPOSED_ERRORS = ['blocked', 'too_large', 'empty'];

    private const FINISH_REASONS = ['stop', 'length', 'content_filter', 'tool_calls', 'function_call'];

    private int $tokens = 0;

    private bool $charged = false;

    public function throttle(string $stem, string $settings, int $userId, Closure $run, Closure $busy): mixed
    {
        $ttl = 3 * ((int) self::setting($settings, 'timeout') + (int) self::setting($settings, 'connect_timeout'));
        $lock = Cache::lock("{$stem}:ai:busy:{$userId}", $ttl);

        if (!$lock->get()) {
            return $busy();
        }

        $this->charged = false;

        try {
            return self::cooldownActive($stem, $userId) ? $busy() : $run();
        } finally {
            try {
                if ($this->charged) {
                    self::startCooldown($stem, $userId, $settings);
                }
            } finally {
                $lock->release();
            }
        }
    }

    public function charge(string $stem, string $settings, string $quota, int $userId, Closure $call, array $keep = []): array
    {
        $day = now()->toDateString();

        if ($quota::consumeQuota($userId, $day) > $quota::quotaCap()) {
            $quota::refundQuota($userId, $day);

            return self::result(error: 'quota');
        }

        $this->charged = true;

        try {
            return self::result($call());
        } catch (DomainException | RequestException $e) {
            $status = $e instanceof RequestException ? $e->response->status() : null;
            $code = $status === null ? $e->getMessage() : 'unreachable';

            if ($status === null ? $code === 'unreachable' : ($status >= 500 || $status === 429)) {
                Cache::put("{$stem}:ai:down", 1, (int) self::setting($settings, 'down_for'));
            }

            if (!in_array($code, $keep, true)) {
                $quota::refundQuota($userId, $day);
            }

            return self::result(error: in_array($code, self::EXPOSED_ERRORS, true) ? $code : 'unreachable', status: $status);
        } catch (Throwable $e) {
            $quota::refundQuota($userId, $day);

            throw $e;
        }
    }

    public function json(array $messages, array $schema, string $feature, ?string $settings = null): array
    {
        $this->tokens = 0;
        $settings ??= $feature;

        self::ensureAvailable($feature, $settings);

        [$response, $model] = $this->send($feature, $settings, [
            'model' => (string) self::setting($settings, 'model'),
            'messages' => $messages,
            'max_tokens' => (int) self::setting($settings, 'max_output'),
            'temperature' => (float) (config("ai.{$settings}.temperature") ?? 0.2),
        ], self::formats($feature, $schema));

        if ($response->failed()) {
            self::warn($feature, $model, 'http', ['status' => $response->status()]);
            $response->throw();
        }

        $body = $response->json();

        return $this->read(is_array($body) ? $body : [], $feature, $model);
    }

    public function lastTokens(): int
    {
        return $this->tokens;
    }

    public static function disabled(string $feature): bool
    {
        return (int) self::setting($feature, 'daily_cap') < 0;
    }

    public static function isConfigured(): bool
    {
        return filled(config('ai.gateway.key')) && filled(config('ai.gateway.url'));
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

    public static function startCooldown(string $feature, int $userId, ?string $settings = null): void
    {
        Cache::put("{$feature}:ai:cooldown:{$userId}", 1, (int) self::setting($settings ?? $feature, 'cooldown'));
    }

    public static function parseJson(string $content): array
    {
        try {
            $decoded = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : throw new JsonException('not an object');
        } catch (JsonException $e) {
            $start = strpos($content, '{');
            $end = strrpos($content, '}');

            $decoded = $start !== false && $end > $start
                ? json_decode(substr($content, $start, $end - $start + 1), true)
                : null;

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

    private function send(string $feature, string $settings, array $payload, array $formats): array
    {
        $model = $payload['model'];
        $backup = self::backupFor($model);
        $extra = $model === (string) config('ai.gateway.model') ? [] : (array) config("ai.{$settings}.extra", []);
        $url = rtrim((string) config('ai.gateway.url'), '/') . '/chat/completions';
        $timeout = (int) self::setting($settings, 'timeout');
        $connectTimeout = (int) self::setting($settings, 'connect_timeout');
        $budget = $timeout + (int) self::setting($settings, 'retry_within');
        $reserve = $backup === '' ? 0 : (int) self::setting($settings, 'backup_time');
        $started = microtime(true);
        $retried = false;

        while (true) {
            if ($retried && $backup !== '' && $model !== $backup) {
                self::warn($feature, $model, 'switching to backup model', ['backup' => $backup]);
                $payload['model'] = $model = $backup;
                $extra = $model === (string) config('ai.gateway.model') ? [] : $extra;
            }

            $remaining = (int) ceil($budget - ($retried ? 0 : $reserve) - (microtime(true) - $started));

            try {
                $response = Http::withToken((string) config('ai.gateway.key'), 'apikey')
                    ->acceptJson()
                    ->connectTimeout($connectTimeout)
                    ->timeout(max(1, min($timeout, $remaining)))
                    ->post($url, $payload + array_filter(['response_format' => $formats[0]]) + $extra);
            } catch (GuzzleException | ConnectionException $e) {
                if ($retried) {
                    self::warn($feature, $model, 'connection', ['detail' => class_basename($e)]);

                    throw new DomainException('unreachable');
                }

                $retried = true;
                usleep(self::RETRY_DELAY);

                continue;
            }

            $status = $response->status();
            $rejected = in_array($status, self::REJECTED_STATUSES, true);

            if ($rejected && $extra) {
                self::warn($feature, $model, 'extra params rejected, retrying without', ['status' => $status]);
                $extra = [];
            } elseif ($rejected && $formats[0]) {
                array_shift($formats);
                self::warn($feature, $model, 'response_format rejected, retrying ' . ($formats[0] ? 'with the alternate format' : 'without'), ['status' => $status]);
            } elseif (!$retried && ($status >= 500 || ($status === 429 && $backup !== ''))) {
                $retried = true;
                usleep(self::RETRY_DELAY);
            } else {
                return [$response, $model];
            }
        }
    }

    private function read(array $json, string $feature = '', string $model = ''): array
    {
        $content = data_get($json, 'choices.0.message.content');

        if (is_array($content)) {
            $content = implode('', array_map(fn ($part) => is_array($part) ? ($part['text'] ?? '') : (string) $part, $content));
        }

        $finish = data_get($json, 'choices.0.finish_reason');
        $finish = is_string($finish) ? strtolower($finish) : null;

        if ($finish !== null && !in_array($finish, self::FINISH_REASONS, true)) {
            $finish = 'other';
        }

        $tokens = $this->tokens = (int) data_get($json, 'usage.total_tokens', 0);

        [$problem, $error] = match (true) {
            data_get($json, 'error') !== null && empty(data_get($json, 'choices.0')) => ['error body without choices', 'unreachable'],
            $finish === 'length' => ['cut off at max_tokens', 'too_large'],
            $finish === 'content_filter' => ['content filter', 'blocked'],
            !is_string($content) || trim($content) === '' || ($finish ?? 'stop') !== 'stop' => ['empty content', null],
            default => [null, null],
        };

        if ($problem) {
            self::warn($feature, $model, $problem, ['finish' => $finish, 'tokens' => $tokens]);
        }

        if ($error) {
            throw new DomainException($error);
        }

        return ['content' => $problem ? null : $content, 'tokens' => $tokens];
    }

    private static function ensureAvailable(string $feature, string $settings): void
    {
        $cap = (int) self::setting($settings, 'daily_cap');

        if ($cap <= 0) {
            throw new DomainException($cap < 0 ? 'disabled' : 'quota');
        }

        if (!self::isConfigured()) {
            Log::error('ai-client', ['feature' => $feature, 'problem' => 'gateway key or url is empty']);

            throw new DomainException('unreachable');
        }
    }

    private static function formats(string $name, array $schema): array
    {
        $object = ['type' => 'json_object'];
        $strict = ['type' => 'json_schema', 'json_schema' => ['name' => $name, 'strict' => true, 'schema' => $schema]];

        return match ((string) config('ai.gateway.response_format', 'json_object')) {
            'strict' => [$strict, $object, null],
            'json_object' => [$object, $strict, null],
            default => [null],
        };
    }

    private static function backupFor(string $model): string
    {
        $backup = match ($model) {
            (string) config('ai.gateway.model') => (string) config('ai.gateway.backup_model'),
            (string) config('ai.gateway.fast_model') => (string) config('ai.gateway.fast_backup_model'),
            default => '',
        };

        return $backup === $model ? '' : $backup;
    }

    private static function result(mixed $value = null, ?string $error = null, ?int $status = null): array
    {
        return compact('value', 'error', 'status');
    }

    private static function warn(string $feature, string $model, string $problem, array $context = []): void
    {
        Log::warning('ai-client', ['feature' => $feature, 'model' => $model, 'problem' => $problem] + $context);
    }
}
