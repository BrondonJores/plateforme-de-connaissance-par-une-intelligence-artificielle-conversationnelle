from __future__ import annotations

from typing import Any

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

from .livekit_agent import LiveKitAgentManager
from .pipeline import build_pipeline_descriptor
from .settings import Settings

app = FastAPI(title='Nora Voice Agent', version='0.1.0')
settings = Settings()
livekit_agent_manager = LiveKitAgentManager(settings)


class SessionBootstrapPayload(BaseModel):
    assistant_context: dict[str, Any] | None = None
    seed_message: str | None = None
    room_name: str | None = None
    search_web: bool = False
    search_max_results: int | None = None


@app.get('/health')
def health() -> dict[str, Any]:
    return {
        'status': 'ok' if settings.enabled else 'degraded',
        'service': 'nora-voice-agent',
        'capabilities': settings.capabilities(),
    }


@app.get('/v1/capabilities')
def capabilities() -> dict[str, Any]:
    return settings.capabilities()


@app.post('/v1/session/bootstrap')
async def bootstrap_session(payload: SessionBootstrapPayload) -> dict[str, Any]:
    if not settings.enabled:
        raise HTTPException(status_code=503, detail='Le service vocal Nora local n’est pas activé.')

    descriptor = build_pipeline_descriptor(settings)
    room_name = (payload.room_name or '').strip()
    join_payload: dict[str, Any] | None = None

    if room_name == '':
        raise HTTPException(status_code=422, detail='Le nom de room LiveKit est requis.')

    if settings.transport == 'livekit':
        try:
            join_payload = await livekit_agent_manager.ensure_session(
                room_name=room_name,
                assistant_context=payload.assistant_context,
                seed_message=payload.seed_message,
                search_web=payload.search_web,
                search_max_results=payload.search_max_results,
            )
            descriptor.joined = True
        except Exception as exception:  # noqa: BLE001
            raise HTTPException(status_code=503, detail='Le join LiveKit de Nora a échoué.') from exception

    return {
        'message': 'Le service vocal Nora local est prêt.',
        'room_name': room_name,
        'seed_message': payload.seed_message,
        'assistant_context': payload.assistant_context,
        'search_web': payload.search_web,
        'search_max_results': payload.search_max_results,
        'session': join_payload,
        'pipeline': descriptor.to_payload(),
    }
