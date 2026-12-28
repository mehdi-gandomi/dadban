"""Optional Python indexer worker for dadban.

Only chunking/normalization lives here; embedding, progress, storage and
notifications stay in Laravel, so both engines share one contract:
POST /chunk {text} -> {engine, hazm, chunks:[{text, article, index}]}
"""
from fastapi import FastAPI
from pydantic import BaseModel

from chunker import _hazm, chunks

app = FastAPI(title="dadban-indexer")


class ChunkRequest(BaseModel):
    text: str


@app.get("/health")
def health():
    return {"ok": True, "engine": "python", "hazm": _hazm is not None}


@app.post("/chunk")
def chunk(req: ChunkRequest):
    return {"engine": "python", "hazm": _hazm is not None, "chunks": chunks(req.text)}
