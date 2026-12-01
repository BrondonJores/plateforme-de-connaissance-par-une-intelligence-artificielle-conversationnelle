from __future__ import annotations

import os


class Settings:
    def __init__(self) -> None:
        self.enabled = os.getenv('NORA_VOICE_AGENT_ENABLED', 'false').lower() in {'1', 'true', 'yes', 'on'}
        self.agent_name = os.getenv('NORA_VOICE_AGENT_NAME', 'Nora').strip() or 'Nora'
        self.transport = os.getenv('NORA_VOICE_AGENT_TRANSPORT', 'livekit').strip() or 'livekit'
        self.mode = os.getenv('NORA_VOICE_AGENT_MODE', 'local-pipeline').strip() or 'local-pipeline'
        self.language = os.getenv('NORA_VOICE_AGENT_LANGUAGE', 'fr').strip() or 'fr'
        self.livekit_ws_url = os.getenv('LIVEKIT_INTERNAL_WS_URL', 'ws://livekit:7880').strip() or 'ws://livekit:7880'
        self.livekit_api_key = os.getenv('LIVEKIT_API_KEY', 'devkey').strip() or 'devkey'
        self.livekit_api_secret = os.getenv('LIVEKIT_API_SECRET', 'secret').strip() or 'secret'
        self.livekit_agent_identity = os.getenv('LIVEKIT_AGENT_IDENTITY', 'nora-live').strip() or 'nora-live'
        self.livekit_agent_name = os.getenv('LIVEKIT_AGENT_NAME', self.agent_name).strip() or self.agent_name
        self.livekit_room_prefix = os.getenv('LIVEKIT_ROOM_PREFIX', 'assistant').strip() or 'assistant'
        self.ollama_url = os.getenv('GEMMA_URL', 'http://ollama:11434').strip() or 'http://ollama:11434'
        self.ollama_model = os.getenv('GEMMA_MODEL', 'gemma3:1b').strip() or 'gemma3:1b'
        self.stt_provider = os.getenv('NORA_VOICE_AGENT_STT_PROVIDER', 'whisper').strip() or 'whisper'
        self.stt_model = os.getenv('NORA_VOICE_AGENT_STT_MODEL', 'base').strip() or 'base'
        self.tts_provider = os.getenv('NORA_VOICE_AGENT_TTS_PROVIDER', 'piper').strip() or 'piper'
        self.tts_voice = os.getenv('VOICE_TTS_VOICE', 'fr_FR-upmc-medium').strip() or 'fr_FR-upmc-medium'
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

    def capabilities(self) -> dict[str, object]:
        return {
            'available': self.enabled,
            'agent_name': self.agent_name,
            'transport': self.transport,
            'mode': self.mode,
            'language': self.language,
            'livekit': {
                'ws_url': self.livekit_ws_url,
                'room_prefix': self.livekit_room_prefix,
            },
            'llm': {
                'provider': 'ollama',
                'url': self.ollama_url,
                'model': self.ollama_model,
            },
            'stt': {
                'provider': self.stt_provider,
                'model': self.stt_model,
            },
            'tts': {
                'provider': self.tts_provider,
                'voice': self.tts_voice,
            },
        }
