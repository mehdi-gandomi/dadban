"""Knowledge-engine mirror of Laravel (contract v4, docs/engine-spec-fa.md).

Mirrors PersianText::normalize/tokens, VectorSearch hybrid fusion and
LawSearch::rerank exactly, plus MinerU document extraction with honest
fallback. Stateless: Laravel owns data, tenant boundary and storage;
candidates arrive pre-filtered by organization/bot from Laravel.
"""
import hashlib, io, json, math, os, re, shutil, subprocess, tempfile, time, zipfile
from chunker import clean
from worker_core import WorkerError, embed as local_embed

# --- PersianText::normalize / tokens mirror -------------------------------
_NORM_MAP = str.maketrans({
    "ي": "ی", "ك": "ک", "ة": "ه", "ؤ": "و", "إ": "ا", "أ": "ا",
    "ٱ": "ا", "\u0640": "", "\u200c": " ",
    **{a: str(i) for i, a in enumerate("۰۱۲۳۴۵۶۷۸۹")},
    **{a: str(i) for i, a in enumerate("٠١٢٣٤٥٦٧٨٩")},
})

def normalize(text: str) -> str:
    text = (text or "").translate(_NORM_MAP)
    text = re.sub(r"[\u064b-\u0652]", "", text)
    return re.sub(r"\s+", " ", text.lower()).strip()

def tokens(text: str) -> list:
    return [t for t in re.split(r"[^\w]+", normalize(text), flags=re.UNICODE) if t]

# --- MinerU ----------------------------------------------------------------
MINERU_TIERS = ("flash", "basic", "standard", "advanced")
MINERU_EXTS = {"pdf", "docx", "pptx", "xlsx", "doc", "ppt", "xls", "odt",
               "ods", "odp", "epub", "html", "htm", "csv", "tsv", "rtf",
               "png", "jpg", "jpeg", "tiff", "webp", "bmp"}

def mineru_status() -> dict:
    exe = shutil.which("mineru-kit")
    version = None
    if exe:
        try:
            out = subprocess.run([exe, "--version"], capture_output=True,
                                 text=True, timeout=10)
            version = (out.stdout or out.stderr).strip().splitlines()[0][:80] or None
        except Exception:
            version = None
    return {"installed": bool(exe), "version": version,
            "enabled_env": os.environ.get("MINERU_ENABLED", "1") != "0",
            "default_tier": os.environ.get("MINERU_TIER", "flash"),
            "tiers": list(MINERU_TIERS),
            "attribution": "MinerU (opendatalab/MinerU)"}

