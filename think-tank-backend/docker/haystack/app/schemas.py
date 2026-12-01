from __future__ import annotations

from pydantic import BaseModel, Field


class MessagePayload(BaseModel):
    role: str
    content: str


class WebSearchPayload(BaseModel):
    enabled: bool = False
    allowed_domains: list[str] = Field(default_factory=list)
    max_results: int = 5
    verification_required: bool = False


class ChatPayload(BaseModel):
    messages: list[MessagePayload]
    system: str | None = None
    max_tokens: int = 1024
    web_search: WebSearchPayload = Field(default_factory=WebSearchPayload)


class SearchDecision(BaseModel):
    action: str = 'answer'
    query: str = ''
    reason: str = ''


class SearchResult(BaseModel):
    title: str
    url: str
    snippet: str = ''
    engine: str = ''


class SourceRecord(BaseModel):
    title: str
    url: str
    snippet: str = ''
    engine: str = ''
    passages: list[str] = Field(default_factory=list)


class VoiceSynthesisPayload(BaseModel):
    text: str
    voice: str = 'default'
