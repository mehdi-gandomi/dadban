FROM python:3.12-slim
WORKDIR /indexer
# Optional engines, chosen at build time; toggling at runtime is in the
# panel (docs/engine-spec-fa.md). MinerU is large (~700MB) so it is opt-in:
#   docker compose build --build-arg INSTALL_MINERU=1 indexer
ARG INSTALL_HAZM=0
ARG INSTALL_MINERU=0
ARG MINERU_VERSION=>=4.0,<5
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt \
 && if [ "$INSTALL_HAZM" = "1" ]; then pip install --no-cache-dir hazm; fi \
 && if [ "$INSTALL_MINERU" = "1" ]; then pip install --no-cache-dir "mineru$MINERU_VERSION"; fi
COPY chunker.py worker_core.py engine.py main.py pilot.py ./
ENV MINERU_ENABLED=1 MINERU_TIER=flash
EXPOSE 8091
CMD ["uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8091"]
