// Ensure the TinyASR runtime/model files exist before the STT server starts.
// Files live in TINYASR_DIR (default voice/tinyasr/) and are never committed.
// Existing non-empty files are kept, so restarts do not download again.
import { existsSync, mkdirSync, renameSync, statSync, writeFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const HERE = dirname(fileURLToPath(import.meta.url));
const DIR = process.env.TINYASR_DIR || join(HERE, "tinyasr");
const MODEL = process.env.TINYASR_MODEL || "en-fa";
const modelFile = MODEL === "shenava-rizeh"
  ? ["models/shenava-rizeh.tzf", "https://huggingface.co/Reza2kn/Shenava-Rizeh-v1.6/resolve/main/shenava-rizeh-v1.6.tzf"]
  : [`models/${MODEL}.tzf.gz`, `https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/${MODEL}.tzf.gz`];
const files = [
  ["tinyasr.wasm", "https://raw.githubusercontent.com/dkaraush/tinyasr/main/web/tinyasr.wasm"],
  ["models/silero_vad.onnx.gz", "https://huggingface.co/TelegramMessenger/TinyASR/resolve/main/models/silero_vad.onnx.gz"],
  modelFile,
];

async function download(path, url) {
  if (existsSync(path) && statSync(path).size > 0) return;
  mkdirSync(dirname(path), { recursive: true });
  let lastError;
  for (let attempt = 1; attempt <= 3; attempt += 1) {
    try {
      console.log(`TinyASR: downloading ${path} (attempt ${attempt}/3)`);
      const response = await fetch(url, { redirect: "follow", signal: AbortSignal.timeout(180000) });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const bytes = Buffer.from(await response.arrayBuffer());
      if (bytes.length === 0) throw new Error("empty download");
      const tmp = `${path}.tmp-${process.pid}`;
      writeFileSync(tmp, bytes);
      renameSync(tmp, path);
      console.log(`TinyASR: ready ${path} (${bytes.length} bytes)`);
      return;
    } catch (error) {
      lastError = error;
      console.error(`TinyASR: download failed for ${path}: ${error.message}`);
      if (attempt < 3) await new Promise((resolve) => setTimeout(resolve, attempt * 3000));
    }
  }
  throw new Error(`TinyASR model download failed for ${path}: ${lastError?.message || "unknown error"}`);
}

for (const [name, url] of files) await download(join(DIR, name), url);
console.log(`TinyASR files ready in ${DIR} (model: ${MODEL})`);
