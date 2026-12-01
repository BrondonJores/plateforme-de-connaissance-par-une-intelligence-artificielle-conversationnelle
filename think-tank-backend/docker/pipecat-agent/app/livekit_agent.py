from __future__ import annotations

import asyncio
import base64
import contextlib
import hashlib
import hmac
import json
import logging
import time
import uuid
from dataclasses import dataclass, field
from typing import Any, Awaitable, Callable

import httpx
from livekit import rtc

from .settings import Settings

LOGGER = logging.getLogger(__name__)

TOPIC_USER_TRANSCRIPT = 'assistant.user_transcript'
TOPIC_INTERRUPT = 'assistant.interrupt'
TOPIC_REPLY_DELTA = 'assistant.reply.delta'
TOPIC_REPLY_SEGMENT = 'assistant.reply.segment'
TOPIC_REPLY_DONE = 'assistant.reply.done'
TOPIC_STATUS = 'assistant.status'
TOPIC_ERROR = 'assistant.error'


def _encode_payload(payload: dict[str, Any]) -> bytes:
    return json.dumps(payload, ensure_ascii=False).encode('utf-8')


def _base64_url_encode(value: bytes) -> str:
    return base64.urlsafe_b64encode(value).decode('ascii').rstrip('=')


def _encode_jwt(payload: dict[str, Any], secret: str) -> str:
    header = {
        'alg': 'HS256',
        'typ': 'JWT',
    }

    segments = [
        _base64_url_encode(json.dumps(header, ensure_ascii=False, separators=(',', ':')).encode('utf-8')),
        _base64_url_encode(json.dumps(payload, ensure_ascii=False, separators=(',', ':')).encode('utf-8')),
    ]
    signing_input = '.'.join(segments).encode('utf-8')
    signature = hmac.new(secret.encode('utf-8'), signing_input, hashlib.sha256).digest()
    segments.append(_base64_url_encode(signature))

    return '.'.join(segments)


def _find_boundary_index(text: str) -> int:
    for marker in ['. ', '! ', '? ', '; ', ': ', ".\n", "!\n", "?\n", ";\n", ":\n"]:
        index = text.find(marker)
        if index >= 0:
            return index + 1

    for marker in ['.', '!', '?', ';', ':']:
        if text.endswith(marker):
            return len(text)

    return -1


def _extract_speakable_segments(buffer: str, force_flush: bool = False) -> tuple[list[str], str]:
    segments: list[str] = []
    remaining = str(buffer or '')

    while True:
        boundary_index = _find_boundary_index(remaining)
        if boundary_index < 0:
            break

        segment = remaining[:boundary_index].strip()
        if segment != '':
            segments.append(segment)
        remaining = remaining[boundary_index:].lstrip()

    if force_flush:
        trailing = remaining.strip()
        if trailing != '':
            segments.append(trailing)
            remaining = ''

    return segments, remaining


