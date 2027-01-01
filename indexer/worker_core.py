"""Danagoo knowledge-worker contract v3 (stateless, internal only).

Laravel owns data, tenant boundary, plans and cost caps. Every request
carries organization_id, bot_id, cost_cap and deadline_ms from Laravel;
the worker stores nothing. Capabilities: extract, embed (local),
rerank (local), graph-extract. All optional, toggled per bot in Laravel,
with automatic fallback to Laravel on any failure.
"""
import base64, csv, hashlib, html, io, json, math, os, re, shutil, subprocess, tempfile, time, urllib.error, urllib.request, zipfile
from chunker import clean

CONTRACT = "rag-contract-v4"

class WorkerError(Exception):
    def __init__(self, code, message_fa):
        self.code, self.message_fa = code, message_fa

def _headings(text):
    path, out, pos = [], [], 0
    for line in text.splitlines(True):
        m = re.match(r"^(#{1,6})\s+(.+)", line.strip())
        if m:
            lvl = len(m.group(1)); path = path[:lvl-1] + [m.group(2).strip()]
        out.append({"text": line.rstrip("\n"), "heading_path": list(path),
                    "start": pos, "end": pos + len(line)})
        pos += len(line)
    return out

def extract(filename: str, content_b64: str) -> dict:
    ext = filename.rsplit(".", 1)[-1].lower() if "." in filename else ""
    try:
        raw = base64.b64decode(content_b64, validate=True)
    except Exception:
        raise WorkerError("bad_base64", "فایل خوانده نشد؛ دوباره بارگذاری کنید.")
    tables = []
    if ext in ("txt", "md"):
        text = raw.decode("utf-8", "replace")
    elif ext in ("csv", "tsv"):
        rows = list(csv.reader(io.StringIO(raw.decode("utf-8-sig", "replace")),
                               delimiter="\t" if ext == "tsv" else ","))
        tables = [rows]
        text = "\n".join(" | ".join(r) for r in rows)
    elif ext == "html":
        s = raw.decode("utf-8", "replace")
        s = re.sub(r"(?is)<(script|style).*?</\1>", " ", s)
        s = re.sub(r"(?i)<h([1-6])[^>]*>", r"\n# ", s)
        s = re.sub(r"(?i)</(p|tr|li|div)>", "\n", s)
        s = re.sub(r"(?i)</t[dh]>", " | ", s)
        text = html.unescape(re.sub(r"<[^>]+>", " ", s))
    elif ext == "json":
        text = json.dumps(json.loads(raw.decode("utf-8")), ensure_ascii=False, indent=1)
    elif ext == "docx":
        try:
            xml = zipfile.ZipFile(io.BytesIO(raw)).read("word/document.xml").decode("utf-8")
        except Exception:
            raise WorkerError("bad_docx", "فایل ورد خراب است؛ نسخهٔ سالم را بارگذاری کنید.")
        xml = re.sub(r"<w:p[ >]", "\n<w:p ", xml)
        xml = re.sub(r"</w:tc>", " | ", xml)
        text = html.unescape(re.sub(r"<[^>]+>", "", xml))
    elif ext == "pdf":
        try:
            from pypdf import PdfReader
        except Exception:
            raise WorkerError("pdf_tool_missing",
                "استخراج PDF در کارگر پایتون فعال نیست؛ مسیر لاراول استفاده می‌شود.")
        try:
            text = "\n".join((p.extract_text() or "") for p in PdfReader(io.BytesIO(raw)).pages)
        except Exception:
            raise WorkerError("bad_pdf", "PDF خوانده نشد؛ فایل سالم یا نسخهٔ متنی بدهید.")
        if len(text.strip()) < 20:
            raise WorkerError("pdf_scan_ocr_needed",
                "این PDF اسکن است و متن ندارد؛ OCR لازم است یا نسخهٔ متنی بدهید.")
    elif ext in ("xlsx", "pptx"):
        try:
            z = zipfile.ZipFile(io.BytesIO(raw))
            names = [n for n in z.namelist()
                     if (ext == "xlsx" and (n.startswith("xl/worksheets/sheet") or n == "xl/sharedStrings.xml"))
                     or (ext == "pptx" and n.startswith("ppt/slides/slide"))]
            parts = []
            for n in sorted(names):
                xml = z.read(n).decode("utf-8", "replace")
                xml = re.sub(r"</(?:row|a:p)>", "\n", xml)
                xml = re.sub(r"</(?:c|a:tc)>", " | ", xml)
                parts.append(html.unescape(re.sub(r"<[^>]+>", " ", xml)))
            text = "\n".join(parts)
        except Exception:
            raise WorkerError("bad_office", "فایل آفیس خراب است؛ نسخهٔ سالم را بارگذاری کنید.")
    elif ext in ("png", "jpg", "jpeg", "tiff", "webp"):
        try:
            import pytesseract
            from PIL import Image
            text = pytesseract.image_to_string(Image.open(io.BytesIO(raw)), lang="fas+eng")
        except Exception:
            raise WorkerError("ocr_tool_missing",
                "OCR در کارگر فعال نیست؛ متن تصویر را دستی وارد کنید یا OCR را نصب کنید.")
    else:
        raise WorkerError("unsupported", "این قالب پشتیبانی نمی‌شود؛ txt یا md یا csv یا docx یا xlsx یا pptx یا pdf بدهید.")
    text = clean(text)
    if not text:
        raise WorkerError("no_text", "متنی از فایل درنیامد؛ فایل را بررسی کنید.")
    # Markdown tables stay intact with header repeated per row block.
    for m in re.finditer(r"(?m)^\|.+\|\n\|[-: |]+\|\n(?:\|.+\|\n?)+", text):
        tables.append([ [c.strip() for c in r.strip().strip("|").split("|")]
                        for r in m.group(0).strip().splitlines() ])
    return {"text": text, "tables": tables, "lines": _headings(text),
            "content_hash": hashlib.sha256(raw).hexdigest()}

