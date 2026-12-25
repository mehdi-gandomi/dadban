"""End-to-end AudioSocket test with mock providers (no external service).

VajLabs tests mock urllib.request.urlopen: no real key, no network, no
real customer audio (synthetic tone PCM only).
"""
import asyncio
import contextlib
import io
import json
import os
import struct
import sys
import urllib.error
import urllib.request
import wave

sys.path.insert(0, __file__.rsplit("/", 1)[0])
from gateway import Providers, Session, VoiceGateway, pack, pcm16_to_wav, tone  # noqa: E402

FAKE_KEY = "test-vajlabs-key-not-real"


async def read_frames(reader, seconds=2.0):
    frames = []
    try:
        while True:
            header = await asyncio.wait_for(reader.readexactly(3), timeout=seconds)
            length = struct.unpack(">H", header[1:3])[0]
            payload = await asyncio.wait_for(reader.readexactly(length), timeout=seconds) if length else b""
            frames.append((header[0], payload))
    except (asyncio.TimeoutError, asyncio.IncompleteReadError):
        pass
    return frames


@contextlib.contextmanager
def env(**values):
    """Set env vars (None removes), restoring the previous values after."""
    saved = {k: os.environ.get(k) for k in values}
    for k, v in values.items():
        if v is None:
            os.environ.pop(k, None)
        else:
            os.environ[k] = v
    try:
        yield
    finally:
        for k, v in saved.items():
            if v is None:
                os.environ.pop(k, None)
            else:
                os.environ[k] = v


class FakeResponse:
    def __init__(self, payload):
        self._body = json.dumps(payload, ensure_ascii=False).encode()

    def __enter__(self):
        return self

    def __exit__(self, *exc):
        return False

    def read(self):
        return self._body


@contextlib.contextmanager
def fake_urlopen(handler):
    """Replace urllib.request.urlopen; handler(req) -> payload dict or raise."""
    requests = []
    original = urllib.request.urlopen

    def _open(req, timeout=None):
        requests.append(req)
        return FakeResponse(handler(req))

    urllib.request.urlopen = _open
    try:
        yield requests
    finally:
        urllib.request.urlopen = original


def vajlabs_env(**overrides):
    values = {
        "STT_PROVIDER": "vajlabs",
        "STT_URL": "http://127.0.0.1:9/should-not-be-used",
        "VAJLABS_API_KEY": FAKE_KEY,
        "VAJLABS_MODE": None,
        "VAJLABS_MODEL": None,
        "VAJLABS_CONTEXT": None,
        "VAJLABS_BASE_URL": None,
        "VAJLABS_TIMEOUT_S": None,
        "VAJLABS_POLL_INTERVAL_S": "0",
        "VAJLABS_POLL_TIMEOUT_S": None,
    }
    values.update(overrides)
    return env(**values)


def test_tinyasr_provider_selection():
    with env(STT_PROVIDER="tinyasr", STT_URL=None):
        assert Providers().stt_url == "http://127.0.0.1:9093/transcribe"
    print("tinyasr provider selection OK")


def test_pcm16_to_wav_header():
    pcm = tone(0.5)
    wav_bytes = pcm16_to_wav(pcm)
    assert wav_bytes[:4] == b"RIFF" and wav_bytes[8:12] == b"WAVE"
    with wave.open(io.BytesIO(wav_bytes), "rb") as wav:
        assert wav.getnchannels() == 1
        assert wav.getsampwidth() == 2
        assert wav.getframerate() == 8000
        assert wav.getnframes() == len(pcm) // 2
        assert wav.readframes(wav.getnframes()) == pcm
    print("pcm16 wav wrapping OK")


def test_vajlabs_sync_success():
    with vajlabs_env():
        providers = Providers()
        with fake_urlopen(lambda req: {"id": "t1", "model": "shur-sync-stt",
                                       "audio_duration_ms": 500, "text": "سلام دنیا"}) as requests:
            text = asyncio.run(providers.transcribe(tone(0.5)))
    assert text == "سلام دنیا"
    assert len(requests) == 1
    req = requests[0]
    assert req.full_url == "https://api.vajlabs.ir/v1/transcriptions/sync"
    assert req.get_method() == "POST"
    assert req.headers.get("Authorization") == f"Bearer {FAKE_KEY}"
    assert req.headers.get("Content-type", "").startswith("multipart/form-data; boundary=")
    body = req.data
    assert b'name="model"' in body and b"shur-sync-stt" in body
    assert b'name="file"; filename="utterance.wav"' in body
    assert b"RIFF" in body and b"WAVE" in body
    print("vajlabs sync success OK")


def test_vajlabs_async_upload_create_poll():
    replies = [
        {"id": "file_1"},
        {"id": "job_1", "status": "queued"},
        {"id": "job_1", "status": "processing"},
        {"id": "job_1", "status": "completed",
         "transcript": {"text": "متن قرارداد", "segments": []}},
    ]
    with vajlabs_env(VAJLABS_MODE="async", VAJLABS_CONTEXT="خسارت تأخیر تأدیه، ماده دوازده"):
        providers = Providers()
        with fake_urlopen(lambda req: replies.pop(0)) as requests:
            text = asyncio.run(providers.transcribe(tone(0.5)))
    assert text == "متن قرارداد"
    assert [r.full_url for r in requests] == [
        "https://api.vajlabs.ir/v1/files",
        "https://api.vajlabs.ir/v1/transcriptions",
        "https://api.vajlabs.ir/v1/transcriptions/job_1",
        "https://api.vajlabs.ir/v1/transcriptions/job_1",
    ]
    assert all(r.headers.get("Authorization") == f"Bearer {FAKE_KEY}" for r in requests)
    create = json.loads(requests[1].data)
    assert create["file_id"] == "file_1"
    assert create["model"] == "mahur-async-stt"
    assert create["language_hints"] == ["fa"]
    assert "تأدیه" in create["context"]
    assert requests[2].get_method() == "GET"
    print("vajlabs async upload+create+poll OK")


