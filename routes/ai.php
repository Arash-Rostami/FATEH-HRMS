<?php

use App\Http\Middleware\ApplyPilotModules;
use App\Services\Mcp\AppServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', AppServer::class)->middleware(['auth:sanctum', ApplyPilotModules::class, 'tenant.on:mcp', 'throttle:30,1,mcp']);
