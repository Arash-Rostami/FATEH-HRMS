<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuardsJsonEndpoint;
use App\Livewire\Dashboard\Channel\Actions\EnhanceChannelMessageAction;
use App\Livewire\Dashboard\Contact\Actions\EnhanceMessageAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class ChatRewriteController extends Controller
{
    use GuardsJsonEndpoint;

    public function __invoke(Request $request): JsonResponse
    {
        if ($denied = $this->guard($request)) {
            return $denied;
        }

        $user = $request->user();

        if (!is_string($request->input('uid')) || $request->input('uid') !== (string) $user->id) {
            return $this->reply(['ok' => false, 'reason' => 'identity', 'message' => 'با حساب دیگری وارد شده‌اید. صفحه را دوباره بارگذاری کنید.'], 409);
        }

        $scope = $request->input('scope');
        $text = $request->input('text');
        $room = $request->input('room');

        if (!in_array($scope, ['contact', 'channel'], true) || !is_string($text) || mb_strlen($text) > 20000
            || ($scope === 'channel' && (!is_int($room) || $room < 1))) {
            return $this->reply(['ok' => false, 'reason' => 'validation', 'message' => 'متن پیام معتبر نیست.'], 422);
        }

        try {
            $result = $scope === 'channel'
                ? app(EnhanceChannelMessageAction::class)->draft($room, (int) $user->id, $text)
                : app(EnhanceMessageAction::class)->draft((int) $user->id, $text);
        } catch (HttpException $e) {
            return $this->reply(['ok' => false, 'reason' => 'forbidden', 'message' => 'این امکان در دسترس نیست.'], $e->getStatusCode());
        } catch (Throwable $e) {
            report($e);

            return $this->reply(['ok' => false, 'reason' => 'error', 'message' => 'ارتباط با سرویس هوش مصنوعی برقرار نشد.'], 500);
        }

        return $this->reply($result);
    }

    private function reply(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status)->header('Cache-Control', 'no-store');
    }
}
