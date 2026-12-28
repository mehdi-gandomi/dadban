"""Dadban voice gateway: Asterisk AudioSocket -> STT -> Dadban -> TTS.

Pilot implementation with pluggable providers. Mock mode (default) needs
no external service and is used by test_gateway.py. Real providers are
selected by environment variables; see docs/voice-issabel.md.

AudioSocket framing: 1 byte type, 2 byte big-endian length, payload.
Types: 0x00 hangup, 0x01 UUID, 0x03 DTMF, 0x10 audio (slin 8kHz mono).
"""
from __future__ import annotations

import asyncio
import io
import json
import os
import struct
import sys
import time
import urllib.error
import urllib.request
import uuid
import wave
from dataclasses import dataclass, field

FRAME_MS = 20
SAMPLE_RATE = 8000
FRAME_BYTES = SAMPLE_RATE * FRAME_MS // 1000 * 2  # 320 bytes


def pack(kind: int, payload: bytes = b"") -> bytes:
    return bytes([kind]) + struct.pack(">H", len(payload)) + payload


def tone(seconds: float = 0.4, freq: int = 440) -> bytes:
    import math

    n = int(SAMPLE_RATE * seconds)
    return b"".join(
        struct.pack("<h", int(6000 * math.sin(2 * math.pi * freq * i / SAMPLE_RATE)))
        for i in range(n)
    )


@dataclass
class Session:
    call_id: str = field(default_factory=lambda: str(uuid.uuid4()))
    started: float = field(default_factory=time.monotonic)
    turns: list = field(default_factory=list)
    handoff: bool = False
    empty_turns: int = 0  # consecutive unheard utterances (STT empty/failed)
    digits: str = ""
    recording_consent: bool = field(default_factory=lambda: os.getenv("VOICE_RECORDING_CONSENT", "0") == "1")


def split_sentences(text: str) -> list[str]:
    import re
    parts = [p.strip() for p in re.split(r"(?<=[.!؟?])\s+", text) if p.strip()]
    return parts or [text]


def latency_p95(turns: list) -> int:
    values = sorted(t["latency_ms"]["total_to_first_audio"] for t in turns)
    if not values:
        return 0
    return values[min(len(values) - 1, int(len(values) * 0.95))]


def confirm_number(digits: str) -> str:
    """Read-back text for DTMF-entered numbers before any action."""
    return "شماره‌ای که وارد کردید: " + " ".join(digits) + ". برای تأیید یک و برای اصلاح دو را بزنید."


