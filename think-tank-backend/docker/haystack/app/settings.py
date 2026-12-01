from __future__ import annotations

from dataclasses import dataclass
import json
import os


@dataclass(frozen=True)
class Settings:
    ollama_url: str
    ollama_model: str
    web_search_enabled: bool
    searxng_url: str
    search_timeout: int
    search_max_results: int
    search_language: str
    search_categories: str
    search_safe_search: int
    fetch_max_links: int
    voice_enabled: bool
    voice_stt_enabled: bool
    voice_stt_provider: str
    voice_stt_language: str
    voice_stt_max_upload_mb: int
    voice_stt_binary: str
    voice_stt_model: str
    voice_runtime_library_path: str
    voice_tts_enabled: bool
    voice_tts_provider: str
    voice_tts_voice: str
    voice_tts_binary: str
    voice_tts_model: str
    voice_tts_models: dict[str, str]

    @classmethod
    def from_env(cls) -> 'Settings':
        return cls(
            ollama_url=os.getenv('OLLAMA_URL', 'http://ollama:11434').rstrip('/'),
            ollama_model=os.getenv('OLLAMA_MODEL', 'gemma3:1b'),
            web_search_enabled=os.getenv('WEB_SEARCH_ENABLED', 'false').lower() == 'true',
            searxng_url=os.getenv('SEARXNG_URL', '').rstrip('/'),
            search_timeout=int(os.getenv('WEB_SEARCH_TIMEOUT', '10')),
            search_max_results=int(os.getenv('WEB_SEARCH_MAX_RESULTS', '5')),
            search_language=os.getenv('WEB_SEARCH_LANGUAGE', 'fr'),
            search_categories=os.getenv('WEB_SEARCH_CATEGORIES', 'general'),
            search_safe_search=int(os.getenv('WEB_SEARCH_SAFE_SEARCH', '1')),
            fetch_max_links=max(1, min(5, int(os.getenv('FETCH_MAX_LINKS', '3')))),
            voice_enabled=os.getenv('VOICE_ENABLED', 'false').lower() == 'true',
            voice_stt_enabled=os.getenv('VOICE_STT_ENABLED', 'false').lower() == 'true',
            voice_stt_provider=os.getenv('VOICE_STT_PROVIDER', '').strip(),
            voice_stt_language=os.getenv('VOICE_STT_LANGUAGE', 'fr-FR').strip(),
            voice_stt_max_upload_mb=max(1, int(os.getenv('VOICE_STT_MAX_UPLOAD_MB', '10'))),
            voice_stt_binary=os.getenv('VOICE_STT_BINARY', '').strip(),
            voice_stt_model=os.getenv('VOICE_STT_MODEL', '').strip(),
            voice_runtime_library_path=os.getenv('VOICE_RUNTIME_LIBRARY_PATH', '').strip(),
            voice_tts_enabled=os.getenv('VOICE_TTS_ENABLED', 'false').lower() == 'true',
            voice_tts_provider=os.getenv('VOICE_TTS_PROVIDER', '').strip(),
            voice_tts_voice=os.getenv('VOICE_TTS_VOICE', 'default').strip(),
            voice_tts_binary=os.getenv('VOICE_TTS_BINARY', '').strip(),
            voice_tts_model=os.getenv('VOICE_TTS_MODEL', '').strip(),
            voice_tts_models=cls._parse_voice_tts_models(
                os.getenv('VOICE_TTS_MODELS', '').strip(),
                os.getenv('VOICE_TTS_VOICE', 'default').strip(),
                os.getenv('VOICE_TTS_MODEL', '').strip(),
            ),
        )

    @staticmethod
    def _parse_voice_tts_models(raw: str, default_voice: str, default_model: str) -> dict[str, str]:
        models: dict[str, str] = {}

        if raw != '':
            try:
                decoded = json.loads(raw)
            except json.JSONDecodeError:
                decoded = None

            if isinstance(decoded, dict):
                for voice, model in decoded.items():
                    normalized_voice = str(voice).strip()
                    normalized_model = str(model).strip()
                    if normalized_voice != '' and normalized_model != '':
                        models[normalized_voice] = normalized_model

        normalized_default_voice = default_voice.strip()
        normalized_default_model = default_model.strip()
        if normalized_default_voice != '' and normalized_default_model != '':
            models.setdefault(normalized_default_voice, normalized_default_model)

        return models
