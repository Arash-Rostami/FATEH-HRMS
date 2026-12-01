<?php

namespace App\Services\Mcp\Modules\Reservation;

use App\Enums\ResourceType;
use App\Livewire\Dashboard\Reservation\Actions\BookAction;
use App\Models\Resource;
use App\Models\User;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\Reservation\ReservationRefusedException;
use App\Services\Reservation\ValidationService;
use App\Services\Reservation\Validators\BookingPermission;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

class CreateReservationTool extends AgentTool
{
    private const ACTIVE = 'active';

    protected string $description = 'Books ONE reservation of one resource for the token owner on a Jalali date, exactly like the booking page: full-day types (for example seats or parking) take the whole day, so omit the times (a malformed time is still rejected, and changing even an unused time counts as a different booking for a retry: replay the original arguments exactly); hourly types (for example meetings) need BOTH start_time and end_time (HH:mm). A resource the owner may not book, an inactive type and a missing resource all answer the same "Not available.". All booking rules of the page apply with no administrator exceptions: the owner\'s booking permission for the type, past and notice limits, allowed days and hours, durations, monthly quota, conflicts and the resource\'s availability; a refusal comes back as a validation error with the rule\'s message. No recurrence, and it cannot be cancelled, edited or moved through this tool. A meeting booking puts the usual calendar invitation in place only when the booking page would (it needs a matching related user); do not promise an invitation. Call only when the user explicitly asks to book, after reservation_check_availability. Always pass a stable request_id and reuse it on every retry of the same booking, so a retry returns the original reservation instead of booking twice. A receipt is kept for 24 hours; reusing a request_id for a different booking is rejected.';

    protected function module(): string
    {
        return ReservationModule::KEY;
    }

    protected function verb(): string
    {
        return self::WRITE;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'resource_id' => $schema->integer()->min(1)->required()->description('The resource id from reservation_check_availability.'),
            'date' => $schema->string()->required()->description('Jalali date in Y/m/d format, for example 1405/09/20.'),
            'start_time' => $schema->string()->description('Hourly types only: start time HH:mm.'),
            'end_time' => $schema->string()->description('Hourly types only: end time HH:mm, after start_time.'),
            'request_id' => $schema->string()->min(8)->max(64)->required()->description('Required stable id for this booking, 8 to 64 characters of letters, digits, underscore or hyphen. Reuse it on retries.'),
        ];
    }

    protected function run(Request $request, int $viewerId): array
    {
        $data = $request->validate([
            'resource_id' => 'required|integer:strict|min:1',
            'date' => 'required|string',
            'start_time' => 'nullable|string|date_format:H:i',
            'end_time' => 'nullable|string|date_format:H:i',
            'request_id' => $this->requestIdRule(true),
        ]);

        $day = $this->jalaliDateTime($data['date'], '00:00', 'date');
        $startTime = $data['start_time'] ?? null;
        $endTime = $data['end_time'] ?? null;

        $create = function () use ($data, $day, $startTime, $endTime, $viewerId): array {
            $user = User::whereKey($viewerId)->lockForUpdate()->firstOrFail();
            $resource = Resource::whereKey($data['resource_id'])->lockForUpdate()->firstOrFail();
            $type = ResourceType::tryFrom($resource->type);

            abort_unless($this->bookable($user, $type, $resource), 404);

            if ($type->isFullDay()) {
                [$start, $end] = [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
            } else {
                if ($startTime === null || $endTime === null) {
                    throw ValidationException::withMessages(['start_time' => 'Hourly types need both start_time and end_time.']);
                }

                [$start, $end] = [$this->jalaliDateTime($data['date'], $startTime, 'date'), $this->jalaliDateTime($data['date'], $endTime, 'date')];
            }

            try {
                $reservation = app(BookAction::class)->execute($user, $resource, $start, $end, $type->isFullDay(), null, false);
            } catch (ReservationRefusedException $e) {
                throw ValidationException::withMessages(['reservation' => $e->getMessage()]);
            }

            return $this->created($reservation);
        };

        return $this->once($viewerId, $data['request_id'], sha1(json_encode(['reservation', $data['resource_id'], $day->toDateString(), $startTime, $endTime])), $create);
    }

    private function bookable(User $user, ?ResourceType $type, Resource $resource): bool
    {
        return $user->isActive()
            && $user->hasTrustedEmail()
            && $type !== null
            && $resource->status === self::ACTIVE
            && BookingPermission::allows($user->booking, $resource->type)
            && app(ValidationService::class)->isTypeActive($resource->type);
    }
}
