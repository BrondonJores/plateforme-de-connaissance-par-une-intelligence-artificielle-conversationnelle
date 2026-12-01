from __future__ import annotations

from typing import Any

import os
import tempfile

from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from fastapi.responses import StreamingResponse

from .ollama_gateway import OllamaGateway
from .orchestrator import ChatOrchestrator
from .schemas import ChatPayload, VoiceSynthesisPayload
from .settings import Settings
from .voice_pipeline import VoicePipeline
from .web_pipeline import WebSearchPipeline

app = FastAPI(title='Think Tank Haystack', version='1.0.0')

settings = Settings.from_env()
web_pipeline = WebSearchPipeline(settings)
gateway = OllamaGateway(settings)
orchestrator = ChatOrchestrator(settings, gateway, web_pipeline)
voice_pipeline = VoicePipeline(settings)


@app.get('/health')
def health() -> dict[str, Any]:
    payload = orchestrator.health()
    payload['voice'] = voice_pipeline.capabilities()
    return payload


@app.post('/v1/chat')
def chat(payload: ChatPayload) -> dict[str, Any]:
    try:
        return orchestrator.chat(payload)
    except Exception as exception:
        raise HTTPException(status_code=503, detail='Le sidecar Haystack est indisponible.') from exception


@app.post('/v1/chat/stream')
def chat_stream(payload: ChatPayload) -> StreamingResponse:
    try:
        return StreamingResponse(
            orchestrator.stream_chat(payload),
            media_type='application/x-ndjson; charset=utf-8',
        )
    except Exception as exception:
        raise HTTPException(status_code=503, detail='Le sidecar Haystack est indisponible.') from exception


@app.get('/v1/voice/capabilities')
def voice_capabilities() -> dict[str, Any]:
    return voice_pipeline.capabilities()


@app.post('/v1/voice/transcribe')
async def voice_transcribe(audio: UploadFile = File(...), language: str = Form('fr-FR')) -> dict[str, Any]:
    suffix = os.path.splitext(audio.filename or '')[1] or '.webm'

    with tempfile.NamedTemporaryFile(delete=False, suffix=suffix) as handle:
        content = await audio.read()
        handle.write(content)
        temp_path = handle.name

    try:
        return voice_pipeline.transcribe(temp_path, language)
    except Exception as exception:
        raise HTTPException(status_code=503, detail=str(exception)) from exception
    finally:
        if os.path.isfile(temp_path):
            os.unlink(temp_path)


@app.post('/v1/voice/synthesize')
def voice_synthesize(payload: VoiceSynthesisPayload) -> dict[str, Any]:
    try:
        return voice_pipeline.synthesize(payload.text, payload.voice)
    except Exception as exception:
        raise HTTPException(status_code=503, detail=str(exception)) from exception
