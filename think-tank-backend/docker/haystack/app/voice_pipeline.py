from __future__ import annotations

import base64
import hashlib
import io
import os
import re
import shutil
import subprocess
import tempfile
import wave
from typing import Any

from .settings import Settings


class VoicePipeline:
    _PARAGRAPH_BREAK = '[[paragraph-break]]'

    def __init__(self, settings: Settings) -> None:
        self.settings = settings

    def capabilities(self) -> dict[str, Any]:
        return {
            'voice': {
                'available': self.settings.voice_enabled,
                'mode': 'pipeline',
            },
            'speech_to_text': {
                'available': self.can_transcribe(),
                'provider': self.settings.voice_stt_provider or 'none',
                'language': self.settings.voice_stt_language,
                'max_upload_mb': self.settings.voice_stt_max_upload_mb,
            },
            'text_to_speech': {
                'available': self.can_synthesize(),
                'provider': self.settings.voice_tts_provider or 'none',
                'voice': self.settings.voice_tts_voice,
                'streaming': False,
            },
        }

    def can_transcribe(self) -> bool:
        return (
            self.settings.voice_enabled
            and self.settings.voice_stt_enabled
            and self.settings.voice_stt_provider == 'whisper.cpp'
            and self._is_executable(self.settings.voice_stt_binary)
            and self._is_file(self.settings.voice_stt_model)
        )

    def can_synthesize(self) -> bool:
        return (
            self.settings.voice_enabled
            and self.settings.voice_tts_enabled
            and self.settings.voice_tts_provider == 'piper'
            and self._is_executable(self.settings.voice_tts_binary)
            and self._is_file(self._resolve_tts_model(None))
        )

    def transcribe(self, audio_path: str, language: str | None = None) -> dict[str, Any]:
        if not self.can_transcribe():
            raise RuntimeError('La transcription vocale locale n’est pas encore configurée.')

        with tempfile.TemporaryDirectory(prefix='voice-stt-') as directory:
            normalized_audio_path = self._normalize_audio_for_transcription(audio_path, directory)
            output_base = os.path.join(directory, 'transcript')
            normalized_language = (language or self.settings.voice_stt_language or 'fr').split('-')[0]
            process = subprocess.run(
                [
                    self.settings.voice_stt_binary,
                    '-m',
                    self.settings.voice_stt_model,
                    '-f',
                    normalized_audio_path,
                    '-l',
                    normalized_language,
                    '-otxt',
                    '-of',
                    output_base,
                ],
                env=self._build_runtime_env(self.settings.voice_stt_binary),
                capture_output=True,
                text=True,
                timeout=120,
                check=False,
            )

            if process.returncode != 0:
                raise RuntimeError((process.stderr or process.stdout or 'Le pipeline STT a échoué.').strip())

            transcript_path = output_base + '.txt'
            transcript = ''
            if os.path.isfile(transcript_path):
                transcript = open(transcript_path, 'r', encoding='utf-8').read().strip()

        return {
            'transcript': transcript,
            'language': normalized_language,
            'duration_ms': None,
            'provider': self.settings.voice_stt_provider,
        }

    def synthesize(self, text: str, voice: str | None = None) -> dict[str, Any]:
        if not self.can_synthesize():
            raise RuntimeError('La synthèse vocale locale n’est pas encore configurée.')

        selected_voice = (voice or self.settings.voice_tts_voice).strip() or self.settings.voice_tts_voice
        model_path = self._resolve_tts_model(selected_voice)
        normalized_text = self._normalize_text_for_synthesis(text)
        chunks = self._split_synthesis_chunks(normalized_text)

        with tempfile.TemporaryDirectory(prefix='voice-tts-') as directory:
            chunk_audio: list[tuple[bytes, int]] = []
            runtime_env = self._build_runtime_env(self.settings.voice_tts_binary)

            for index, chunk in enumerate(chunks):
                output_path = os.path.join(directory, f'speech-{index}.wav')
                process = subprocess.run(
                    [
                        self.settings.voice_tts_binary,
                        '--model',
                        model_path,
                        '--output_file',
                        output_path,
                    ],
                    input=chunk['text'],
                    env=runtime_env,
                    capture_output=True,
                    text=True,
                    timeout=120,
                    check=False,
                )

                if process.returncode != 0:
                    raise RuntimeError((process.stderr or process.stdout or 'Le pipeline TTS a échoué.').strip())

                if not os.path.isfile(output_path):
                    raise RuntimeError('Aucun fichier audio n’a été généré.')

                chunk_audio.append((open(output_path, 'rb').read(), chunk['pause_ms']))

            merged_audio = self._merge_wav_chunks(chunk_audio)
            audio_base64 = base64.b64encode(merged_audio).decode('ascii')

        return {
            'audio_base64': audio_base64,
            'content_type': 'audio/wav',
            'provider': self.settings.voice_tts_provider,
            'voice': selected_voice,
            'text': self._serialize_synthesis_text(normalized_text),
        }

    def _is_executable(self, path: str) -> bool:
        return path != '' and (os.path.isfile(path) and os.access(path, os.X_OK) or shutil.which(path) is not None)

    def _is_file(self, path: str) -> bool:
        return path != '' and os.path.isfile(path)

    def _resolve_tts_model(self, voice: str | None) -> str:
        selected_voice = (voice or self.settings.voice_tts_voice).strip()
        if selected_voice in self.settings.voice_tts_models:
            return self.settings.voice_tts_models[selected_voice]

        if selected_voice == '' and self.settings.voice_tts_model != '':
            return self.settings.voice_tts_model

        available_voices = ', '.join(sorted(self.settings.voice_tts_models))
        raise RuntimeError(
            f"Voix TTS inconnue [{selected_voice}]."
            + (f" Voix disponibles: {available_voices}." if available_voices != '' else '')
        )

    def _normalize_text_for_synthesis(self, text: str) -> str:
        normalized = text.strip()
        if normalized == '':
            raise RuntimeError('Aucun texte à synthétiser.')

        normalized = normalized.replace('\r\n', '\n').replace('\r', '\n')
        normalized = re.sub(r'\A```(?:markdown|md|text)?\s*', '', normalized, flags=re.IGNORECASE)
        normalized = re.sub(r'\s*```\Z', '', normalized)
        normalized = re.sub(r'`([^`]+)`', r'\1', normalized)
        normalized = re.sub(r'(?<!\*)\*{3}([^*]+)\*{3}(?!\*)', r'\1', normalized)
        normalized = re.sub(r'(?<!\*)\*\*([^*]+)\*\*(?!\*)', r'\1', normalized)
        normalized = re.sub(r'(?<!\*)\*([^*]+)\*(?!\*)', r'\1', normalized)
        normalized = re.sub(r'(?<!_)_([^_]+)_(?!_)', r'\1', normalized)
        normalized = re.sub(r'\[([^\]]+)\]\([^)]+\)', r'\1', normalized)
        normalized = re.sub(r'(?m)^#{1,6}\s*', '', normalized)
        normalized = re.sub(r'https?://\S+', '', normalized)
        lines: list[tuple[bool, str]] = []
        for raw_line in normalized.split('\n'):
            stripped = raw_line.strip()
            if stripped == '':
                lines.append((False, self._PARAGRAPH_BREAK))
                continue

            is_bullet = re.match(r'^\s*(?:[-*+•]|\d+[.)])\s+', raw_line) is not None
            line = re.sub(r'^\s*[-*+•]+\s*', '', stripped)
            line = re.sub(r'^\s*\d+[.)]\s*', '', line)
            line = re.sub(r'^(?:Lien|Liens|Source|Sources)\s*:\s*', '', line, flags=re.IGNORECASE)
            line = re.sub(r'^(?:Lien|Liens|Source|Sources)\s*$', '', line, flags=re.IGNORECASE)
            line = re.sub(r'[|]+', ', ', line)
            line = re.sub(r'[*#_=~`]+', ' ', line)
            line = re.sub(r'\s*[()]\s*', ', ', line)
            line = re.sub(r'\s+[–—-]\s+', ', ', line)
            line = re.sub(r'\.{2,}', '.', line)
            line = re.sub(r'[!?]{2,}', '!', line)
            line = re.sub(r'\s*:\s*', ' : ', line)
            line = re.sub(r'\s*;\s*', ' ; ', line)
            line = re.sub(r'\s*,\s*', ', ', line)
            line = re.sub(r'\s+', ' ', line).strip()
            line = re.sub(r'\s+([.!?])', r'\1', line)
            line = re.sub(r'([.!?]){2,}', r'\1', line)
            line = line.strip()

            if line != '':
                lines.append((is_bullet, line))

        segments: list[str] = []
        for is_bullet, line in lines:
            if line == self._PARAGRAPH_BREAK:
                if segments and segments[-1] != self._PARAGRAPH_BREAK:
                    segments.append(line)
                continue

            spoken = self._oralize_for_speech(line)
            if spoken == '':
                continue

            if is_bullet:
                spoken = re.sub(r'^[,;:\s-]+', '', spoken).strip()

            segments.append(spoken)

        while segments and segments[0] == self._PARAGRAPH_BREAK:
            segments.pop(0)
        while segments and segments[-1] == self._PARAGRAPH_BREAK:
            segments.pop()

        normalized = '\n'.join(segments).strip()

        if normalized == '':
            raise RuntimeError('Aucun texte exploitable à synthétiser.')

        return normalized

    def _split_synthesis_chunks(self, text: str) -> list[dict[str, Any]]:
        chunks: list[dict[str, Any]] = []
        paragraph_break_pending = False

        for raw_line in text.split('\n'):
            line = raw_line.strip()
            if line == '':
                continue
            if line == self._PARAGRAPH_BREAK:
                if chunks:
                    paragraph_break_pending = True
                continue

            cursor = 0
            for match in re.finditer(r'[^.!?:;]+[.!?:;]?', line):
                segment = match.group(0).strip()
                cursor = match.end()
                if segment == '':
                    continue
                pause_ms = self._pause_for_segment(segment)
                if paragraph_break_pending:
                    pause_ms = max(pause_ms, self._pause_for_paragraph(segment))
                    paragraph_break_pending = False
                chunks.append({
                    'text': segment,
                    'pause_ms': pause_ms,
                })

            tail = line[cursor:].strip()
            if tail != '':
                pause_ms = self._pause_for_segment(tail)
                if paragraph_break_pending:
                    pause_ms = max(pause_ms, self._pause_for_paragraph(tail))
                    paragraph_break_pending = False
                chunks.append({
                    'text': tail,
                    'pause_ms': pause_ms,
                })

        if chunks == []:
            raise RuntimeError('Aucun texte exploitable à synthétiser.')

        return chunks

    def _pause_for_segment(self, text: str) -> int:
        stripped = text.rstrip()
        if stripped.endswith(':'):
            return self._humanized_pause(text, 760, 120)
        if stripped.endswith(';'):
            return self._humanized_pause(text, 620, 100)
        if stripped.endswith(('.', '!', '?')):
            return self._humanized_pause(text, 980, 150)
        if stripped.endswith(','):
            return self._humanized_pause(text, 360, 60)
        return self._humanized_pause(text, 420, 80)

    def _pause_for_paragraph(self, text: str) -> int:
        return self._humanized_pause(f'paragraph::{text}', 1320, 180)

    def _humanized_pause(self, text: str, base_ms: int, variance_ms: int) -> int:
        digest = hashlib.sha1(text.encode('utf-8')).digest()
        offset = int.from_bytes(digest[:2], 'big') % (variance_ms * 2 + 1)
        return max(0, base_ms - variance_ms + offset)

    def _merge_wav_chunks(self, chunks: list[tuple[bytes, int]]) -> bytes:
        if chunks == []:
            raise RuntimeError('Aucun audio n’a été généré.')

        with wave.open(io.BytesIO(chunks[0][0]), 'rb') as reference:
            nchannels = reference.getnchannels()
            sampwidth = reference.getsampwidth()
            framerate = reference.getframerate()
            comptype = reference.getcomptype()
            compname = reference.getcompname()

        output_buffer = io.BytesIO()
        with wave.open(output_buffer, 'wb') as merged:
            merged.setnchannels(nchannels)
            merged.setsampwidth(sampwidth)
            merged.setframerate(framerate)
            merged.setcomptype(comptype, compname)

            for index, (audio_bytes, pause_ms) in enumerate(chunks):
                with wave.open(io.BytesIO(audio_bytes), 'rb') as chunk_wave:
                    if (
                        chunk_wave.getnchannels() != nchannels
                        or chunk_wave.getsampwidth() != sampwidth
                        or chunk_wave.getframerate() != framerate
                    ):
                        raise RuntimeError('Les segments audio générés ne sont pas compatibles entre eux.')

                    merged.writeframes(chunk_wave.readframes(chunk_wave.getnframes()))

                if index < len(chunks) - 1 and pause_ms > 0:
                    silence_frames = int(framerate * (pause_ms / 1000))
                    merged.writeframes(b'\x00' * silence_frames * nchannels * sampwidth)

        return output_buffer.getvalue()

    def _serialize_synthesis_text(self, text: str) -> str:
        return text.replace(self._PARAGRAPH_BREAK, '').replace('\n\n\n', '\n\n').strip()

    def _oralize_for_speech(self, text: str) -> str:
        spoken = text.strip()
        if spoken == '':
            return ''

        spoken = re.sub(r'\betc\.?\b', 'et ainsi de suite', spoken, flags=re.IGNORECASE)
        spoken = re.sub(r'\bN[.]?B[.]?\b', 'note bien', spoken, flags=re.IGNORECASE)
        spoken = re.sub(r'\bi[.]e[.]?\b', "c'est-à-dire", spoken, flags=re.IGNORECASE)
        spoken = re.sub(r'\be[.]g[.]?\b', 'par exemple', spoken, flags=re.IGNORECASE)
        spoken = re.sub(r'\s*,\s*,+', ', ', spoken)
        spoken = re.sub(r'\s+', ' ', spoken).strip()

        return spoken


    def _build_runtime_env(self, binary_path: str) -> dict[str, str]:
        env = os.environ.copy()
        library_dirs: list[str] = []

        binary_dir = os.path.dirname(binary_path)
        if binary_dir:
            library_dirs.append(os.path.normpath(os.path.join(binary_dir, '..', 'lib')))

        configured_library_path = self.settings.voice_runtime_library_path
        if configured_library_path:
            library_dirs.extend(path for path in configured_library_path.split(':') if path.strip())

        existing = env.get('LD_LIBRARY_PATH', '')
        if existing:
            library_dirs.extend(path for path in existing.split(':') if path.strip())

        unique_dirs: list[str] = []
        for directory in library_dirs:
            if directory and directory not in unique_dirs:
                unique_dirs.append(directory)

        env['LD_LIBRARY_PATH'] = ':'.join(unique_dirs)
        return env

    def _normalize_audio_for_transcription(self, source_path: str, directory: str) -> str:
        normalized_path = os.path.join(directory, 'normalized.wav')
        process = subprocess.run(
            [
                'ffmpeg',
                '-y',
                '-i',
                source_path,
                '-ar',
                '16000',
                '-ac',
                '1',
                '-c:a',
                'pcm_s16le',
                normalized_path,
            ],
            capture_output=True,
            text=True,
            timeout=120,
            check=False,
        )

        if process.returncode != 0 or not os.path.isfile(normalized_path):
            raise RuntimeError((process.stderr or process.stdout or 'La normalisation audio a échoué.').strip())

        return normalized_path
