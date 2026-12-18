<?php

namespace App\Services\Messaging\Concerns;

use App\Services\ContentSanitizerService;
use App\Services\Messaging\ClientIdConflictException;
use Illuminate\Database\Eloquent\Model;

trait ResolvesClientId
{
    private function resolveClientId(string $model, string $roomColumn, int $senderId, int $room, string $body, string $clientId): ?Model
    {
        $row = $model::withTrashed()->where('sender_id', $senderId)->where('client_id', $clientId)->first();

        if (!$row) {
            return null;
        }

        $sameBody = $row->body === ContentSanitizerService::clean(trim($body)) || $row->is_edited || $row->trashed();

        if ((int) $row->{$roomColumn} !== $room || !$sameBody) {
            throw new ClientIdConflictException();
        }

        return $row;
    }
}
