FROM python:3.12-slim
WORKDIR /indexer
# hazm is optional: build with --build-arg INSTALL_HAZM=1 for its
# normalizer; default image stays lean and uses built-in rules.
ARG INSTALL_HAZM=0
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt \
 && if [ "$INSTALL_HAZM" = "1" ]; then pip install --no-cache-dir hazm; fi
COPY chunker.py main.py .
EXPOSE 8091
CMD ["uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8091"]
