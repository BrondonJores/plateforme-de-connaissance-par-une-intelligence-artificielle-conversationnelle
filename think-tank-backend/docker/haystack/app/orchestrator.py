from __future__ import annotations

import json
import queue
import re
import threading
from typing import Any

from .ollama_gateway import OllamaGateway
from .schemas import ChatPayload, MessagePayload, SearchDecision
from .settings import Settings
from .web_pipeline import WebSearchPipeline


class ChatOrchestrator:
    def __init__(self, settings: Settings, gateway: OllamaGateway, web_pipeline: WebSearchPipeline) -> None:
        self.settings = settings
        self.gateway = gateway
        self.web_pipeline = web_pipeline

    def health(self) -> dict[str, Any]:
        ready = self.web_pipeline.is_ready()
        return {
            'status': 'ok',
            'chat': {
                'available': True,
                'model': self.gateway.model,
            },
            'web_search': {
                'provider': 'haystack+searxng',
                'configured': self.settings.web_search_enabled and self.settings.searxng_url != '',
                'ready': ready,
                'available': ready,
            },
        }

    def chat(self, payload: ChatPayload) -> dict[str, Any]:
        if payload.web_search.enabled and self.web_pipeline.is_ready():
            decision = self.decide(payload)
            if decision.action == 'search':
                return self.answer_with_search(payload, decision)

        return self.answer_direct(payload)

    def stream_chat(self, payload: ChatPayload):
        if payload.web_search.enabled and self.web_pipeline.is_ready():
            decision = self.decide(payload)
            if decision.action == 'search':
                return self.stream_with_search(payload, decision)

        return self.stream_direct(payload)

    def answer_direct(self, payload: ChatPayload) -> dict[str, Any]:
        reply = self.gateway.generate_reply(payload.messages, payload.system, payload.max_tokens)
        text = self.gateway.reply_text(reply)
        return self.gateway.build_response(text, [], self.gateway.reply_usage(reply), False)

    def answer_with_search(self, payload: ChatPayload, decision: SearchDecision) -> dict[str, Any]:
        query = decision.query or self.latest_user_message(payload.messages)
        sources = self.web_pipeline.collect_sources(query, payload.web_search)
        if sources == []:
            return self.gateway.build_response(
                'Je n’ai pas pu récupérer assez de contenu web fiable pour répondre proprement à cette demande.',
                [],
                {},
                False,
            )

        grounded_system = self.web_pipeline.build_grounded_system(payload.system, sources)
        reply = self.gateway.generate_reply(payload.messages, grounded_system, payload.max_tokens)
        text = self.gateway.reply_text(reply)
        if payload.web_search.verification_required and not self.verify_grounded_answer(query, text, sources):
            text = 'Je ne peux pas confirmer cette information de façon suffisamment fiable à partir des sources récupérées.'
        return self.gateway.build_response(text, sources, self.gateway.reply_usage(reply), True)

    def stream_direct(self, payload: ChatPayload):
        return self.stream_response(
            payload.messages,
            payload.system,
            payload.max_tokens,
            self.latest_user_message(payload.messages),
            [],
            False,
            False,
        )

    def stream_with_search(self, payload: ChatPayload, decision: SearchDecision):
        query = decision.query or self.latest_user_message(payload.messages)
        sources = self.web_pipeline.collect_sources(query, payload.web_search)
        if sources == []:
            return self.stream_static_response(
                'Je n’ai pas pu récupérer assez de contenu web fiable pour répondre proprement à cette demande.',
                [],
                False,
            )

        grounded_system = self.web_pipeline.build_grounded_system(payload.system, sources)
        return self.stream_response(
            payload.messages,
            grounded_system,
            payload.max_tokens,
            query,
            sources,
            True,
            payload.web_search.verification_required,
        )

    def stream_static_response(self, text: str, sources: list[dict[str, Any]], web_search_used: bool):
        def iterator():
            yield json.dumps({'type': 'chunk', 'text': text}, ensure_ascii=False) + '\n'
            yield json.dumps({'type': 'done', 'result': self.gateway.build_response(text, sources, {}, web_search_used)}, ensure_ascii=False) + '\n'

        return iterator()

    def stream_response(
        self,
        messages: list[MessagePayload],
        system: str | None,
        max_tokens: int,
        query: str,
        sources: list[dict[str, Any]],
        web_search_used: bool,
        verification_required: bool,
    ):
        text_parts: list[str] = []
        items: queue.Queue[dict[str, Any] | object] = queue.Queue()
        sentinel = object()
        result: dict[str, Any] = {}
        failure: dict[str, str] = {}

        def on_chunk(chunk: Any) -> None:
            text = self.gateway.streaming_text(chunk)
            if text == '':
                return
            text_parts.append(text)
            items.put({'type': 'chunk', 'text': text})

        def run_generation() -> None:
            try:
                reply = self.gateway.generate_reply(messages, system, max_tokens, on_chunk)
                text = self.gateway.reply_text(reply).strip() or ''.join(text_parts).strip()
                if web_search_used and verification_required and not self.verify_grounded_answer(
                    query,
                    text,
                    sources,
                ):
                    text = 'Je ne peux pas confirmer cette information de façon suffisamment fiable à partir des sources récupérées.'
                result['payload'] = self.gateway.build_response(text, sources, self.gateway.reply_usage(reply), web_search_used)
            except Exception as exception:
                failure['message'] = str(exception)
            finally:
                items.put(sentinel)

        threading.Thread(target=run_generation, daemon=True).start()

        def iterator():
            while True:
                item = items.get()
                if item is sentinel:
                    break
                yield json.dumps(item, ensure_ascii=False) + '\n'

            if 'message' in failure:
                yield json.dumps({'type': 'error', 'message': 'Le sidecar Haystack est indisponible.'}, ensure_ascii=False) + '\n'
                return

            yield json.dumps({'type': 'done', 'result': result['payload']}, ensure_ascii=False) + '\n'

        return iterator()

    def verify_grounded_answer(self, query: str, answer: str, sources: list[dict[str, Any]]) -> bool:
        if answer.strip() == '' or sources == []:
            return False

        schema = {
            'type': 'object',
            'properties': {
                'supported': {'type': 'boolean'},
                'reason': {'type': 'string'},
            },
            'required': ['supported', 'reason'],
        }

        source_blocks = []
        for index, source in enumerate(sources[:3], start=1):
            passages = '\n'.join(f'- {passage}' for passage in source.get('passages', [])[:3])
            source_blocks.append(
                f"[Source {index}] {source.get('title', '')}\n"
                f"URL: {source.get('url', '')}\n"
                f"Passages:\n{passages}"
            )

        verification_messages = [
            MessagePayload(
                role='user',
                content=(
                    'Vérifie si la réponse est directement soutenue par les sources.\n'
                    'Sois strict: si la preuve n’est pas explicite, réponds supported=false.\n\n'
                    f'Demande: {query}\n'
                    f'Réponse proposée: {answer}\n\n'
                    'Sources:\n'
                    + '\n\n'.join(source_blocks)
                ),
            ),
        ]

        try:
            if self.is_public_office_query(query) and not self.answer_name_is_in_sources(answer, sources):
                return False

            reply = self.gateway.generate_reply(
                verification_messages,
                'Réponds uniquement en JSON valide. N’infère rien au-delà des sources.',
                120,
                generation_kwargs={'temperature': 0, 'format': schema},
            )
            raw = self.gateway.reply_text(reply)
            decoded = json.loads(raw)
        except Exception:
            return False

        return bool(decoded.get('supported', False))

    def answer_name_is_in_sources(self, answer: str, sources: list[dict[str, Any]]) -> bool:
        names = re.findall(r'\b[A-ZÀ-ÖØ-Ý][a-zà-öø-ÿ-]+\s+[A-ZÀ-ÖØ-Ý][a-zà-öø-ÿ-]+\b', answer)
        if names == []:
            return False

        source_text = '\n'.join(
            part
            for source in sources
            for part in [
                str(source.get('title', '')),
                str(source.get('snippet', '')),
                '\n'.join(str(passage) for passage in source.get('passages', [])),
            ]
            if part != ''
        ).lower()

        return any(name.lower() in source_text for name in names)

    def is_public_office_query(self, query: str) -> bool:
        normalized = query.lower()
        return any(
            token in normalized
            for token in [
                'président',
                'president',
                'premier ministre',
                'prime minister',
                'roi',
                'king',
                'reine',
                'queen',
                'chef d\'état',
                'chef d\'etat',
                'head of state',
                'ceo',
                'pdg',
                'ministre',
                'gouverneur',
                'governor',
                'maire',
                'mayor',
            ]
        )

    def decide(self, payload: ChatPayload) -> SearchDecision:
        schema = {
            'type': 'object',
            'properties': {
                'action': {'type': 'string', 'enum': ['answer', 'search']},
                'query': {'type': 'string'},
                'reason': {'type': 'string'},
            },
            'required': ['action', 'query', 'reason'],
        }

        routing_system = (
            'Tu es un routeur de recherche web. '
            'Réponds uniquement en JSON valide. '
            'Choisis action="search" quand la question demande une information récente, vérifiable, précise, '
            'ou quand l’entité semble obscure, ambiguë, mal orthographiée ou inconnue. '
            'Choisis action="answer" pour les connaissances générales stables, les questions sur toi, '
            'ou les demandes que le modèle peut traiter sans web. '
            'Le champ query doit contenir la meilleure requête web reformulée à partir de toute la conversation.'
        )

        messages = [MessagePayload(role='system', content=routing_system), *payload.messages]
        reply = self.gateway.generate_reply(messages, None, 160, generation_kwargs={'temperature': 0, 'format': schema})
        raw = self.gateway.reply_text(reply)

        try:
            decoded = json.loads(raw)
        except json.JSONDecodeError:
            decoded = {
                'action': 'search' if payload.web_search.enabled else 'answer',
                'query': self.latest_user_message(payload.messages),
                'reason': 'Fallback JSON invalide',
            }

        action = str(decoded.get('action', 'answer')).strip().lower()
        if action not in {'answer', 'search'}:
            action = 'answer'

        return SearchDecision(
            action=action,
            query=str(decoded.get('query', self.latest_user_message(payload.messages))).strip(),
            reason=str(decoded.get('reason', '')).strip(),
        )

    def latest_user_message(self, messages: list[MessagePayload]) -> str:
        for message in reversed(messages):
            if message.role == 'user' and message.content.strip() != '':
                return message.content.strip()
        return ''
