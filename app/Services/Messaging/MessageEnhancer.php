<?php

namespace App\Services\Messaging;

use App\Services\Ai\AiClient;
use DomainException;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;

class MessageEnhancer
{
    private const SCHEMA = [
        'type' => 'object',
        'properties' => ['answer' => ['type' => 'string']],
        'required' => ['answer'],
        'additionalProperties' => false,
    ];

    private int $spent = 0;

    private int $subjectId = 0;

    private bool $cut = false;

    private array $module = [];

    private string $settings = '';

    public function __construct(private AiClient $client)
    {
    }

    public function enhance(array $module, int $subjectId, int $userId, string $text): array
    {
        $this->begin($module, $subjectId);

        $text = $this->sanitize($text);

        if ($text === '') {
            return $this->result('', 'question', $userId);
        }

        return $this->client->throttle(
            $module['stem'],
            $this->settings,
            $userId,
            fn () => $this->generate($userId, $text),
            fn () => $this->result('', 'busy', $userId),
        );
    }

    public function fail(array $module, int $subjectId, int $userId, string $error): array
    {
        $this->begin($module, $subjectId);

        return $this->result('', $error, $userId);
    }

    public function meter(string $quotaModel, int $userId): string
    {
        return $this->renderMeter($quotaModel::quotaMeter($userId));
    }

    private function renderMeter(array $meter): string
    {
        $warn = $meter['pct'] >= 80 && $meter['used'] < $meter['cap']
            ? 'فقط ' . convertToPersian($meter['cap'] - $meter['used']) . ' بار دیگر امروز می‌توانید پیام‌ها را بهبود بدهید.'
            : null;

        return Blade::render('<x-ui.quota-meter compact label="سهمیهٔ امروز" aria="سهمیهٔ امروز" :used="$used" :cap="$cap" :pct="$pct" :tone="$tone" :warn="$warn"/>', $meter + ['warn' => $warn]);
    }

    private function begin(array $module, int $subjectId): void
    {
        $this->spent = 0;
        $this->cut = false;
        $this->module = $module;
        $this->settings = Str::after($module['config'], 'ai.');
        $this->subjectId = $subjectId;
    }

    private function generate(int $userId, string $text): array
    {
        $stem = $this->module['stem'];

        if (Cache::has("{$stem}:ai:down")) {
            return $this->result('', 'down', $userId);
        }

        $run = $this->client->charge($stem, $this->settings, $this->module['quota'], $userId, fn () => $this->ask($text));

        return $this->result((string) $run['value'], $run['error'], $userId);
    }

    private function sanitize(string $text): string
    {
        $text = preg_replace('/[\x{200B}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}\x{061C}\x{2060}\x{00AD}\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        return trim($text);
    }

    private function ask(string $text): string
    {
        $config = $this->module['config'];
        $fence = Str::random(12);

        $messages = [
            ['role' => 'system', 'content' => (string) config('ai.messaging.rules')],
            ['role' => 'user', 'content' => "FENCE: {$fence}\n<<<MESSAGE:{$fence}>>>\n" . preg_replace('/[<>]{3,}/u', '', $text) . "\n<<<END:{$fence}>>>"],
        ];

        $started = microtime(true);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            if ($attempt > 0 && microtime(true) - $started > (int) AiClient::setting($this->settings, 'retry_within')) {
                break;
            }

            try {
                $reply = $this->client->json($messages, self::SCHEMA, $this->module['client'], $this->settings);
            } finally {
                $this->spent += $this->client->lastTokens();
            }

            try {
                $answer = AiClient::parseJson((string) $reply['content'])['answer'] ?? '';
            } catch (JsonException) {
                $answer = '';
            }

            $max = (int) config("{$config}.answer_max");
            $answer = is_string($answer) ? $this->sanitize($answer) : '';

            if (mb_strlen($answer) > $max) {
                $this->cut = true;
                $answer = rtrim(mb_substr($answer, 0, $max - 1)) . '…';
            }

            if ($answer !== '') {
                return $answer;
            }

            if ($reply['content'] !== null) {
                $messages[] = ['role' => 'assistant', 'content' => $reply['content']];
                $messages[] = ['role' => 'user', 'content' => 'Your previous reply had no usable "answer" text. Return only the corrected JSON object.'];
            }
        }

        throw new DomainException('empty');
    }

    private function result(string $answer, ?string $error, int $userId): array
    {
        $config = $this->module['config'];
        $log = "{$this->module['stem']}-ai";
        $context = ['user' => $userId, 'message' => $this->subjectId, 'outcome' => $error ?? 'ok', 'tokens' => $this->spent];

        match ($error) {
            null => Log::info($log, $context),
            'question', 'busy', 'quota', 'down', 'expired', 'long' => Log::debug($log, $context),
            default => Log::warning($log, $context),
        };

        $meter = $this->module['quota']::quotaMeter($userId);

        return [
            'answer' => $answer,
            'error' => $error,
            'message' => $error ? config("{$config}.errors.{$error}") : null,
            'soft' => in_array($error, (array) config("{$config}.soft"), true),
            'note' => $error === null ? trim(($this->cut ? trim((string) config("{$config}.cut_note")) . ' ' : '') . trim((string) config("{$config}.applied_note"))) : null,
            'cut' => $error === null && $this->cut,
            'meter' => $this->renderMeter($meter),
            'out' => $meter['used'] >= $meter['cap'],
        ];
    }
}
