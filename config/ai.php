<?php

$accuracyModel = env('AI_MODEL_ACCURACY') ?: env('AI_REPORT_MODEL') ?: 'Gemini-3-Flash-Preview';

return [
    'gateway' => [
        'url' => env('AI_API_URL') ?: env('AI_REPORT_API_URL'),
        'key' => env('AI_API_KEY') ?: env('AI_REPORT_API_KEY'),
        'model' => $accuracyModel,
        'fast_model' => env('AI_MODEL_SPEED') ?: $accuracyModel,
        'backup_model' => env('AI_MODEL_ACCURACY_BACKUP'),
        'fast_backup_model' => env('AI_MODEL_SPEED_BACKUP'),
        'backup_time' => 25,
        'response_format' => 'json_object',
        'daily_cap' => 5,
        'cooldown' => 3,
        'timeout' => 45,
        'connect_timeout' => 10,
        'max_output' => 16384,
        'down_for' => 30,
        'retry_within' => 10,
    ],

];
