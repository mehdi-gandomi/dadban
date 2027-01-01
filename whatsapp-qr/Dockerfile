FROM golang:1.27-bookworm AS build
WORKDIR /src
COPY . .
RUN go mod tidy && CGO_ENABLED=1 go build -trimpath -o /whatsapp-qr .

FROM debian:bookworm-slim
RUN apt-get update && apt-get install -y --no-install-recommends ca-certificates curl && rm -rf /var/lib/apt/lists/*
COPY --from=build /whatsapp-qr /usr/local/bin/whatsapp-qr
ENV WHATSAPP_QR_ADDR=:8092 WHATSAPP_QR_DATA=/data
VOLUME ["/data"]
EXPOSE 8092
CMD ["whatsapp-qr"]
