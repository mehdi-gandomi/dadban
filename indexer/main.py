"""Python knowledge worker (contract v4, internal only).

Laravel owns data/tenant/plans/panel; worker is stateless. Spec:
docs/engine-spec-fa.md. Every call carries organization_id, bot_id,
cost_cap and deadline_ms; failures return a precise Persian message so
Laravel can fall back to its own path.
"""
import time
from fastapi import FastAPI
from fastapi.responses import JSONResponse
from pydantic import BaseModel

from chunker import CONTRACT as CHUNK_CONTRACT, _hazm, chunks
from engine import download_mineru_model, extract_document, mineru_status, search
from worker_core import CONTRACT, WorkerError, embed, embed_provider, graph_extract, rerank

app = FastAPI(title="danagoo-indexer")

class Envelope(BaseModel):
    organization_id: int = 0
    bot_id: int = 0
    cost_cap: float = 0
    deadline_ms: int = 30000

class ChunkRequest(Envelope):
    text: str
class ExtractRequest(Envelope):
    filename: str
    content_b64: str
    engine: str = "auto"
    mineru_tier: str = "basic"
    mineru_enabled: bool = True
class EmbedRequest(Envelope):
    texts: list[str]
    # provider = OpenAI-compatible service chosen in the panel (AvalAI,
    # Hormouz, OpenAI, custom). Key arrives per request over the internal
    # network only and is never stored or echoed back.
    mode: str = "local"
    provider: str = "custom"
    base_url: str | None = None
    model: str | None = None
    api_key: str | None = None
    dimensions: int | None = None
    retries: int = 2
    backoff_ms: int = 1000
    price_per_1k: float = 0
class RerankRequest(Envelope):
    query: str
    candidates: list[str]
class SearchRequest(Envelope):
    query: str
    candidates: list[dict]
    query_embedding: list[float] | None = None
    limit: int = 8
    threshold: float = 0.45
    hybrid: bool = True
    rerank: bool = True
class GraphRequest(Envelope):
    chunks: list[str]
    profile: str = "generic"

def _guard(env: Envelope, started: float):
    if env.organization_id <= 0 or env.bot_id <= 0:
        raise WorkerError("tenant_required", "شناسهٔ سازمان و ربات لازم است.")
    if (time.time() - started) * 1000 > max(1000, env.deadline_ms):
        raise WorkerError("deadline", "مهلت پردازش تمام شد؛ مسیر لاراول استفاده می‌شود.")

@app.exception_handler(WorkerError)
async def worker_error(_, exc: WorkerError):
    return JSONResponse(status_code=422, content={
        "ok": False, "code": exc.code, "message_fa": exc.message_fa,
        "contract": CONTRACT})

@app.get("/health")
def health():
    mineru = mineru_status()
    return {"ok": True, "engine": "python", "contract": CONTRACT,
            "chunk_contract": CHUNK_CONTRACT, "hazm": _hazm is not None,
            "mineru": mineru,
            "capabilities": ["chunk", "extract", "embed-local", "embed-provider", "rerank-local",
                             "search-hybrid", "graph-extract"]
                            + (["mineru"] if mineru["installed"] else [])}

class MineruDownloadRequest(BaseModel):
    tier: str = "basic"

@app.post("/mineru/download")
def mineru_download_ep(req: MineruDownloadRequest):
    return {"ok": True, "contract": CONTRACT, "mineru": download_mineru_model(req.tier)}

@app.post("/chunk")
def chunk(req: ChunkRequest):
    if req.organization_id or req.bot_id:
        _guard(req, time.time())
    return {"ok": True, "engine": "python", "contract": CONTRACT,
            "chunk_contract": CHUNK_CONTRACT, "hazm": _hazm is not None,
            "chunks": chunks(req.text)}

@app.post("/extract")
def extract_ep(req: ExtractRequest):
    started = time.time(); _guard(req, started)
    result = extract_document(req.filename, req.content_b64, req.engine,
                              req.mineru_tier, req.deadline_ms, req.mineru_enabled)
    _guard(req, started)
    return {"ok": True, "contract": CONTRACT, "estimated_cost": 0, **result}

@app.post("/embed")
def embed_ep(req: EmbedRequest):
    started = time.time(); _guard(req, started)
    result = (embed_provider(req.texts, req.base_url, req.model, req.api_key,
                             req.dimensions, max(5, req.deadline_ms // 1000), req.provider,
                             req.retries, req.backoff_ms, req.cost_cap,
                             req.price_per_1k, f"{req.organization_id}:{req.bot_id}")
              if req.mode == "provider" else embed(req.texts))
    _guard(req, started)
    return {"ok": True, "contract": CONTRACT, "estimated_cost": 0, **result}

@app.post("/rerank")
def rerank_ep(req: RerankRequest):
    started = time.time(); _guard(req, started)
    result = rerank(req.query, req.candidates); _guard(req, started)
    return {"ok": True, "contract": CONTRACT, "estimated_cost": 0, **result}

@app.post("/search")
def search_ep(req: SearchRequest):
    started = time.time(); _guard(req, started)
    result = search(req.query, req.candidates, req.query_embedding,
                    req.limit, req.threshold, req.hybrid, req.rerank)
    _guard(req, started)
    return {"ok": True, "contract": CONTRACT, "estimated_cost": 0, **result}

@app.post("/graph/extract")
def graph_ep(req: GraphRequest):
    started = time.time(); _guard(req, started)
    result = graph_extract(req.chunks, req.profile); _guard(req, started)
    return {"ok": True, "contract": CONTRACT, "estimated_cost": 0, **result}
