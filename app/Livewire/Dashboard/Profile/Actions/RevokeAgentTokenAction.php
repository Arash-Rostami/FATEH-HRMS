<?php

namespace App\Livewire\Dashboard\Profile\Actions;

use App\Models\User;
use App\Services\Menu\StateService;
use Illuminate\Support\Facades\DB;

class RevokeAgentTokenAction
{
    public function execute(User $user, int $tokenId): bool
    {
        return $this->flushIfAny($user->mcpTokens()->whereKey($tokenId)->delete()) > 0;
    }

    public function all(User $user): int
    {
        return $this->flushIfAny($user->mcpTokens()->delete());
    }

    private function flushIfAny(int $revoked): int
    {
        if ($revoked > 0) {
            DB::afterCommit(fn () => StateService::flush());
        }

        return $revoked;
    }
}
