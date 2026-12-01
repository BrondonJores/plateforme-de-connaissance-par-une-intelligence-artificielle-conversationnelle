from __future__ import annotations

import os


class Settings:
    def __init__(self) -> None:
        self.openai_api_key = os.getenv('OPENAI_API_KEY', '').strip()
        self.realtime_enabled = os.getenv('VOICE_REALTIME_ENABLED', 'false').lower() in {'1', 'true', 'yes', 'on'}
        self.realtime_model = os.getenv('VOICE_REALTIME_MODEL', 'gpt-realtime').strip() or 'gpt-realtime'
        self.realtime_voice = os.getenv('VOICE_REALTIME_VOICE', 'verse').strip() or 'verse'
        self.realtime_language = os.getenv('VOICE_REALTIME_LANGUAGE', 'fr').strip() or 'fr'
        self.realtime_transcription_model = (
            os.getenv('VOICE_REALTIME_TRANSCRIPTION_MODEL', 'gpt-4o-mini-transcribe').strip()
            or 'gpt-4o-mini-transcribe'
        )
        self.realtime_instructions = (
            os.getenv(
                'VOICE_REALTIME_INSTRUCTIONS',
                (
                    "Tu es l'assistant vocal de l'institut. "
                    "Réponds en français, de façon naturelle, concise et conversationnelle. "
                    "Quand une réponse dépend du contenu public du site, reste prudente et dis-le clairement."
                ),
            ).strip()
        )
        self.realtime_idle_timeout_ms = int(os.getenv('VOICE_REALTIME_IDLE_TIMEOUT_MS', '6000'))
        self.realtime_silence_duration_ms = int(os.getenv('VOICE_REALTIME_SILENCE_DURATION_MS', '700'))
        self.realtime_prefix_padding_ms = int(os.getenv('VOICE_REALTIME_PREFIX_PADDING_MS', '300'))
        self.realtime_vad_threshold = float(os.getenv('VOICE_REALTIME_VAD_THRESHOLD', '0.5'))
        self.realtime_session_ttl_seconds = int(os.getenv('VOICE_REALTIME_SESSION_TTL_SECONDS', '600'))
        self.livekit_ws_url = os.getenv('LIVEKIT_WS_URL', 'ws://livekit:7880').strip() or 'ws://livekit:7880'
        self.livekit_api_key = os.getenv('LIVEKIT_API_KEY', 'devkey').strip() or 'devkey'
        self.livekit_api_secret = os.getenv('LIVEKIT_API_SECRET', 'secret').strip() or 'secret'
        self.livekit_agent_identity = os.getenv('LIVEKIT_AGENT_IDENTITY', 'nora-live').strip() or 'nora-live'
        self.livekit_agent_name = os.getenv('LIVEKIT_AGENT_NAME', 'Nora').strip() or 'Nora'
        self.assistant_api_url = os.getenv('ASSISTANT_API_URL', 'http://laravel.test').strip() or 'http://laravel.test'
        self.assistant_stream_path = os.getenv('ASSISTANT_STREAM_PATH', '/api/v1/assistant/stream').strip() or '/api/v1/assistant/stream'
        self.assistant_metadata_path_template = (
            os.getenv(
                'ASSISTANT_METADATA_PATH_TEMPLATE',
                '/api/v1/assistant/stream/{request_id}/metadata',
            ).strip()
            or '/api/v1/assistant/stream/{request_id}/metadata'
        )
        self.assistant_request_timeout = float(os.getenv('ASSISTANT_REQUEST_TIMEOUT', '120'))
        self.assistant_name = os.getenv('ASSISTANT_NAME', 'Nora').strip() or 'Nora'

    @property
    def available(self) -> bool:
        return self.realtime_enabled and self.openai_api_key != ''

    @property
    def livekit_available(self) -> bool:
        return (
            self.realtime_enabled
            and self.livekit_ws_url != ''
            and self.livekit_api_key != ''
            and self.livekit_api_secret != ''
            and self.assistant_api_url != ''
        )
