<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.{id}', fn ($user, $id) => (int) $user->id === (int) $id);
