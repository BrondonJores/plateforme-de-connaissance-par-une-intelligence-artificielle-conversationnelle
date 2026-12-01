from __future__ import annotations

from typing import Any

import httpx
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

from .livekit_agent import LiveKitAgentManager
from .settings import Settings

app = FastAPI(title='Think Tank Realtime Voice', version='1.0.0')
settings = Settings()
livekit_agent_manager = LiveKitAgentManager(settings)


class RealtimeSessionPayload(BaseModel):
    assistant_context: dict[str, Any] | None = None
    seed_message: str | None = None
    search_web: bool = False
    search_max_results: int | None = None


class LiveKitJoinPayload(BaseModel):
    room: str
    assistant_context: dict[str, Any] | None = None
    seed_message: str | None = None
    search_web: bool = False
    search_max_results: int | None = None


@app.get('/health')
def health() -> dict[str, Any]:
    return {
        'status': 'ok' if settings.available else 'degraded',
        'realtime': realtime_capabilities(),
        'livekit': {
            'available': settings.livekit_available,
            'provider': 'livekit-local',
        },
    }


@app.get('/v1/realtime/capabilities')
def realtime_capabilities() -> dict[str, Any]:
    return {
        'available': settings.available,
        'provider': 'openai',
        'transport': 'webrtc',
        'model': settings.realtime_model,
        'voice': settings.realtime_voice,
        'language': settings.realtime_language,
        'web_search_available': False,
    }


@app.post('/v1/realtime/session')
async def create_realtime_session(payload: RealtimeSessionPayload) -> dict[str, Any]:
    if not settings.available:
        raise HTTPException(status_code=503, detail='Le service vocal temps réel n’est pas configuré.')

    try:
        async with httpx.AsyncClient(timeout=20.0) as client:
            response = await client.post(
                'https://api.openai.com/v1/realtime/client_secrets',
                headers={
                    'Authorization': f'Bearer {settings.openai_api_key}',
                    'Content-Type': 'application/json',
                },
                json={
                    'expires_after': {
                        'anchor': 'created_at',
                        'seconds': settings.realtime_session_ttl_seconds,
                    },
                    'session': {
                        'type': 'realtime',
                        'model': settings.realtime_model,
                        'instructions': build_instructions(payload.assistant_context, payload.seed_message),
                        'audio': {
                            'input': {
                                'transcription': {
                                    'model': settings.realtime_transcription_model,
                                    'language': settings.realtime_language,
                                },
                                'turn_detection': {
                                    'type': 'server_vad',
                                    'create_response': True,
                                    'interrupt_response': True,
                                    'idle_timeout_ms': settings.realtime_idle_timeout_ms,
                                    'prefix_padding_ms': settings.realtime_prefix_padding_ms,
                                    'silence_duration_ms': settings.realtime_silence_duration_ms,
                                    'threshold': settings.realtime_vad_threshold,
                                },
                            },
                            'output': {
                                'voice': settings.realtime_voice,
                            },
                        },
                        'output_modalities': ['audio'],
                    },
                },
            )
    except httpx.HTTPError as exception:
        raise HTTPException(status_code=503, detail='OpenAI Realtime est indisponible.') from exception

    if response.status_code >= 400:
        detail = response.json().get('error', {}).get('message', 'La création de session Realtime a échoué.')
        raise HTTPException(status_code=503, detail=detail)

    session_payload = response.json()
    session = session_payload.get('session', {}) if isinstance(session_payload, dict) else {}

    return {
        'provider': 'openai',
        'transport': 'webrtc',
        'web_search_available': False,
        'client_secret': session_payload.get('client_secret') or {'value': session_payload.get('value')},
        'expires_at': session_payload.get('expires_at'),
        'session': {
            'model': session.get('model', settings.realtime_model),
            'voice': session.get('audio', {}).get('output', {}).get('voice', settings.realtime_voice),
            'instructions': session.get('instructions', ''),
            'turn_detection': session.get('audio', {}).get('input', {}).get('turn_detection', {}),
        },
    }


@app.post('/v1/livekit/join')
async def join_livekit_room(payload: LiveKitJoinPayload) -> dict[str, Any]:
    if not settings.livekit_available:
        raise HTTPException(status_code=503, detail='Le worker LiveKit local n’est pas configuré.')

    room = payload.room.strip()
    if room == '':
        raise HTTPException(status_code=422, detail='Le nom de room LiveKit est requis.')

    try:
        return await livekit_agent_manager.ensure_session(
            room_name=room,
            assistant_context=payload.assistant_context,
            seed_message=payload.seed_message,
            search_web=payload.search_web,
            search_max_results=payload.search_max_results,
        )
    except Exception as exception:  # noqa: BLE001
        raise HTTPException(status_code=503, detail='Le worker LiveKit local est indisponible.') from exception


def build_instructions(assistant_context: dict[str, Any] | None, seed_message: str | None) -> str:
    parts = [settings.realtime_instructions]

    if assistant_context:
        kind = str(assistant_context.get('kind', '')).strip()
        resource_id = assistant_context.get('resourceId')
        intent = str(assistant_context.get('intent', '')).strip()
        context_parts = []

        if kind != '':
            context_parts.append(f'Contexte du site: {kind}.')
        if resource_id not in (None, ''):
            context_parts.append(f'Identifiant de ressource: {resource_id}.')
        if intent != '':
            context_parts.append(f'Intention initiale: {intent}.')

        if context_parts:
            parts.append(' '.join(context_parts))

    if seed_message and seed_message.strip() != '':
        parts.append(f"Demande initiale probable: {seed_message.strip()}")

    return '\n\n'.join(part for part in parts if part.strip() != '')
