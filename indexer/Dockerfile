FROM python:3.12-slim
WORKDIR /indexer
# MinerU (light Basic tier) installs by default; opt out only with
# INSTALL_MINERU=0. Pip downloads are BuildKit-cached, so rebuilds do
# not re-download the package. Heavier tiers download only from panel.
# Downloads retry with a long timeout so a short network drop does not
# break the worker build; the pip cache mount keeps finished downloads.
ARG INSTALL_HAZM=0
ARG INSTALL_MINERU=1
ARG MINERU_VERSION=>=4.0,<5
ENV PIP_DEFAULT_TIMEOUT=120 PIP_RETRIES=10
COPY requirements.txt .
RUN --mount=type=cache,target=/root/.cache/pip,id=dadban-pip,sharing=locked \
    install() { \
      attempt=1; \
      until pip install --retries 10 --timeout 120 "$@"; do \
        if [ "$attempt" -ge 5 ]; then return 1; fi; \
        echo "pip install failed (attempt $attempt/5), retrying..."; \
        sleep $((attempt * 10)); \
        attempt=$((attempt + 1)); \
      done; \
    }; \
    install -r requirements.txt \
 && if [ "$INSTALL_HAZM" = "1" ]; then install hazm; fi \
 && if [ "$INSTALL_MINERU" = "1" ]; then install "mineru$MINERU_VERSION"; fi
COPY chunker.py worker_core.py engine.py main.py pilot.py ./
ENV MINERU_ENABLED=1 MINERU_TIER=basic MINERU_HOME=/mineru-cache
RUN mkdir -p /mineru-cache
EXPOSE 8091
CMD ["uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8091"]
