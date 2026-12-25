// Dadban local TinyASR STT service (Persian, on-device, no API key).
//
// TinyASR (https://github.com/dkaraush/tinyasr, GPL-3.0-or-later) runs as
// WebAssembly under Node. This service exposes the same contract the voice
// gateway already speaks:
//   POST /transcribe   raw little-endian PCM16, Content-Type: audio/L16;rate=8000
//   -> {"text": "...", "latency_ms": n, "events": [...]}
// 8 kHz telephone audio is resampled to 16 kHz before recognition.
//
// Setup: voice/download-tinyasr.sh (or .ps1) fetches tinyasr.wasm, the
// Persian model pack and the Silero VAD into TINYASR_DIR (default
// voice/tinyasr/). Model files are never committed to Git.
import { createServer } from "node:http";
import { readFileSync, existsSync } from "node:fs";
import { gunzipSync } from "node:zlib";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const HERE = dirname(fileURLToPath(import.meta.url));
const DIR = process.env.TINYASR_DIR || join(HERE, "tinyasr");
const MODEL = process.env.TINYASR_MODEL || "en-fa"; // en-fa | fa | shenava-rizeh
const LANG = process.env.TINYASR_LANG || "fa";
const PORT = Number(process.env.TINYASR_PORT || 9093);
const HOST = process.env.TINYASR_HOST || "127.0.0.1";
const BEAM = Number(process.env.TINYASR_BEAM || 1); // 1 = greedy (fast), 4 = library default

function readMaybeGzip(path) {
  const buf = readFileSync(path);
  return path.endsWith(".gz") ? gunzipSync(buf) : buf;
}

function findFile(names) {
  for (const name of names) {
    const path = join(DIR, name);
    if (existsSync(path)) return path;
  }
  throw new Error(
    `TinyASR file not found in ${DIR} (looked for ${names.join(", ")}). ` +
      "Run voice/download-tinyasr.sh or voice/download-tinyasr.ps1 first.",
  );
}

const wasmBytes = readFileSync(findFile(["tinyasr.wasm", "tinyasr-relaxed.wasm"]));
const modelBytes = readMaybeGzip(
  findFile([`models/${MODEL}.tzf.gz`, `models/${MODEL}.tzf`, `${MODEL}.tzf.gz`, `${MODEL}.tzf`]),
);
const vadBytes = readMaybeGzip(
  findFile(["models/silero_vad.onnx.gz", "models/silero_vad.onnx", "silero_vad.onnx.gz", "silero_vad.onnx"]),
);

const instance = new WebAssembly.Instance(new WebAssembly.Module(wasmBytes), {
  env: { now: () => performance.now() / 1000 },
});
const x = instance.exports;
const mem = () => new Uint8Array(x.memory.buffer);
const str = (p) => {
  const m = mem();
  let end = p;
  while (m[end]) end += 1;
  return new TextDecoder().decode(m.subarray(p, end));
};

function put(bytes) {
  const p = x.tinyasr_alloc(bytes.length);
  mem().set(bytes, p);
  return [p, bytes.length];
}

const loadStart = performance.now();
const [modelPtr, modelLen] = put(new Uint8Array(modelBytes));
const [vadPtr, vadLen] = put(new Uint8Array(vadBytes));
const errPtr = x.tinyasr_alloc(256);
const models = x.tinyasr_load(modelPtr, modelLen, vadPtr, vadLen, errPtr, 256);
const loadError = str(errPtr);
x.tinyasr_dealloc(modelPtr, modelLen);
x.tinyasr_dealloc(vadPtr, vadLen);
x.tinyasr_dealloc(errPtr, 256);
if (!models) throw new Error(`TinyASR model load failed: ${loadError}`);
console.log(
  `TinyASR ready: model=${MODEL} lang=${LANG} loaded in ${Math.round(performance.now() - loadStart)} ms`,
);