def _mineru_extract(filename: str, raw: bytes, tier: str, deadline_ms: int) -> dict:
    exe = shutil.which("mineru-kit")
    if not exe:
        raise WorkerError("mineru_not_installed",
            "MinerU روی کارگر پایتون نصب نیست؛ با INSTALL_MINERU=1 بیلد بگیرید یا موتور را روی استخراج داخلی بگذارید.")
    tier = tier if tier in MINERU_TIERS else "flash"
    ext = filename.rsplit(".", 1)[-1].lower() if "." in filename else "bin"
    with tempfile.TemporaryDirectory(prefix="mineru-") as tmp:
        src = os.path.join(tmp, "input." + re.sub(r"[^a-z0-9]", "", ext))
        out = os.path.join(tmp, "out.md")
        with open(src, "wb") as f:
            f.write(raw)
        cmd = [exe, "parse", src, "-o", out, "--tier", tier]
        if ext == "pdf" and tier == "flash":
            cmd += ["--ocr-mode", "auto"]
        try:
            proc = subprocess.run(cmd, capture_output=True, text=True,
                                  timeout=max(10, deadline_ms // 1000))
        except subprocess.TimeoutExpired:
            raise WorkerError("mineru_timeout",
                "استخراج MinerU از مهلت گذشت؛ سطح سبک‌تر (flash) را انتخاب کنید یا فایل را کوچک‌تر کنید.")
        if proc.returncode != 0 or not os.path.exists(out):
            detail = (proc.stderr or proc.stdout or "").strip().splitlines()
            raise WorkerError("mineru_failed",
                "MinerU نتوانست سند را بخواند" + (f": {detail[-1][:160]}" if detail else "؛ فایل سالم بدهید."))
        with open(out, encoding="utf-8", errors="replace") as f:
            markdown = f.read()
    images = [{"name": m.group(2), "caption": m.group(1)}
              for m in re.finditer(r"!\[([^\]]*)\]\(([^)]+)\)", markdown)]
    return {"text": clean(markdown), "images": images,
            "engine_used": "mineru", "mineru_tier": tier}

def extract_document(filename: str, content_b64: str, engine: str = "auto",
                     tier: str = "flash", deadline_ms: int = 120000,
                     mineru_enabled: bool = True) -> dict:
    """engine: auto|mineru|python. auto falls back honestly, mineru is strict."""
    import base64
    from worker_core import extract as internal_extract
    ext = filename.rsplit(".", 1)[-1].lower() if "." in filename else ""
    started = time.time()
    want_mineru = engine == "mineru" or (
        engine == "auto" and mineru_enabled and ext in MINERU_EXTS
        and os.environ.get("MINERU_ENABLED", "1") != "0")
    fallback_reason = None
    if want_mineru:
        try:
            raw = base64.b64decode(content_b64, validate=True)
        except Exception:
            raise WorkerError("bad_base64", "فایل خوانده نشد؛ دوباره بارگذاری کنید.")
        try:
            result = _mineru_extract(filename, raw, tier, deadline_ms)
            if len(re.sub(r"[^\w]", "", result["text"])) < 10:
                raise WorkerError("mineru_no_text",
                    "MinerU متنی از سند درنیاورد؛ سطح basic را برای اسکن امتحان کنید.")
            result.update({"tables": _md_tables(result["text"]),
                           "lines": _heading_lines(result["text"]),
                           "content_hash": hashlib.sha256(raw).hexdigest(),
                           "fallback_reason_fa": None})
            result["elapsed_ms"] = int((time.time() - started) * 1000)
            return result
        except WorkerError as e:
            if engine == "mineru":
                raise
            fallback_reason = e.message_fa
    result = internal_extract(filename, content_b64)
    result.setdefault("images", [])
    result["engine_used"] = "python-internal"
    result["fallback_reason_fa"] = fallback_reason
    result["elapsed_ms"] = int((time.time() - started) * 1000)
    return result

def _md_tables(text: str) -> list:
    tables = []
    for m in re.finditer(r"(?m)^\|.+\|\n\|[-: |]+\|\n(?:\|.+\|\n?)+", text):
        tables.append([[c.strip() for c in r.strip().strip("|").split("|")]
                       for r in m.group(0).strip().splitlines()])
    return tables

def _heading_lines(text: str) -> list:
    path, out, pos = [], [], 0
    for line in text.splitlines(True):
        m = re.match(r"^(#{1,6})\s+(.+)", line.strip())
        if m:
            lvl = len(m.group(1)); path = path[:lvl - 1] + [m.group(2).strip()]
        out.append({"text": line.rstrip("\n"), "heading_path": list(path),
                    "start": pos, "end": pos + len(line)})
        pos += len(line)
    return out

# --- Hybrid search mirror (VectorSearch + LawSearch::rerank) ---------------
_STOP = set("و یا از به را در با برای یک چیست چه چیه است قانون ماده درباره شرایط طبق می گوید بگو توضیح بده متن آیا هست که اگه اگر بشه شود میشه".split())

def _exact_identifier(query: str, haystack: str) -> bool:
    q = normalize(query)
    for pat in (r"ماده\s*([0-9]+)", r"\b([a-z]+[-_][0-9]+)\b", r"\b([a-z]{2,}[0-9]+)\b"):
        for m in re.finditer(pat, q):
            if m.group(0).strip() in haystack:
                return True
    return False

def rerank_refs(refs: list, query: str) -> list:
    phrase = normalize(query)
    words = [w for w in dict.fromkeys(phrase.split()) if w not in _STOP and w]
    now = time.time()
    for hit in refs:
        text = normalize((hit.get("title") or "") + " " +
                         (hit.get("child_text") or hit.get("text") or ""))
        toks = set(text.split())
        overlap = len([w for w in words if w in toks]) / len(words) if words else 0
        base = hit["rrf_score"] * 60 if "rrf_score" in hit else min(hit.get("score", 0), 4.0)
        priority = 0.6 if hit.get("qa_id") else 0.4 if hit.get("tutorial_id") \
            else 0.3 if hit.get("article_id") else 0.0
        recency = 0.0
        if hit.get("source_updated_at"):
            try:
                from datetime import datetime
                ts = datetime.fromisoformat(str(hit["source_updated_at"]).replace("Z", "+00:00")).timestamp()
                recency = 0.2 / (1 + max(0, (now - ts) / 86400) / 180)
            except Exception:
                recency = 0.0
        numeric = sum(1 for w in phrase.split() if w.isdigit() and w in text)
        hit["rerank_score"] = (base + overlap * 2
            + (3 if phrase and phrase in text else 0)
            + (3 if hit.get("exact_identifier") else 0)
            + numeric * 1.5 + priority + recency)
        hit["score"] = hit["rerank_score"]
    return sorted(refs, key=lambda r: -r["rerank_score"])

def search(query: str, candidates: list, query_embedding=None, limit: int = 8,
           threshold: float = 0.45, hybrid: bool = True, rerank: bool = True) -> dict:
    """Candidates are pre-filtered by Laravel (org/bot/active/ready/profile)."""
    started = time.time()
    cand_limit = max(limit, 20) if hybrid else limit
    # Semantic list
    semantic = []
    if query_embedding:
        qv = query_embedding
        norm = math.sqrt(sum(x * x for x in qv)) or 1.0
        qv = [x / norm for x in qv]
        for c in candidates:
            emb = c.get("embedding")
            if not emb or len(emb) != len(qv):
                continue
            score = sum(a * b for a, b in zip(emb, qv))
            if score >= threshold:
                semantic.append({**{k: v for k, v in c.items() if k != "embedding"},
                                 "semantic_score": score})
        semantic.sort(key=lambda r: -r["semantic_score"])
        semantic = semantic[:cand_limit]
    # Text list
    text_list = []
    if hybrid:
        qtokens = [t for t in dict.fromkeys(tokens(query)) if len(t) >= 2]
        if qtokens:
            for c in candidates:
                hay = normalize((c.get("title") or "") + " " +
                                (c.get("search_text") or "") + " " +
                                (c.get("child_text") or c.get("text") or ""))
                present = [t for t in qtokens if t in hay]
                score = len(present) / max(1, len(qtokens))
                exact = _exact_identifier(query, hay)
                if exact or score >= 0.6:
                    text_list.append({**{k: v for k, v in c.items()
                                         if k not in ("embedding", "search_text")},
                                      "text_score": score, "exact_identifier": exact})
            text_list.sort(key=lambda r: -((1 if r["exact_identifier"] else 0) + r["text_score"]))
            text_list = text_list[:cand_limit]
    # RRF fuse (constant 60, same as Laravel)
    merged = {}
    for rank, row in enumerate(semantic):
        row = {**row, "text_score": 0.0, "rrf_score": 1 / (60 + rank + 1)}
        merged[row["chunk_id"]] = row
    for rank, row in enumerate(text_list):
        key = row["chunk_id"]
        if key in merged:
            merged[key]["text_score"] = row["text_score"]
            merged[key]["exact_identifier"] = row["exact_identifier"]
            merged[key]["rrf_score"] += 1 / (60 + rank + 1)
        else:
            merged[key] = {**row, "semantic_score": 0.0,
                           "rrf_score": 1 / (60 + rank + 1)}
    refs = list(merged.values())
    for ref in refs:
        ref.setdefault("exact_identifier", False)
        ref["score"] = max(ref.get("semantic_score", 0), ref.get("text_score", 0))
        ref["text"] = ref.get("parent_text") or ref.get("child_text") or ref.get("text") or ""
        ref.pop("parent_text", None)
    refs.sort(key=lambda r: -r["rrf_score"])
    if rerank:
        refs = rerank_refs(refs, query)
    if threshold > 0.45:
        refs = [r for r in refs if r.get("exact_identifier")
                or max(r.get("semantic_score", 0), r.get("text_score", 0)) >= threshold]
    refs = refs[:limit]
    return {"refs": refs, "abstain": len(refs) == 0, "threshold": threshold,
            "engine_used": "python", "elapsed_ms": int((time.time() - started) * 1000),
            "candidates": len(candidates)}
