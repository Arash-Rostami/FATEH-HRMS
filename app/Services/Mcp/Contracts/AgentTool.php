<?php

namespace App\Services\Mcp\Contracts;

use App\Models\Reply;
use App\Services\ContentSanitizerService;
use Closure;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Illuminate\JsonSchema\Types\IntegerType;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Sanctum\PersonalAccessToken;
use Morilog\Jalali\CalendarUtils;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

abstract class AgentTool extends Tool
{
    public const READ = 'read';

    public const WRITE = 'write';

    protected const ROW_CAP = 30;

    protected const WRITE_PER_MINUTE = 10;

    protected const REQUEST_ID_PATTERN = '[A-Za-z0-9_-]{8,64}';

    protected const DEFAULT_LIMIT = 20;

    protected const THREAD_CAP = 25;

    protected const BEFORE_ID_RULE = 'nullable|integer:strict|min:1';

    protected const BODY_CUT = 2000;

    protected const REPLY_CUT = 500;

    protected const SNIPPET_CUT = 150;

    protected const SEARCH_CUT = 80;

    protected const DETAIL_CUT = 200;

    protected const PREVIEW_CUT = 300;

    protected const ANSWER_CUT = 4000;

    protected const REPLY_LIMIT = 10;

    private const WRITE_DECAY_SECONDS = 60;

    private const RATE_KEY = 'mcp-write:';

    private const HIDDEN_STATUSES = [403, 404];

    private const AUDIT_TARGETS = ['peer_id', 'channel_id', 'message_id', 'post_id', 'task_id', 'ticket_id', 'project_id'];

    private const RECEIPTS = 'mcp_send_receipts';

    private const RECEIPT_TTL_DAYS = 1;

    private const TRANSACTION_ATTEMPTS = 3;

    private const TITLE_MIN = 2;

    private const MIN_YEAR = 1300;

    private const MAX_YEAR = 1500;

    private const VISIBLE_CHAR = '/[^\s\p{Z}\p{Cf}\p{M}\x{2800}\x{3164}\x{FFA0}\x{115F}\x{1160}]/u';

    private const DATE_PATTERN = '/^(?<year>\d{4})\/(?<month>\d{1,2})\/(?<day>\d{1,2})\z/';

    private const TIME_PATTERN = '/^([01]?\d|2[0-3]):[0-5]\d\z/';

    protected function requestIdRule(bool $required): string
    {
        return ($required ? 'required' : 'nullable') . '|string|regex:/^' . self::REQUEST_ID_PATTERN . '\z/';
    }

    abstract protected function module(): string;

    abstract protected function verb(): string;

    abstract protected function run(Request $request, int $viewerId): array;

    public function ability(): string
    {
        return $this->module() . ':' . $this->verb();
    }

    public function name(): string
    {
        return $this->module() . '_' . Str::snake(Str::chopEnd(class_basename($this), 'Tool'));
    }

    public function shouldRegister(Request $request): bool
    {
        return $this->allowed($request);
    }

    public function handle(Request $request): Response
    {
        $started = microtime(true);
        $user = $request->user();

        if (!$this->allowed($request)) {
            $this->audit($request, 'unavailable', 0, $started);

            return Response::error('Tool unavailable.');
        }

        try {
            if ($this->verb() === self::WRITE
                && RateLimiter::hit(self::RATE_KEY . $user->id, self::WRITE_DECAY_SECONDS) > self::WRITE_PER_MINUTE) {
                $this->audit($request, 'throttled', 0, $started);

                return Response::error('Too many write requests, retry in a minute.');
            }

            $request->setArguments(array_filter($request->all(), fn (mixed $value): bool => $value !== ''));

            $result = $this->run($request, (int) $user->id);
            $isList = array_is_list($result);
            $result = $isList ? array_slice($result, 0, self::ROW_CAP) : $result;
            $response = Response::json($result);
        } catch (ValidationException $e) {
            $this->audit($request, 'rejected', 0, $started);

            throw $e;
        } catch (ModelNotFoundException|HttpException $e) {
            if ($e instanceof HttpException && !in_array($e->getStatusCode(), self::HIDDEN_STATUSES, true)) {
                return $this->failed($e, $request, $started);
            }

            $this->audit($request, 'not_available', 0, $started);

            return Response::error('Not available.');
        } catch (Throwable $e) {
            return $this->failed($e, $request, $started);
        }

        $rejected = !$isList && ($result['ok'] ?? null) === false;

        $this->audit($request, $rejected ? 'rejected' : 'ok', $rejected ? 0 : ($isList ? count($result) : 1), $started);

        return $response;
    }

    private function failed(Throwable $e, Request $request, float $started): Response
    {
        $user = $request->user();

        rescue(fn () => Log::warning('mcp.tool.failed', [
            'user_id' => $user->id,
            'token_id' => $user->currentAccessToken()->id,
            'tool' => $this->name(),
            'exception' => $e::class,
        ]), null, false);
        $this->audit($request, 'failed', 0, $started);

        return Response::error('Something went wrong.');
    }

    protected function text(string $body, int $max = 2000, string $field = 'body'): string
    {
        $text = trim((string) ContentSanitizerService::clean(trim($body)));

        if (!preg_match(self::VISIBLE_CHAR, $text) || mb_strlen($text) > $max) {
            throw ValidationException::withMessages([$field => "The {$field} must be 1 to {$max} characters of text."]);
        }

        return $text;
    }

    protected function cleanTitle(string $title, int $max = 255, string $field = 'title'): string
    {
        $title = trim($title);
        $min = self::TITLE_MIN;

        if (mb_strlen($title) < $min || mb_strlen($title) > $max) {
            throw ValidationException::withMessages([$field => "The {$field} must be {$min} to {$max} characters of text."]);
        }

        return $title;
    }

