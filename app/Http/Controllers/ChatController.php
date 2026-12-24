<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsJsonEndpoint;
use App\Livewire\Dashboard\Channel\Actions\SendChannelMessageAction;
use App\Livewire\Dashboard\Contact\Actions\SendMessageAction;
use App\Models\Message;
use App\Services\ContentSanitizerService;
use App\Services\Messaging\ClientIdConflictException;
use App\Services\Messaging\PollDigestService;
use App\Services\Messaging\TypingStore;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ChatController extends Controller
{
    use GuardsJsonEndpoint;

    private const SCOPES = [
        'contact' => ['action' => SendMessageAction::class, 'max' => 2000],
        'channel' => ['action' => SendChannelMessageAction::class, 'max' => 4000],
    ];

    public function send(Request $request): JsonResponse
    {
        if ($denied = $this->guard($request)) {
            return $denied;
        }

        $user = $request->user();

        $claimed = $request->input('uid');

        if (!is_string($claimed) || $claimed !== (string) $user->id) {
            return $this->fail('identity', 'با حساب دیگری وارد شده‌اید. صفحه را دوباره بارگذاری کنید.', 409);
        }

        $scope = $request->input('scope');

        if (!is_string($scope) || !chatLiveOn($scope)) {
            return $this->fail('off', 'ارسال سریع فعال نیست.', 404);
        }

        if (!$user->isActive()) {
            return $this->fail('inactive', 'حساب کاربری شما فعال نیست.', 403);
        }

        $validator = Validator::make($request->all(), [
            'room' => ['required', 'integer', 'min:1', 'max:999999999999999'],
            'body' => ['required', 'string', 'max:20000'],
            'cid' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}\z/'],
        ]);

        if ($validator->fails() || !is_int($request->input('room'))) {
            return $this->fail('validation', 'متن پیام معتبر نیست.', 422);
        }

        $body = (string) ContentSanitizerService::clean(trim((string) $request->input('body')));
        $length = mb_strlen($body);

        if ($length < 1 || $length > self::SCOPES[$scope]['max']) {
            return $this->fail('validation', 'متن پیام معتبر نیست.', 422);
        }

        try {
            $room = (int) $request->input('room');
            $message = app(self::SCOPES[$scope]['action'])->create((int) $user->id, $room, $body, null, [], false, (string) $request->input('cid'));
        } catch (ModelNotFoundException) {
            return $this->fail('recipient', 'گیرنده در دسترس نیست.', 404);
        } catch (ClientIdConflictException) {
            return $this->fail('cid', 'شناسهٔ این پیام قبلاً برای پیام دیگری استفاده شده است.', 422);
        } catch (HttpException $e) {
            if ($scope !== 'channel') {
                throw $e;
            }

            return $this->fail('forbidden', 'امکان ارسال پیام در این گروه را ندارید.', 403);
        }

        return $this->reply([
            'ok' => true,
            'id' => $message->id,
            'cid' => $message->client_id,
            'at' => $message->created_at?->toIso8601String(),
            'dup' => !$message->wasRecentlyCreated,
        ]);
    }

    public function pulse(Request $request): JsonResponse
    {
        if ($request->query('scope') === 'channel') {
            return $this->channelPulse($request);
        }

        if (!chatPulseOn('contact')) {
            return $this->reply(['ok' => false, 'reason' => 'off'], 404);
        }

        $user = $request->user();

        if (!$user) {
            return $this->reply(['ok' => false, 'reason' => 'auth'], 401);
        }

        $room = $request->query('room');

        if (!is_string($room) || !ctype_digit($room) || $room === '' || strlen($room) > 15 || (int) $room < 1) {
            return $this->reply(['ok' => false, 'reason' => 'validation'], 422);
        }

        $room = (int) $room;
        $me = (int) $user->id;
        $svKey = "dm:sv:{$me}";
        $rvKey = Message::pairVersionKey($me, $room);
        $tyKey = TypingStore::dmKey($room, $me);

        $versions = PollDigestService::versions([$svKey, $rvKey, $tyKey]);

        return $this->reply([
            'ok' => true,
            'sv' => $versions[$svKey],
            'rv' => $versions[$rvKey],
            'ty' => $versions[$tyKey] === '0' ? '0' : '1',
            'bv' => $versions[$svKey] . ':' . PollDigestService::channelBadgeVersion($me),
            'room' => $room,
        ]);
    }

    private function channelPulse(Request $request): JsonResponse
    {
        if (!chatPulseOn('channel')) {
            return $this->reply(['ok' => false, 'reason' => 'off'], 404);
        }

        $user = $request->user();

        if (!$user) {
            return $this->reply(['ok' => false, 'reason' => 'auth'], 401);
        }

        $room = $request->query('room');

        if (!is_string($room) || !ctype_digit($room) || strlen($room) > 15 || (int) $room < 1) {
            return $this->reply(['ok' => false, 'reason' => 'validation'], 422);
        }

        $room = (int) $room;
        $me = (int) $user->id;

        $ids = PollDigestService::memberChannelIds($me);

        if (!in_array($room, $ids, true)) {
            $ids = PollDigestService::memberChannelIds($me, true);

            if (!in_array($room, $ids, true)) {
                return $this->reply(['ok' => false, 'reason' => 'forbidden'], 403);
            }
        }

        $tvKeys = array_map(fn (int $id) => "ch:tv:{$id}", $ids);
        $rvKey = "ch:rv:{$room}";
        $meKey = "ch:me:{$me}";
        $tyKey = TypingStore::channelKey($room);
        $dmKey = "dm:sv:{$me}";
        $cached = Cache::many([...$tvKeys, $rvKey, $meKey, $tyKey, $dmKey]);
        $version = fn (string $key): string => (string) ($cached[$key] ?? '0');
        $now = now()->timestamp;
        $typing = collect($cached[$tyKey] ?? [])
            ->filter(fn ($entry, $userId) => $entry[1] > $now && (int) $userId !== $me)
            ->map(fn ($entry) => $entry[0])
            ->sort()
            ->values();

        $sv = crc32(implode(',', $ids)) . ':' . crc32(implode(',', array_map($version, $tvKeys))) . ':' . $version($meKey);

        return $this->reply([
            'ok' => true,
            'sv' => $sv,
            'rv' => $version("ch:tv:{$room}") . ':' . $version($rvKey),
            'ty' => $typing->isEmpty() ? '0' : (string) crc32($typing->implode(',')),
            'bv' => $version($dmKey) . ':' . $sv,
            'room' => $room,
        ]);
    }

    private function fail(string $reason, string $message, int $status): JsonResponse
    {
        return $this->reply(['ok' => false, 'reason' => $reason, 'message' => $message], $status);
    }

    private function reply(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)->header('Cache-Control', 'no-store');
    }
}
