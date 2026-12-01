from __future__ import annotations

from typing import Any

from haystack.dataclasses import ChatMessage
from haystack_integrations.components.generators.ollama import OllamaChatGenerator

from .schemas import MessagePayload
from .settings import Settings


class OllamaGateway:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings

    @property
    def model(self) -> str:
        return self.settings.ollama_model

    def generate_reply(
        self,
        messages: list[MessagePayload],
        system: str | None,
        max_tokens: int,
        streaming_callback: Any | None = None,
        generation_kwargs: dict[str, Any] | None = None,
    ) -> Any:
        kwargs = {
            'num_predict': max_tokens,
            'temperature': 0.2,
        }
        if generation_kwargs:
            kwargs.update(generation_kwargs)

        generator = OllamaChatGenerator(
            model=self.settings.ollama_model,
            url=self.settings.ollama_url,
            generation_kwargs=kwargs,
            streaming_callback=streaming_callback,
        )

        response = generator.run(messages=self.to_chat_messages(messages, system))
        replies = response.get('replies', [])
        if replies == []:
            raise RuntimeError('Réponse Ollama vide')

        return replies[0]

    def to_chat_messages(self, messages: list[MessagePayload], system: str | None) -> list[ChatMessage]:
        chat_messages: list[ChatMessage] = []
        if system and system.strip() != '':
            chat_messages.append(ChatMessage.from_system(system.strip()))

        for message in messages:
            content = message.content.strip()
            if content == '':
                continue
            if message.role == 'assistant':
                chat_messages.append(ChatMessage.from_assistant(content))
            elif message.role == 'system':
                chat_messages.append(ChatMessage.from_system(content))
            else:
                chat_messages.append(ChatMessage.from_user(content))

        return chat_messages

    def reply_text(self, reply: Any) -> str:
        text = getattr(reply, 'text', None)
        if isinstance(text, str) and text.strip() != '':
            return text.strip()

        blocks = getattr(reply, '_content', None) or getattr(reply, 'content', None) or []
        parts: list[str] = []
        for block in blocks:
            candidate = getattr(block, 'text', None)
            if isinstance(candidate, str) and candidate.strip() != '':
                parts.append(candidate.strip())

        return '\n'.join(parts).strip()

    def reply_usage(self, reply: Any) -> dict[str, Any]:
        meta = getattr(reply, 'meta', None) or getattr(reply, '_meta', None) or {}
        return meta if isinstance(meta, dict) else {}

    def streaming_text(self, chunk: Any) -> str:
        content = getattr(chunk, 'content', None)
        if isinstance(content, str):
            return content
        if isinstance(chunk, str):
            return chunk
        return ''

    def build_response(self, text: str, sources: list[dict[str, Any]], usage: dict[str, Any], web_search_used: bool) -> dict[str, Any]:
        return {
            'text': text.strip(),
            'assistant_content': [{'type': 'text', 'text': text.strip()}],
            'sources': sources,
            'usage': usage,
            'web_search_used': web_search_used,
            'model': self.settings.ollama_model,
        }