# --- local embedding: hashed word+char n-grams (deterministic, offline).
# Swap point for a real local model; labelled honestly, never sold as
# semantic quality until measured on the golden set.
DIM = 384
def embed(texts):
    out = []
    for t in texts:
        v = [0.0] * DIM
        words = re.findall(r"[\w\u200c]+", clean(t).lower())
        grams = words + [w[i:i+3] for w in words for i in range(max(0, len(w)-2))]
        for g in grams:
            h = int(hashlib.sha256(g.encode()).hexdigest()[:8], 16)
            v[h % DIM] += 1.0 if h % 2 else -1.0
        n = math.sqrt(sum(x*x for x in v)) or 1.0
        out.append([round(x/n, 6) for x in v])
    return {"model": "local-hash-v1", "dim": DIM, "embeddings": out}

# Bounded in-memory embedding cache, scoped per organization+bot so one
# tenant's vectors are never served to another. Key is a hash only.
_EMBED_CACHE = {}
_EMBED_CACHE_MAX = 4096

def _embed_call(texts, base, model, api_key, dimensions, timeout_s, provider,
                retries, backoff_ms):
    body = {"model": model, "input": list(texts), "encoding_format": "float"}
    if dimensions:
        body["dimensions"] = int(dimensions)
    last = None
    for attempt in range(max(0, retries) + 1):
        req = urllib.request.Request(base + "/embeddings",
            data=json.dumps(body).encode(), method="POST",
            headers={"Content-Type": "application/json",
                     **({"Authorization": "Bearer " + api_key} if api_key else {})})
        try:
            with urllib.request.urlopen(req, timeout=max(5, min(300, timeout_s))) as r:
                return json.loads(r.read().decode())
        except urllib.error.HTTPError as e:
            last = e
            if e.code == 400:
                raise WorkerError("embedding_provider_400",
                    f"سرویس بردارسازی {provider} درخواست را رد کرد؛ متن یا مدل را بررسی کنید.")
            if e.code != 429 and e.code < 500:
                raise WorkerError("embedding_provider_http",
                    f"سرویس بردارسازی {provider} خطای {e.code} داد؛ مدل و کلید و اعتبار را در پنل بررسی کنید.")
        except Exception:
            last = None
        if attempt < retries:
            time.sleep(max(0, backoff_ms) * (attempt + 1) / 1000)
    if isinstance(last, urllib.error.HTTPError):
        raise WorkerError("embedding_provider_http",
            f"سرویس بردارسازی {provider} خطای {last.code} داد؛ مدل و کلید و اعتبار را در پنل بررسی کنید.")
    raise WorkerError("embedding_provider_down",
        f"سرویس بردارسازی {provider} در دسترس نیست؛ مسیر لاراول استفاده می‌شود.")

