<?php

$voiceTtsModels = json_decode((string) env('VOICE_TTS_MODELS', '{"fr_FR-upmc-medium":"/models/piper/fr_FR-upmc-medium.onnx","fr_FR-siwis-medium":"/models/piper/fr_FR-siwis-medium.onnx"}'), true);

if (!is_array($voiceTtsModels)) {
    $voiceTtsModels = [];
}

$voiceTtsModels = array_filter(
    $voiceTtsModels,
    static fn (mixed $path, mixed $voice): bool => is_string($voice) && trim($voice) !== '' && is_string($path) && trim($path) !== '',
    ARRAY_FILTER_USE_BOTH,
);

return [
    'assistant' => [
        'name' => env('ASSISTANT_NAME', 'Nora'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'gemma' => [
        'url' => env('GEMMA_URL', 'http://ollama:11434'),
        'model' => env('GEMMA_MODEL', 'gemma3:1b'),
        'timeout' => env('GEMMA_TIMEOUT', 120),
        'enabled' => env('GEMMA_ENABLED', true),
        'cache_duration' => env('GEMMA_CACHE_DURATION', 3600),
    ],

    'haystack' => [
        'url' => env('HAYSTACK_URL', 'http://haystack:8000'),
        'timeout' => env('HAYSTACK_TIMEOUT', 180),
        'enabled' => env('HAYSTACK_ENABLED', true),
    ],

    'web_search' => [
        'enabled' => env('WEB_SEARCH_ENABLED', false),
        'url' => env('SEARXNG_URL', ''),
        'timeout' => env('WEB_SEARCH_TIMEOUT', 10),
        'max_results' => env('WEB_SEARCH_MAX_RESULTS', 5),
        'language' => env('WEB_SEARCH_LANGUAGE', 'fr'),
        'categories' => env('WEB_SEARCH_CATEGORIES', 'general'),
        'safe_search' => env('WEB_SEARCH_SAFE_SEARCH', 1),
    ],

    'voice' => [
        'enabled' => env('VOICE_ENABLED', false),
        'stt' => [
            'enabled' => env('VOICE_STT_ENABLED', false),
            'provider' => env('VOICE_STT_PROVIDER', ''),
            'language' => env('VOICE_STT_LANGUAGE', 'fr-FR'),
            'max_upload_mb' => env('VOICE_STT_MAX_UPLOAD_MB', 10),
            'binary' => env('VOICE_STT_BINARY', ''),
            'model' => env('VOICE_STT_MODEL', ''),
        ],
        'tts' => [
            'enabled' => env('VOICE_TTS_ENABLED', false),
            'provider' => env('VOICE_TTS_PROVIDER', ''),
            'voice' => env('VOICE_TTS_VOICE', 'default'),
            'binary' => env('VOICE_TTS_BINARY', ''),
            'model' => env('VOICE_TTS_MODEL', ''),
            'models' => $voiceTtsModels,
            'available_voices' => array_keys($voiceTtsModels),
        ],
        'realtime' => [
            'enabled' => env('VOICE_REALTIME_ENABLED', false),
            'provider' => env('VOICE_REALTIME_PROVIDER', 'auto'),
            'url' => env('VOICE_REALTIME_URL', 'http://realtime-voice:8000'),
            'timeout' => env('VOICE_REALTIME_TIMEOUT', 20),
            'model' => env('VOICE_REALTIME_MODEL', 'gpt-realtime'),
            'voice' => env('VOICE_REALTIME_VOICE', 'verse'),
            'livekit' => [
                'ws_url' => env('LIVEKIT_WS_URL', 'ws://localhost:7880'),
                'api_key' => env('LIVEKIT_API_KEY', 'devkey'),
                'api_secret' => env('LIVEKIT_API_SECRET', 'secret'),
                'agent_identity' => env('LIVEKIT_AGENT_IDENTITY', 'nora-live'),
                'room_prefix' => env('LIVEKIT_ROOM_PREFIX', 'assistant'),
                'token_ttl_seconds' => env('LIVEKIT_TOKEN_TTL_SECONDS', 3600),
            ],
            'pipecat' => [
                'enabled' => env('NORA_VOICE_AGENT_ENABLED', false),
                'url' => env('NORA_VOICE_AGENT_URL', 'http://pipecat-agent:8000'),
                'transport' => env('NORA_VOICE_AGENT_TRANSPORT', 'livekit'),
                'mode' => env('NORA_VOICE_AGENT_MODE', 'local-pipeline'),
                'language' => env('NORA_VOICE_AGENT_LANGUAGE', 'fr'),
                'stt_provider' => env('NORA_VOICE_AGENT_STT_PROVIDER', 'whisper'),
                'stt_model' => env('NORA_VOICE_AGENT_STT_MODEL', 'base'),
                'tts_provider' => env('NORA_VOICE_AGENT_TTS_PROVIDER', 'piper'),
            ],
        ],
    ],
];
