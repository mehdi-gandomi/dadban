"""Dadban voice gateway: Asterisk AudioSocket -> STT -> Dadban -> TTS.

Pilot implementation with pluggable providers. Mock mode (default) needs
no external service and is used by test_gateway.py. Real providers are
selected by environment variables; see docs/voice-issabel.md.

AudioSocket framing: 1 byte type, 2 byte big-endian length, payload.
Types: 0x00 hangup, 0x01 UUID, 0x03 DTMF, 0x10 audio (slin 8kHz mono).
"""
from __future__ import annotations

import asyncio
import json
import os
import struct
import time
import urllib.request
import uuid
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


class Providers:
    """STT/TTS/answer providers. Mock by default; HTTP when configured."""

    def __init__(self) -> None:
        self.answer_url = os.getenv("DADBAN_ANSWER_URL", "")
        self.answer_key = os.getenv("DADBAN_ANSWER_KEY", "")

    async def transcribe(self, pcm: bytes) -> str:
        # TODO: streaming Persian STT (WebSocket). Mock returns a fixed
        # question so the full call flow can be tested end to end.
        return os.getenv("MOCK_TRANSCRIPT", "وضعیت سفارشم چی شد؟")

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
            return json.loads(resp.read())

    async def synthesize(self, text: str) -> bytes:
        # TODO: streaming Persian TTS, sentence by sentence.
        return tone(0.4)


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
        print(json.dumps(session.turns[-1], ensure_ascii=False), flush=True)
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
