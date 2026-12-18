<?php

return [
    'live' => [
        'contact' => (bool) env('CHAT_LIVE_CONTACT', false),
        'channel' => (bool) env('CHAT_LIVE_CHANNEL', false),
    ],
    'pulse' => [
        'contact' => (bool) env('CHAT_PULSE_CONTACT', false),
        'channel' => (bool) env('CHAT_PULSE_CHANNEL', false),
    ],
    'socket' => [
        'contact' => (bool) env('CHAT_SOCKET_CONTACT', false),
        'channel' => (bool) env('CHAT_SOCKET_CHANNEL', false),
        'host' => env('CHAT_SOCKET_HOST'),
        'port' => (int) env('CHAT_SOCKET_PORT', 443),
        'tls' => (bool) env('CHAT_SOCKET_TLS', true),
    ],
];
