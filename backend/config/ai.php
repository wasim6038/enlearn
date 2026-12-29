<?php

return [
    'speech' => [
        'enabled' => (bool) env('AI_SPEECH_ENABLED', false),
        'provider' => env('AI_SPEECH_PROVIDER', 'none'),
        'api_key' => env('AI_SPEECH_API_KEY', ''),
    ],
];