@dataclass
class RoomConversation:
    room_name: str
    assistant_context: dict[str, Any] | None
    seed_message: str | None
    search_web: bool
    search_max_results: int | None
    settings: Settings
    on_stopped: Callable[[str], Awaitable[None]] | None = None
    room: rtc.Room = field(default_factory=rtc.Room)
    history: list[dict[str, str]] = field(default_factory=list)
    response_task: asyncio.Task[None] | None = None
    stopped: bool = False

    async def connect(self) -> None:
        token = self._create_token()

        @self.room.on('data_received')
        def _on_data_received(packet: rtc.DataPacket) -> None:
            if self.stopped:
                return

            asyncio.create_task(self._handle_data(packet))

        @self.room.on('participant_disconnected')
        def _on_participant_disconnected(_participant: rtc.RemoteParticipant) -> None:
            if self.stopped:
                return

            if len(self.room.remote_participants) == 0:
                asyncio.create_task(self.stop())

        @self.room.on('disconnected')
        def _on_disconnected(_reason: Any) -> None:
            self.stopped = True

        await self.room.connect(self.settings.livekit_ws_url, token)
        LOGGER.info('pipecat room connected', extra={'room': self.room_name})
        await self.publish_status('Nora est connectée en live.')

    async def stop(self) -> None:
        if self.stopped:
            return

        self.stopped = True

        if self.response_task is not None:
            self.response_task.cancel()
            with contextlib.suppress(asyncio.CancelledError):
                await self.response_task
            self.response_task = None

        await self.room.disconnect()
        if self.on_stopped is not None:
            await self.on_stopped(self.room_name)

    async def _handle_data(self, packet: rtc.DataPacket) -> None:
        participant = packet.participant
        topic = packet.topic

        LOGGER.warning(
            'pipecat data packet received',
            extra={
                'room': self.room_name,
                'topic': topic,
                'participant': participant.identity if participant is not None else None,
                'size': len(packet.data or b''),
            },
        )
        print(
            json.dumps(
                {
                    'event': 'pipecat_data_packet_received',
                    'room': self.room_name,
                    'topic': topic,
                    'participant': participant.identity if participant is not None else None,
                    'size': len(packet.data or b''),
                },
                ensure_ascii=False,
            ),
            flush=True,
        )

        if participant is not None and participant.identity == self.settings.livekit_agent_identity:
            return

        decoded = self._parse_payload(packet.data)
        if decoded is None:
            LOGGER.warning('pipecat payload decode failed', extra={'room': self.room_name, 'topic': topic})
            print(json.dumps({'event': 'pipecat_payload_decode_failed', 'room': self.room_name, 'topic': topic}, ensure_ascii=False), flush=True)
            return

        if topic == TOPIC_INTERRUPT:
            await self._interrupt_current_response()
            return

        if topic != TOPIC_USER_TRANSCRIPT:
            return

        transcript = str(decoded.get('transcript', '')).strip()
        if transcript == '':
            return

        LOGGER.info('pipecat transcript received', extra={'room': self.room_name, 'transcript': transcript})
        await self._start_response(transcript)

    async def _start_response(self, transcript: str) -> None:
        await self._interrupt_current_response()
        self.history.append({'role': 'user', 'content': transcript})
        self.response_task = asyncio.create_task(self._stream_reply(transcript))

    async def _stream_reply(self, transcript: str) -> None:
        request_id = f'pipecat-{uuid.uuid4()}'
        accumulated = ''
        segment_buffer = ''

        try:
            await self.publish_status('Nora réfléchit…')

            async with httpx.AsyncClient(timeout=self.settings.assistant_request_timeout) as client:
                async with client.stream(
                    'POST',
                    self._assistant_stream_url(),
                    headers={
                        'Accept': 'text/plain; charset=utf-8',
                        'Content-Type': 'application/json',
                    },
                    json={
                        'message': transcript,
                        'history': self.history[:-1],
                        'request_id': request_id,
                        'search_web': self.search_web,
                        'search_max_results': self.search_max_results,
                        'assistant_context': self.assistant_context,
                    },
                ) as response:
                    if response.status_code >= 400:
                        raise RuntimeError(await self._extract_error_message(response))

                    async for chunk in response.aiter_text():
                        if self.stopped:
                            return

                        if chunk == '':
                            continue

                        accumulated += chunk
                        segment_buffer += chunk
                        await self.publish_data(TOPIC_REPLY_DELTA, {
                            'delta': chunk,
                            'transcript': accumulated,
                            'request_id': request_id,
                        })

                        segments, segment_buffer = _extract_speakable_segments(segment_buffer)
                        for segment in segments:
                            await self.publish_data(TOPIC_REPLY_SEGMENT, {
                                'segment': segment,
                                'request_id': request_id,
                            })

            final_text = accumulated.strip()
            trailing_segments, _ = _extract_speakable_segments(segment_buffer, force_flush=True)
            for segment in trailing_segments:
                await self.publish_data(TOPIC_REPLY_SEGMENT, {
                    'segment': segment,
                    'request_id': request_id,
                })

            metadata = await self._fetch_metadata(request_id)

            if final_text != '':
                self.history.append({'role': 'assistant', 'content': final_text})

            await self.publish_data(TOPIC_REPLY_DONE, {
                'transcript': final_text,
                'request_id': request_id,
                'metadata': metadata,
            })
            await self.publish_status('Nora a terminé sa réponse.')
        except asyncio.CancelledError:
            await self.publish_status('Réponse interrompue.')
            raise
        except Exception as exception:  # noqa: BLE001
            LOGGER.exception('pipecat room error')
            await self.publish_data(TOPIC_ERROR, {
                'message': str(exception) or 'La réponse live a échoué.',
            })
        finally:
            self.response_task = None

    async def _interrupt_current_response(self) -> None:
        if self.response_task is None:
            return

        self.response_task.cancel()
        try:
            await self.response_task
        except asyncio.CancelledError:
            pass
        finally:
            self.response_task = None

    async def publish_status(self, message: str) -> None:
        await self.publish_data(TOPIC_STATUS, {'message': message})

    async def publish_data(self, topic: str, payload: dict[str, Any]) -> None:
        if self.stopped:
            return

        await self.room.local_participant.publish_data(
            _encode_payload(payload),
            reliable=True,
            topic=topic,
        )

    async def _fetch_metadata(self, request_id: str) -> dict[str, Any]:
        metadata_url = self._assistant_metadata_url(request_id)

        try:
            async with httpx.AsyncClient(timeout=10.0) as client:
                response = await client.get(metadata_url, headers={'Accept': 'application/json'})
                if response.status_code >= 400:
                    return {}

                payload = response.json()
                return payload if isinstance(payload, dict) else {}
        except Exception:  # noqa: BLE001
            return {}

    async def _extract_error_message(self, response: httpx.Response) -> str:
        content_type = response.headers.get('content-type', '')

        if 'application/json' in content_type:
            payload = response.json()
            if isinstance(payload, dict):
                message = payload.get('message')
                if isinstance(message, str) and message.strip() != '':
                    return message.strip()

        text = await response.aread()
        fallback = text.decode('utf-8', errors='ignore').strip()
        return fallback or 'La réponse assistant a échoué.'

    def _parse_payload(self, payload: bytes) -> dict[str, Any] | None:
        try:
            decoded = json.loads(payload.decode('utf-8'))
        except Exception:  # noqa: BLE001
            return None

        return decoded if isinstance(decoded, dict) else None

    def _assistant_stream_url(self) -> str:
        return f"{self.settings.assistant_api_url.rstrip('/')}{self.settings.assistant_stream_path}"

    def _assistant_metadata_url(self, request_id: str) -> str:
        path = self.settings.assistant_metadata_path_template.format(request_id=request_id)
        return f"{self.settings.assistant_api_url.rstrip('/')}{path}"

    def _create_token(self) -> str:
        metadata: dict[str, Any] = {
            'assistant_name': self.settings.agent_name,
            'provider': 'pipecat-local',
        }
        if self.assistant_context:
            metadata['assistant_context'] = self.assistant_context
        if self.seed_message:
            metadata['seed_message'] = self.seed_message

        issued_at = int(time.time())

        payload = {
            'iss': self.settings.livekit_api_key,
            'sub': self.settings.livekit_agent_identity,
            'nbf': issued_at,
            'iat': issued_at,
            'exp': issued_at + 3600,
            'metadata': json.dumps(metadata, ensure_ascii=False),
            'name': self.settings.livekit_agent_name,
            'video': {
                'room': self.room_name,
                'roomJoin': True,
                'canPublish': True,
                'canPublishData': True,
                'canSubscribe': True,
            },
        }

        return _encode_jwt(payload, self.settings.livekit_api_secret)


class LiveKitAgentManager:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self._sessions: dict[str, RoomConversation] = {}
        self._lock = asyncio.Lock()

    async def ensure_session(
        self,
        room_name: str,
        assistant_context: dict[str, Any] | None,
        seed_message: str | None,
        search_web: bool,
        search_max_results: int | None,
    ) -> dict[str, Any]:
        async with self._lock:
            if room_name in self._sessions and not self._sessions[room_name].stopped:
                return {
                    'status': 'already_joined',
                    'room': room_name,
                    'identity': self.settings.livekit_agent_identity,
                }

            session = RoomConversation(
                room_name=room_name,
                assistant_context=assistant_context,
                seed_message=seed_message,
                search_web=search_web,
                search_max_results=max(1, min(10, search_max_results)) if isinstance(search_max_results, int) and search_max_results > 0 else None,
                settings=self.settings,
                on_stopped=self._remove_session,
            )
            await session.connect()
            self._sessions[room_name] = session

            return {
                'status': 'joined',
                'room': room_name,
                'identity': self.settings.livekit_agent_identity,
            }

    async def _remove_session(self, room_name: str) -> None:
        async with self._lock:
            self._sessions.pop(room_name, None)