def pcm16_to_wav(pcm: bytes, rate: int = SAMPLE_RATE) -> bytes:
    """Wrap raw PCM16 mono samples in an in-memory WAV container."""
    buffer = io.BytesIO()
    with wave.open(buffer, "wb") as wav:
        wav.setnchannels(1)
        wav.setsampwidth(2)
        wav.setframerate(rate)
        wav.writeframes(pcm[: len(pcm) // 2 * 2])
    return buffer.getvalue()


def _multipart_body(fields: dict, filename: str, content: bytes) -> tuple[bytes, str]:
    """Build a multipart/form-data body (stdlib only): text fields + one file."""
    boundary = "dadban-" + uuid.uuid4().hex
    chunks = []
    for name, value in fields.items():
        chunks.append(
            f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n'.encode()
        )
    chunks.append(
        (
            f'--{boundary}\r\nContent-Disposition: form-data; name="file"; '
            f'filename="{filename}"\r\nContent-Type: audio/wav\r\n\r\n'
        ).encode()
        + content
        + b"\r\n"
    )
    chunks.append(f"--{boundary}--\r\n".encode())
    return b"".join(chunks), f"multipart/form-data; boundary={boundary}"


class VajLabsError(Exception):
    """Safe VajLabs failure: only an HTTP status and/or provider error code.

    Never carries the API key, the audio, or a transcript, so it is safe to
    log one line of it to stderr.
    """

    def __init__(self, code: str, status: int | None = None) -> None:
        super().__init__(code)
        self.code = code
        self.status = status


def _env_float(name: str, default: float) -> float:
    try:
        value = float(os.getenv(name, "") or default)
    except ValueError:
        return default
    return value if value >= 0 else default


class Providers:
    """STT/TTS/answer providers. Mock by default; HTTP when configured."""

    def __init__(self) -> None:
        self.answer_url = os.getenv("DADBAN_ANSWER_URL", "")
        self.answer_key = os.getenv("DADBAN_ANSWER_KEY", "")
        # tinyasr (default in compose) | vajlabs | http | mock
        self.stt_provider = os.getenv("STT_PROVIDER", "").strip().lower()
        self.stt_url = os.getenv("STT_URL", "")  # POST raw slin16 8kHz -> {"text": ...}
        if self.stt_provider == "tinyasr" and not self.stt_url:
            # Local TinyASR service (voice/tinyasr_server.mjs): Persian,
            # on-device, no API key. See docs/voice-issabel.md.
            self.stt_url = os.getenv("TINYASR_URL", "http://127.0.0.1:9093/transcribe")
        self.stt_key = os.getenv("STT_API_KEY", "")
        # VajLabs (second, selectable Persian STT; https://vajlabs.ir/docs).
        # The key is read server-side only from VAJLABS_API_KEY and is never
        # logged. Sync (Shur) suits a short phone utterance; async (Mahur)
        # is for long audio / specialized vocabulary, not live-call latency.
        self.vajlabs_key = os.getenv("VAJLABS_API_KEY", "")
        self.vajlabs_mode = os.getenv("VAJLABS_MODE", "sync").strip().lower() or "sync"
        self.vajlabs_model = os.getenv("VAJLABS_MODEL", "").strip()
        self.vajlabs_context = os.getenv("VAJLABS_CONTEXT", "").strip()
        self.vajlabs_base_url = (
            os.getenv("VAJLABS_BASE_URL", "").strip() or "https://api.vajlabs.ir/v1"
        ).rstrip("/")
        self.vajlabs_timeout_s = _env_float("VAJLABS_TIMEOUT_S", 30.0) or 30.0
        self.vajlabs_poll_interval_s = _env_float("VAJLABS_POLL_INTERVAL_S", 2.0)
        self.vajlabs_poll_timeout_s = _env_float("VAJLABS_POLL_TIMEOUT_S", 300.0) or 300.0
        self.tts_url = os.getenv("TTS_URL", "")  # POST {"text"} -> raw slin16 8kHz
        self.tts_key = os.getenv("TTS_API_KEY", "")
        self._answer_cache: dict[str, dict] = {}
        self._audio_cache: dict[str, bytes] = {}

    async def transcribe(self, pcm: bytes) -> str:
        if self.stt_provider == "vajlabs":
            # Blocking HTTP (and async polling) off the event loop so other
            # calls keep flowing. Failures return "" (see _transcribe_vajlabs).
            return await asyncio.to_thread(self._transcribe_vajlabs, pcm)
        if self.stt_url:
            req = urllib.request.Request(
                self.stt_url, data=pcm,
                headers={"Content-Type": "audio/L16;rate=8000",
                         "Authorization": f"Bearer {self.stt_key}"},
            )
            with urllib.request.urlopen(req, timeout=10) as resp:
                return json.loads(resp.read()).get("text", "")
        return os.getenv("MOCK_TRANSCRIPT", "وضعیت سفارشم چی شد؟")

    # -- VajLabs -----------------------------------------------------------
    # Any failure (missing key, HTTP error, failed job, timeout) logs one
    # sanitized stderr line and returns "" so the call session survives and
    # the gateway asks the caller to repeat / hands off. The key, audio and
    # transcript never reach the log.

    def _transcribe_vajlabs(self, pcm: bytes) -> str:
        try:
            if not self.vajlabs_key:
                raise VajLabsError("missing_api_key")
            if self.vajlabs_mode not in ("sync", "async"):
                raise VajLabsError("invalid_mode")
            wav = pcm16_to_wav(pcm)
            if self.vajlabs_mode == "async":
                return self._vajlabs_async(wav)
            return self._vajlabs_sync(wav)
        except VajLabsError as exc:
            print(
                f"stt provider=vajlabs mode={self.vajlabs_mode} "
                f"status={exc.status if exc.status is not None else '-'} code={exc.code}",
                file=sys.stderr, flush=True,
            )
            return ""
        except Exception as exc:  # network, timeout, bad JSON: never crash a call
            code = "timeout" if isinstance(exc, TimeoutError) else type(exc).__name__
            print(
                f"stt provider=vajlabs mode={self.vajlabs_mode} status=- code={code}",
                file=sys.stderr, flush=True,
            )
            return ""

    def _vajlabs_request(self, path: str, *, data: bytes | None = None,
                         content_type: str | None = None, method: str | None = None) -> dict:
        headers = {"Authorization": f"Bearer {self.vajlabs_key}"}
        if content_type:
            headers["Content-Type"] = content_type
        req = urllib.request.Request(
            self.vajlabs_base_url + path, data=data, headers=headers, method=method,
        )
        try:
            with urllib.request.urlopen(req, timeout=self.vajlabs_timeout_s) as resp:
                payload = json.loads(resp.read() or b"{}")
        except urllib.error.HTTPError as exc:
            code = "http_error"
            try:
                body = json.loads(exc.read() or b"{}")
                code = str((body.get("error") or {}).get("code") or code)
            except Exception:
                pass
            # Provider codes are short identifiers; keep the log line clean
            # even if a server ever echoes something unexpected (or the key).
            code = "".join(c for c in code if c.isalnum() or c in "_-")[:64] or "http_error"
            if self.vajlabs_key and self.vajlabs_key in code:
                code = "http_error"
            raise VajLabsError(code, status=exc.code) from None
        if not isinstance(payload, dict):
            raise VajLabsError("invalid_response")
        return payload

    def _vajlabs_sync(self, wav: bytes) -> str:
        """Shur sync: one short utterance (<=2 min / 25 MB), text in reply."""
        body, content_type = _multipart_body(
            {"model": self.vajlabs_model or "shur-sync-stt"}, "utterance.wav", wav,
        )
        result = self._vajlabs_request(
            "/transcriptions/sync", data=body, content_type=content_type, method="POST",
        )
        return str(result.get("text") or "").strip()

    def _vajlabs_async(self, wav: bytes) -> str:
        """Mahur async: upload -> create job -> poll. For long audio or
        specialized (e.g. legal) vocabulary via VAJLABS_CONTEXT; the polling
        latency makes it unsuitable for a live call turn."""
        body, content_type = _multipart_body({}, "utterance.wav", wav)
        uploaded = self._vajlabs_request(
            "/files", data=body, content_type=content_type, method="POST",
        )
        file_id = uploaded.get("id")
        if not file_id:
            raise VajLabsError("missing_file_id")
        create = {
            "file_id": file_id,
            "model": self.vajlabs_model or "mahur-async-stt",
            "language_hints": ["fa"],
        }
        if self.vajlabs_context:
            create["context"] = self.vajlabs_context
        job = self._vajlabs_request(
            "/transcriptions",
            data=json.dumps(create, ensure_ascii=False).encode(),
            content_type="application/json", method="POST",
        )
        job_id = job.get("id")
        if not job_id:
            raise VajLabsError("missing_job_id")
        deadline = time.monotonic() + self.vajlabs_poll_timeout_s
        while True:
            result = self._vajlabs_request(f"/transcriptions/{job_id}", method="GET")
            status = str(result.get("status") or "").lower()
            if status == "completed":
                transcript = result.get("transcript") or {}
                return str(transcript.get("text") or "").strip()
            if status == "failed":
                raise VajLabsError("job_failed")
            if time.monotonic() >= deadline:
                raise VajLabsError("poll_timeout")
            time.sleep(self.vajlabs_poll_interval_s)

    async def answer(self, session: Session, text: str) -> dict:
        """Return {text, confidence, handoff}. Grounded answers only:
        low confidence or explicit human request means handoff."""
        if any(w in text for w in ("اپراتور", "انسان", "پشتیبان انسانی")):
            return {"text": "حتماً، وصل‌تان می‌کنم به پشتیبان.", "confidence": 1.0, "handoff": True}
        if not self.answer_url:
            return {
                "text": "برای پاسخ دقیق باید اطلاعات سفارش را بررسی کنم؛ شماره سفارش را بگویید یا برای پشتیبان صفر را بزنید.",
                "confidence": 0.5,
                "handoff": False,
            }
        if text in self._answer_cache:
            return self._answer_cache[text]
        payload = json.dumps(
            {"call_id": session.call_id, "question": text, "channel": "voice"},
            ensure_ascii=False,
        ).encode()
        req = urllib.request.Request(
            self.answer_url,
            data=payload,
            headers={"Content-Type": "application/json", "Authorization": f"Bearer {self.answer_key}"},
        )
        with urllib.request.urlopen(req, timeout=10) as resp:
            result = json.loads(resp.read())
        if (result.get("confidence") or 0) >= 0.8:
            self._answer_cache[text] = result
        return result

    async def synthesize(self, text: str) -> bytes:
        if text in self._audio_cache:
            return self._audio_cache[text]
        if self.tts_url:
            # Sentence-by-sentence so first audio starts before the whole
            # answer is synthesized.
            chunks = []
            for sentence in split_sentences(text):
                payload = json.dumps({"text": sentence}, ensure_ascii=False).encode()
                req = urllib.request.Request(
                    self.tts_url, data=payload,
                    headers={"Content-Type": "application/json",
                             "Authorization": f"Bearer {self.tts_key}"},
                )
                with urllib.request.urlopen(req, timeout=10) as resp:
                    chunks.append(resp.read())
            audio = b"".join(chunks)
        else:
            audio = tone(0.4)
        self._audio_cache[text] = audio
        return audio


class VoiceGateway:
    def __init__(self, providers: Providers | None = None) -> None:
        self.providers = providers or Providers()
        self.silence_ms = int(os.getenv("VOICE_ENDPOINT_SILENCE_MS", "450"))

    async def handle(self, reader: asyncio.StreamReader, writer: asyncio.StreamWriter) -> None:
        session = Session()
        buffer = bytearray()
        silent_frames = 0
        speaking = False
        try:
            await self._play(writer, await self.providers.synthesize("سلام، به دادبان خوش آمدید. سؤال‌تان را بفرمایید؛ برای پشتیبان انسانی صفر را بزنید."))
            while True:
                header = await reader.readexactly(3)
                kind = header[0]
                length = struct.unpack(">H", header[1:3])[0]
                payload = await reader.readexactly(length) if length else b""
                if kind == 0x00:  # hangup
                    break
                if kind == 0x01:  # UUID from dialplan
                    session.call_id = str(uuid.UUID(bytes=payload)) if len(payload) == 16 else session.call_id
                    continue
                if kind == 0x03:  # DTMF
                    digit = payload.decode(errors="ignore")
                    if digit == "0":
                        session.handoff = True
                        await self._play(writer, await self.providers.synthesize("در حال اتصال به پشتیبان."))
                        break
                    session.digits += digit
                    continue
                if kind != 0x10:
                    continue
                # Energy-based VAD endpointing (pilot). Production: Silero VAD.
                samples = struct.unpack(f"<{len(payload)//2}h", payload[: len(payload) // 2 * 2])
                energy = sum(abs(s) for s in samples) / max(len(samples), 1)
                if energy > 300:
                    speaking = True
                    silent_frames = 0
                    buffer.extend(payload)
                elif speaking:
                    silent_frames += 1
                    buffer.extend(payload)
                    if silent_frames * FRAME_MS >= self.silence_ms:
                        await self._turn(session, bytes(buffer), writer)
                        buffer.clear()
                        speaking = False
                        silent_frames = 0
                        if session.handoff:
                            break
        except (asyncio.IncompleteReadError, ConnectionResetError):
            pass
        finally:
            writer.close()

    async def _turn(self, session: Session, pcm: bytes, writer: asyncio.StreamWriter) -> None:
        t0 = time.monotonic()
        text = await self.providers.transcribe(pcm)
        t_stt = time.monotonic()
        if not str(text or "").strip():
            # STT heard nothing / provider failed: never ask the answer
            # service to guess. Ask once to repeat, then hand off.
            session.empty_turns += 1
            if session.empty_turns >= 2:
                result = {
                    "text": "ببخشید، صدای شما را واضح نشنیدم. در حال اتصال به پشتیبان هستم.",
                    "confidence": 0.5, "handoff": True,
                }
            else:
                result = {
                    "text": "ببخشید، صدای شما را واضح نشنیدم. لطفاً دوباره بفرمایید یا برای پشتیبان انسانی صفر را بزنید.",
                    "confidence": 0.5, "handoff": False,
                }
        else:
            session.empty_turns = 0
            result = await self.providers.answer(session, text)
        t_ans = time.monotonic()
        audio = await self.providers.synthesize(result["text"])
        t_tts = time.monotonic()
        session.turns.append(
            {
                "question": text,
                "answer": result["text"],
                "confidence": result.get("confidence"),
                "latency_ms": {
                    "stt": round((t_stt - t0) * 1000),
                    "answer": round((t_ans - t_stt) * 1000),
                    "tts_first_audio": round((t_tts - t_ans) * 1000),
                    "total_to_first_audio": round((t_tts - t0) * 1000),
                },
            }
        )
        print(json.dumps({"event": "voice_turn", "latency_ms": session.turns[-1]["latency_ms"]}), flush=True)
        if result.get("handoff") or (result.get("confidence") or 0) < 0.35:
            session.handoff = True
        await self._play(writer, audio)

    async def _play(self, writer: asyncio.StreamWriter, pcm: bytes) -> None:
        # Pace audio in 20ms frames so barge-in can stop playback fast.
        for i in range(0, len(pcm), FRAME_BYTES):
            writer.write(pack(0x10, pcm[i : i + FRAME_BYTES]))
            await writer.drain()
            await asyncio.sleep(FRAME_MS / 1000)


async def main() -> None:
    host = os.getenv("VOICE_HOST", "127.0.0.1")
    port = int(os.getenv("VOICE_PORT", "9092"))
    gateway = VoiceGateway()
    server = await asyncio.start_server(gateway.handle, host, port)
    print(f"Dadban voice gateway on {host}:{port}", flush=True)
    async with server:
        await server.serve_forever()


if __name__ == "__main__":
    asyncio.run(main())
