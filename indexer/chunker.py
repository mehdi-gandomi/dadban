"""Persian normalization + article-aware chunking (Python engine).

Mirrors the Laravel PersianText::clean + PersianChunker contract so both
engines produce the same chunk shape: {"text", "article", "index"}.
hazm is used when installed (its Normalizer handles ZWNJ/punctuation
spacing well); without it the built-in rules below apply, so the image
stays lean by default.
"""
import re

try:
    from hazm import Normalizer as _HazmNormalizer

    _hazm = _HazmNormalizer()
except Exception:  # hazm not installed (default lean image)
    _hazm = None

MAX = 1000
PARENT_MAX = 3000
# Versioned knowledge-engine contract, mirrored by PersianChunker.php.
CONTRACT = "rag-contract-v2"
_MAP = str.maketrans({
    "ي": "ی", "ك": "ک", "ة": "ه", "ؤ": "و", "إ": "ا", "أ": "ا",
    "ٱ": "ا", "ى": "ی", "\u0640": "",
    **{a: p for a, p in zip("٠١٢٣٤٥٦٧٨٩", "۰۱۲۳۴۵۶۷۸۹")},
})


def clean(text: str) -> str:
    text = re.sub(r"[\u200e\u200f\u202a-\u202c\ufeff]", "", text)
    text = text.translate(_MAP)
    text = re.sub(r"[\u064b-\u0652]", "", text)
    # Join 3+ spaced single letters: OCR emits «م ا د ه -239».
    text = re.sub(r"(?<!\S)(?:[\w] ){2,}[\w](?=\s|$|[-ـ:.])",
                  lambda m: m.group(0).replace(" ", ""), text, flags=re.M)
    text = re.sub(r"ماده\s*[-ـ]\s*([0-9۰-۹]+)", r"ماده \1", text)
    if _hazm is not None:
        text = _hazm.normalize(text)
    else:
        text = re.sub(r"(?m)(^|\s)(ن?می)\s+(?=[^\W\d_])", lambda m: m.group(1) + m.group(2) + "\u200c", text)
        text = re.sub(r"([^\W\d_])\s+(ها|های|هایی)(?=\s|$|[.،؛؟!])", lambda m: m.group(1) + "\u200c" + m.group(2), text)
    text = re.sub(r"\s+([.،؛؟!:»])", r"\1", text)
    text = re.sub(r"[ \t]+", " ", text)
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()


def _pack(segment: str) -> list[str]:
    units = re.split(r"(?<=[.؟!؛])\s+|(?=^(?:تبصره|بند)\s*[0-9۰-۹]*\s*[-ـ:.])",
                     segment, flags=re.M)
    parts, current = [], ""
    for unit in units:
        unit = unit.strip()
        if not unit:
            continue
        while len(unit) > MAX:
            cut = unit.rfind(" ", 0, MAX)
            cut = cut if cut > MAX * 0.5 else MAX
            if current:
                parts.append(current)
                current = ""
            parts.append(unit[:cut].strip())
            unit = unit[cut:].strip()
        if current and len(current) + len(unit) + 1 > MAX:
            parts.append(current)
            tail = re.split(r"(?<=[.؟!؛])\s+", current)
            last = tail[-1].strip() if tail else ""
            current = last if len(last) <= 200 else ""
        current = f"{current} {unit}".strip()
    if current:
        parts.append(current)
    return parts


def chunks(body: str) -> list[dict]:
    """Parent-child pairs (rag-contract-v2): child searched, parent context."""
    text = clean(body)
    if not text:
        return []
    segments = re.split(r"(?=^ماده\s*[0-9۰-۹]+\s*[-ـ:.]?)", text, flags=re.M)
    out: list[dict] = []
    for segment in segments:
        segment = segment.strip()
        if not segment:
            continue
        parent = segment if len(segment) <= PARENT_MAX else segment[:PARENT_MAX - 1] + "…"
        if len(segment) <= MAX:
            if len(segment) < 120 and out and not re.match(r"^ماده\s*[0-9۰-۹]", segment):
                out[-1]["text"] += "\n" + segment
                out[-1]["parent"] += "\n" + segment
            else:
                out.append({"text": segment, "parent": parent})
        else:
            out.extend({"text": part, "parent": parent} for part in _pack(segment))
    result = []
    for i, pair in enumerate(out or [{"text": text, "parent": text}]):
        m = re.match(r"^ماده\s*([0-9۰-۹]+)", pair["text"])
        result.append({"text": pair["text"], "parent": pair["parent"],
                       "article": m.group(1) if m else None, "index": i})
    return result
