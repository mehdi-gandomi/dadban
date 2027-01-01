"""Optional Python knowledge worker (contract v3, internal only).

Laravel owns data/tenant/plans; worker is stateless. Chunking keeps
contract v2 shape; extract/embed/rerank/graph are v3 additions.
"""
import time
from fastapi import FastAPI
from fastapi.responses import JSONResponse
from pydantic import BaseModel

from chunker import CONTRACT as CHUNK_CONTRACT, _hazm, chunks
from worker_core import CONTRACT, WorkerError, embed, extract, graph_extract, rerank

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
class EmbedRequest(Envelope):
    texts: list[str]
class RerankRequest(Envelope):
    query: str
    candidates: list[str]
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
    return {"ok": True, "engine": "python", "contract": CONTRACT,
            "chunk_contract": CHUNK_CONTRACT, "hazm": _hazm is not None,
            "capabilities": ["chunk", "extract", "embed-local",
                             "rerank-local", "graph-extract"]}

@app.post("/chunk")
def chunk(req: ChunkRequest):
    return {"engine": "python", "contract": CHUNK_CONTRACT,
            "hazm": _hazm is not None, "chunks": chunks(req.text)}

@app.post("/extract")
def extract_ep(req: ExtractRequest):
    _guard(req, time.time())
    return {"ok": True, "contract": CONTRACT, **extract(req.filename, req.content_b64)}

@app.post("/embed")
def embed_ep(req: EmbedRequest):
    _guard(req, time.time())
    return {"ok": True, "contract": CONTRACT, **embed(req.texts)}

@app.post("/rerank")
def rerank_ep(req: RerankRequest):
    _guard(req, time.time())
    return {"ok": True, "contract": CONTRACT, **rerank(req.query, req.candidates)}

@app.post("/graph/extract")
def graph_ep(req: GraphRequest):
    _guard(req, time.time())
    return {"ok": True, "contract": CONTRACT, **graph_extract(req.chunks, req.profile)}