    protected function plainText(?string $body): string
    {
        return superClean($body, 1000000);
    }

    protected function jalaliDateTime(string $date, string $time, string $field): Carbon
    {
        if (!preg_match(self::DATE_PATTERN, $date, $m)
            || (int) $m['year'] < self::MIN_YEAR
            || (int) $m['year'] > self::MAX_YEAR
            || !CalendarUtils::checkDate((int) $m['year'], (int) $m['month'], (int) $m['day'], true)
            || !preg_match(self::TIME_PATTERN, $time)) {
            throw ValidationException::withMessages([$field => 'The date must be a valid Jalali date in Y/m/d format.']);
        }

        return Carbon::instance(CalendarUtils::createCarbonFromFormat('Y/m/d H:i:s', sprintf('%d/%02d/%02d %s:00', $m['year'], $m['month'], $m['day'], $time)));
    }

    protected function limitRule(int $max = self::ROW_CAP): string
    {
        return 'nullable|integer:strict|min:1|max:' . $max;
    }

    protected function limitSchema(JsonSchema $schema, int $max = self::ROW_CAP, int $default = self::DEFAULT_LIMIT): IntegerType
    {
        return $schema->integer()->min(1)->max($max)->default($default);
    }

    protected function beforeIdSchema(JsonSchema $schema, string $description): IntegerType
    {
        return $schema->integer()->min(1)->description($description);
    }

    protected function created(Model $model): array
    {
        return ['id' => $model->id, 'created_at' => $model->created_at?->toIso8601String()];
    }

    protected function optionalText(?string $value): ?string
    {
        return filled($value) ? trim($value) : null;
    }

    protected function clip(?string $text, int $max): array
    {
        $text = (string) $text;

        return ['text' => mb_substr($text, 0, $max), 'truncated' => mb_strlen($text) > $max];
    }

    protected function snippets(array $rows): array
    {
        return array_map(
            fn (array $row): array => array_merge($row, ['body' => mb_substr($row['body'], 0, self::SEARCH_CUT)]),
            $rows
        );
    }

    protected function replyRows(Relation $replies): array
    {
        return $replies
            ->with('user:id,name')
            ->reorder('id', 'desc')
            ->limit(self::REPLY_LIMIT)
            ->get(['id', 'user_id', 'body', 'created_at'])
            ->map(function (Reply $reply): array {
                $body = $this->clip($reply->body, self::REPLY_CUT);

                return [
                    'author' => $reply->user?->name,
                    'body' => $body['text'],
                    'truncated' => $body['truncated'],
                    'created_at' => $reply->created_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    protected function granted(PersonalAccessToken $token, string $module): bool
    {
        return $token->can($module . ':read') && !tenantOff($module . ':mcp');
    }

    private function receipts(int $viewerId): Builder
    {
        return DB::table(self::RECEIPTS)->where('user_id', $viewerId);
    }

    private function receipt(int $viewerId, string $requestId): Builder
    {
        return $this->receipts($viewerId)->where('request_id', $requestId);
    }

    protected function once(int $viewerId, ?string $requestId, string $fingerprint, Closure $create): array
    {
        if ($requestId === null) {
            return $create();
        }

        $this->receipts($viewerId)->where('created_at', '<', now()->subDays(self::RECEIPT_TTL_DAYS))->delete();

        return DB::transaction(function () use ($create, $viewerId, $requestId, $fingerprint): array {
            $row = [
                'user_id' => $viewerId,
                'request_id' => $requestId,
                'fp' => $fingerprint,
                'created_at' => now(),
            ];
            $read = fn () => $this->receipt($viewerId, $requestId)->lockForUpdate()->first();

            $inserted = DB::table(self::RECEIPTS)->insertOrIgnore($row);
            $receipt = $inserted ? null : $read();

            if (!$inserted && $receipt === null) {
                $inserted = DB::table(self::RECEIPTS)->insertOrIgnore($row);
                $receipt = $inserted ? null : $read();
            }

            if (!$inserted) {
                if ($receipt->fp !== $fingerprint) {
                    throw ValidationException::withMessages(['request_id' => 'This request_id was already used for a different message.']);
                }

                return ['id' => $receipt->message_id, 'created_at' => Carbon::parse($receipt->message_created_at)->toIso8601String()];
            }

            $result = $create();

            $this->receipt($viewerId, $requestId)->update(['message_id' => $result['id'], 'message_created_at' => Carbon::parse($result['created_at'])]);

            return $result;
        }, self::TRANSACTION_ATTEMPTS);
    }

    private function audit(Request $request, string $outcome, int $rows, float $started): void
    {
        $user = $request->user();

        if ($user === null) {
            return;
        }

        $target = array_map('intval', array_filter(
            Arr::only($request->all(), self::AUDIT_TARGETS),
            fn ($value) => filter_var($value, FILTER_VALIDATE_INT) !== false
        ));

        rescue(fn () => Log::info('mcp.tool', [
            'user_id' => $user->id,
            'token_id' => $user->currentAccessToken()?->id,
            'tool' => $this->name(),
            'outcome' => $outcome,
            'target' => $target,
            'rows' => $rows,
            'ms' => (int) ((microtime(true) - $started) * 1000),
        ]), null, false);
    }

    protected function allowed(Request $request): bool
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        return $token instanceof PersonalAccessToken
            && $token->expires_at !== null
            && !in_array('*', $token->abilities ?? [], true)
            && $token->can($this->ability())
            && !tenantOff($this->module() . ':mcp')
            && $user->isActive()
            && $user->hasTrustedEmail();
    }
}
