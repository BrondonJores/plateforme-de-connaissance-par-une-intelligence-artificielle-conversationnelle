from __future__ import annotations

from dataclasses import dataclass
from typing import Any

from .settings import Settings


@dataclass(slots=True)
class PipelineDescriptor:
    agent_name: str
    transport: str
    llm_model: str
    stt_provider: str
    tts_provider: str
    joined: bool = False

    def to_payload(self) -> dict[str, Any]:
        return {
            'agent_name': self.agent_name,
            'transport': self.transport,
            'llm_model': self.llm_model,
            'stt_provider': self.stt_provider,
            'tts_provider': self.tts_provider,
            'status': 'joined' if self.joined else 'ready',
        }


def build_pipeline_descriptor(settings: Settings) -> PipelineDescriptor:
    return PipelineDescriptor(
        agent_name=settings.agent_name,
        transport=settings.transport,
        llm_model=settings.ollama_model,
        stt_provider=settings.stt_provider,
        tts_provider=settings.tts_provider,
    )
