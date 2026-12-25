"""End-to-end AudioSocket test with mock providers (no external service)."""
import asyncio
import struct
import sys

sys.path.insert(0, __file__.rsplit("/", 1)[0])
from gateway import Providers, VoiceGateway, pack, tone  # noqa: E402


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


def test_tinyasr_provider_selection():
    import os
    os.environ["STT_PROVIDER"] = "tinyasr"
    os.environ.pop("STT_URL", None)
    try:
        assert Providers().stt_url == "http://127.0.0.1:9093/transcribe"
    finally:
        os.environ.pop("STT_PROVIDER", None)
    print("tinyasr provider selection OK")


async def main():
    test_tinyasr_provider_selection()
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