def embed_provider(texts, base_url, model, api_key=None, dimensions=None,
                   timeout_s=60, provider="custom", retries=2, backoff_ms=1000,
                   cost_cap=0, price_per_1k=0, cache_scope=""):
    """OpenAI-compatible /embeddings (AvalAI, Hormouz, OpenAI, custom).

    Full Laravel embedding logic mirrored: per-tenant cache, batch
    splitting on provider 400 (then text splitting with averaged
    vectors), retry with backoff on network/429/5xx, cost cap checked
    before spending, usage tokens reported, vectors normalized and
    dimension-checked. Same provider+model Laravel would call, so
    quality and dimension are identical; only the caller moves.
    The key is used for this request only: never stored, logged or
    echoed, and errors carry status/provider/model but never the key.
    """
    base = (base_url or "").strip().rstrip("/")
    if not re.match(r"^https?://[^\s/]+", base) or not (model or "").strip():
        raise WorkerError("embedding_config",
            "تنظیم سرویس بردارسازی کامل نیست؛ نشانی و مدل را در پنل بررسی کنید.")
    texts = [t if str(t).strip() else " " for t in texts]
    est_tokens = max(1, sum(len(t) for t in texts) // 4)
    if cost_cap and price_per_1k and est_tokens * price_per_1k / 1000 > cost_cap:
        raise WorkerError("embedding_cost_cap",
            "سقف هزینهٔ بردارسازی تمام شده است؛ سقف را در پنل بیشتر کنید.")
    started = time.time()
    out, misses, usage = [None] * len(texts), {}, 0
    for i, t in enumerate(texts):
        key = hashlib.sha256(f"{cache_scope}|{provider}|{model}|{dimensions}|{t}".encode()).hexdigest()
        if key in _EMBED_CACHE:
            out[i] = _EMBED_CACHE[key]
        else:
            misses.setdefault(t, []).append(i)
    if misses:
        fresh, usage = _embed_batch(list(misses), base, model, api_key, dimensions,
                                    timeout_s, provider, retries, backoff_ms)
        for (t, idxs), v in zip(misses.items(), fresh):
            key = hashlib.sha256(f"{cache_scope}|{provider}|{model}|{dimensions}|{t}".encode()).hexdigest()
            if len(_EMBED_CACHE) >= _EMBED_CACHE_MAX:
                _EMBED_CACHE.clear()
            _EMBED_CACHE[key] = v
            for i in idxs:
                out[i] = v
    if len({len(v) for v in out}) != 1:
        raise WorkerError("embedding_provider_bad",
            "ابعاد بردارهای سرویس بردارسازی یکدست نیست؛ مسیر لاراول استفاده می‌شود.")
    return {"model": model, "provider": provider, "dim": len(out[0]),
            "embeddings": out, "usage_tokens": usage,
            "cached": len(texts) - sum(len(v) for v in misses.values()),
            "latency_ms": int(round((time.time() - started) * 1000))}

def _embed_batch(texts, base, model, api_key, dimensions, timeout_s, provider,
                 retries, backoff_ms):
    try:
        payload = _embed_call(texts, base, model, api_key, dimensions,
                              timeout_s, provider, retries, backoff_ms)
    except WorkerError as e:
        if e.code != "embedding_provider_400":
            raise
        if len(texts) > 1:
            half = (len(texts) + 1) // 2
            a, ua = _embed_batch(texts[:half], base, model, api_key, dimensions,
                                 timeout_s, provider, retries, backoff_ms)
            b, ub = _embed_batch(texts[half:], base, model, api_key, dimensions,
                                 timeout_s, provider, retries, backoff_ms)
            return a + b, ua + ub
        text = texts[0]
        if len(text) > 200:
            mid = len(text) // 2
            parts, usage = _embed_batch([text[:mid], text[mid:]], base, model,
                                        api_key, dimensions, timeout_s,
                                        provider, retries, backoff_ms)
            avg = [(x + y) / 2 for x, y in zip(parts[0], parts[1])]
            n = math.sqrt(sum(x * x for x in avg)) or 1.0
            return [[round(x / n, 6) for x in avg]], usage
        raise
    rows = payload.get("data") or []
    if len(rows) != len(texts):
        raise WorkerError("embedding_provider_bad",
            "پاسخ سرویس بردارسازی کامل نیست؛ مسیر لاراول استفاده می‌شود.")
    out = [None] * len(texts)
    for i, row in enumerate(rows):
        v = row.get("embedding") or []
        if not v or not all(isinstance(x, (int, float)) and math.isfinite(x) for x in v):
            raise WorkerError("embedding_provider_bad",
                "بردار برگشتی سرویس بردارسازی معتبر نیست؛ مسیر لاراول استفاده می‌شود.")
        n = math.sqrt(sum(x * x for x in v)) or 1.0
        out[row.get("index", i)] = [round(x / n, 6) for x in v]
    if any(v is None for v in out):
        raise WorkerError("embedding_provider_bad",
            "پاسخ سرویس بردارسازی کامل نیست؛ مسیر لاراول استفاده می‌شود.")
    usage = payload.get("usage") or {}
    return out, int(usage.get("total_tokens") or usage.get("prompt_tokens") or 0)

def rerank(query, candidates):
    q = set(re.findall(r"[\w\u200c]+", clean(query).lower()))
    scored = []
    for i, c in enumerate(candidates):
        toks = set(re.findall(r"[\w\u200c]+", clean(c).lower()))
        overlap = len(q & toks) / max(1, len(q))
        exact = 1.0 if clean(query) and clean(query) in clean(c) else 0.0
        scored.append({"index": i, "score": round(overlap + exact, 6)})
    return {"model": "local-lexical-rerank-v1",
            "order": [s["index"] for s in sorted(scored, key=lambda s: -s["score"])],
            "scores": scored}

# --- graph extraction: deterministic, anchored to chunk index.
_ENTITY = [
    (r"ماده\s*[0-9۰-۹]+", "article"),
    (r"«([^»]{2,60})»", "term"),
    (r"\b[A-Z][A-Za-z0-9]+(?:[-_][A-Za-z0-9]+)+\b", "code"),
    (r"(?:مدل|دستگاه|چرخ)\s+([\w\u200c]{2,30})", "model"),
    (r"(?:قطعه|تسمه|ماسوره|سوزن|موتور|پدال|نخ|روغن)\s*([\w\u200c]{0,20})", "part"),
]
def graph_extract(chunks, profile="generic"):
    entities, relations, seen = {}, [], set()
    for ci, chunk in enumerate(chunks):
        found = []
        for pat, typ in _ENTITY:
            for m in re.finditer(pat, chunk):
                name = clean(m.group(1) if m.groups() else m.group(0)).strip()
                if len(name) < 2:
                    continue
                key = (name, typ)
                entities.setdefault(key, {"name": name, "type": typ, "chunks": []})
                if ci not in entities[key]["chunks"]:
                    entities[key]["chunks"].append(ci)
                if key not in found:
                    found.append(key)
        for a in found:
            for b in found:
                if a < b and (a, b, ci) not in seen:
                    seen.add((a, b, ci))
                    relations.append({"from": a[0], "from_type": a[1], "to": b[0],
                                      "to_type": b[1], "relation": "co_occurs",
                                      "chunk_index": ci, "profile": profile})
    return {"entities": list(entities.values()), "relations": relations,
            "extractor": "deterministic-v1"}