def test_vajlabs_http_errors_return_empty_without_leaking_key():
    for status, code in [(401, "unauthorized"), (402, "insufficient_credits")]:
        def handler(req, status=status, code=code):
            raise urllib.error.HTTPError(
                req.full_url, status, "error", {},
                io.BytesIO(json.dumps({"error": {"code": code, "message": FAKE_KEY}}).encode()),
            )
        with vajlabs_env():
            providers = Providers()
            stderr = io.StringIO()
            with fake_urlopen(handler), contextlib.redirect_stderr(stderr):
                text = asyncio.run(providers.transcribe(tone(0.5)))
        assert text == ""
        log = stderr.getvalue()
        assert f"status={status}" in log and f"code={code}" in log
        assert FAKE_KEY not in log
    print("vajlabs http 401/402 -> empty, key not logged OK")


def test_vajlabs_missing_key_makes_no_network_call():
    def handler(req):
        raise AssertionError("network must not be called without a key")
    with vajlabs_env(VAJLABS_API_KEY=None):
        providers = Providers()
        stderr = io.StringIO()
        with fake_urlopen(handler) as requests, contextlib.redirect_stderr(stderr):
            text = asyncio.run(providers.transcribe(tone(0.5)))
    assert text == "" and requests == []
    assert "code=missing_api_key" in stderr.getvalue()
    print("vajlabs missing key -> empty, no network OK")


def test_vajlabs_async_failed_job_returns_empty():
    replies = [
        {"id": "file_1"},
        {"id": "job_1", "status": "queued"},
        {"id": "job_1", "status": "failed"},
    ]
    with vajlabs_env(VAJLABS_MODE="async"):
        providers = Providers()
        stderr = io.StringIO()
        with fake_urlopen(lambda req: replies.pop(0)), contextlib.redirect_stderr(stderr):
            text = asyncio.run(providers.transcribe(tone(0.5)))
    assert text == ""
    assert "code=job_failed" in stderr.getvalue()
    assert FAKE_KEY not in stderr.getvalue()
    print("vajlabs async failed job -> empty OK")


def test_empty_transcript_turn_asks_repeat_then_handoff():
    class StubProviders:
        async def transcribe(self, pcm):
            return ""

        async def answer(self, session, text):
            raise AssertionError("answer must not be called for an empty transcript")

        async def synthesize(self, text):
            return tone(0.1)

    class StubWriter:
        def __init__(self):
            self.frames = []

        def write(self, data):
            self.frames.append(data)

        async def drain(self):
            pass

    async def run():
        gateway = VoiceGateway(providers=StubProviders())
        session, writer = Session(), StubWriter()
        await gateway._turn(session, tone(0.2), writer)
        assert session.handoff is False
        assert "دوباره" in session.turns[-1]["answer"]
        await gateway._turn(session, tone(0.2), writer)
        assert session.handoff is True
        assert writer.frames, "no prompt audio played"

    asyncio.run(run())
    print("empty transcript turn repeat->handoff OK")


def run_unit_tests():
    test_tinyasr_provider_selection()
    test_pcm16_to_wav_header()
    test_vajlabs_sync_success()
    test_vajlabs_async_upload_create_poll()
    test_vajlabs_http_errors_return_empty_without_leaking_key()
    test_vajlabs_missing_key_makes_no_network_call()
    test_vajlabs_async_failed_job_returns_empty()
    test_empty_transcript_turn_asks_repeat_then_handoff()


async def main():
    # Unit tests use asyncio.run internally, so run them off this loop.
    await asyncio.to_thread(run_unit_tests)
    gateway = VoiceGateway()
    server = await asyncio.start_server(gateway.handle, "127.0.0.1", 19092)
    reader, writer = await asyncio.open_connection("127.0.0.1", 19092)

    greeting = await read_frames(reader, seconds=1.5)
    assert any(k == 0x10 for k, _ in greeting), "no greeting audio"
    print(f"greeting frames: {len(greeting)}")

    # Speak (loud tone frames), then silence to trigger endpointing.
    speech = tone(0.6, 300)
    for i in range(0, len(speech), 320):
        writer.write(pack(0x10, speech[i : i + 320]))
    silence = b"\x00" * 320
    for _ in range(30):
        writer.write(pack(0x10, silence))
    await writer.drain()

    reply = await read_frames(reader, seconds=2.0)
    assert any(k == 0x10 for k, _ in reply), "no reply audio"
    print(f"reply frames: {len(reply)}")

    # DTMF 0 must hand off and close the session.
    writer.write(pack(0x03, b"0"))
    await writer.drain()
    tail = await read_frames(reader, seconds=2.0)
    print(f"handoff frames: {len(tail)}")

    writer.close()
    server.close()
    print("VOICE GATEWAY TEST OK")


if __name__ == "__main__":
    asyncio.run(main())