function newSession() {
  const langBytes = new TextEncoder().encode(`${LANG}\0`);
  const [langPtr, langLen] = put(langBytes);
  const err = x.tinyasr_alloc(512);
  mem()[err] = 0;
  const session = x.tinyasr_session_new(models, langPtr, x.tinyasr_clock(), BEAM, 0, err, 512);
  const message = str(err);
  x.tinyasr_dealloc(langPtr, langLen);
  x.tinyasr_dealloc(err, 512);
  if (!session) throw new Error(`TinyASR session failed: ${message}`);
  return session;
}

function pushPcm(session, float32) {
  const ptr = x.tinyasr_alloc(float32.length * 4);
  new Float32Array(x.memory.buffer, ptr, float32.length).set(float32);
  try {
    return JSON.parse(str(x.tinyasr_session_push(session, ptr, float32.length)));
  } finally {
    x.tinyasr_dealloc(ptr, float32.length * 4);
  }
}

// Linear resample PCM16 at `rate` to 16 kHz float32 in [-1, 1].
export function toFloat16k(pcm, rate) {
  const samples = Math.floor(pcm.length / 2);
  const source = new Float32Array(samples);
  for (let i = 0; i < samples; i += 1) source[i] = pcm.readInt16LE(i * 2) / 32768;
  if (rate === 16000) return source;
  const outLength = Math.round((samples * 16000) / rate);
  const out = new Float32Array(outLength);
  for (let i = 0; i < outLength; i += 1) {
    const pos = (i * rate) / 16000;
    const base = Math.floor(pos);
    const frac = pos - base;
    const a = source[Math.min(base, samples - 1)] || 0;
    const b = source[Math.min(base + 1, samples - 1)] || 0;
    out[i] = a + (b - a) * frac;
  }
  return out;
}

const wordsText = (words) =>
  (words || []).reduce((text, word) => text + (text && !word.join ? " " : "") + word.text, "");

export function eventsText(events) {
  let committed = "";
  let partial = "";
  for (const event of events) {
    if (event.type === "commit") {
      const text = wordsText(event.words);
      committed += (committed && text ? " " : "") + text;
      partial = "";
    } else if (event.type === "partial") {
      partial = [wordsText(event.open), wordsText(event.tail)].filter(Boolean).join(" ");
    }
  }
  return [committed, partial].filter(Boolean).join(" ").trim();
}

export function transcribe(pcm, rate) {
  const started = performance.now();
  const audio = toFloat16k(pcm, rate);
  const session = newSession();
  const events = [];
  try {
    const chunk = 1600; // 100 ms at 16 kHz, like a live call
    for (let off = 0; off < audio.length; off += chunk) {
      events.push(...pushPcm(session, audio.subarray(off, Math.min(off + chunk, audio.length))));
    }
    events.push(...JSON.parse(str(x.tinyasr_session_finish(session))));
  } finally {
    x.tinyasr_session_free(session);
  }
  return {
    text: eventsText(events),
    latency_ms: Math.round(performance.now() - started),
    audio_seconds: Math.round((audio.length / 16000) * 100) / 100,
    events,
  };
}

const server = createServer((req, res) => {
  const send = (code, body) => {
    res.writeHead(code, { "Content-Type": "application/json; charset=utf-8" });
    res.end(JSON.stringify(body));
  };
  if (req.method === "GET" && req.url === "/health") {
    send(200, { ok: true, provider: "tinyasr", model: MODEL, lang: LANG });
    return;
  }
  if (req.method !== "POST" || !req.url.startsWith("/transcribe")) {
    send(404, { error: "POST /transcribe or GET /health" });
    return;
  }
  const chunks = [];
  req.on("data", (chunk) => chunks.push(chunk));
  req.on("end", () => {
    try {
      const type = req.headers["content-type"] || "";
      const rateMatch = /rate=(\d+)/.exec(type);
      const rate = rateMatch ? Number(rateMatch[1]) : 8000;
      send(200, transcribe(Buffer.concat(chunks), rate));
    } catch (error) {
      send(500, { error: String(error && error.message ? error.message : error) });
    }
  });
});

server.listen(PORT, HOST, () => {
  console.log(`Dadban TinyASR STT on http://${HOST}:${PORT}/transcribe`);
});
