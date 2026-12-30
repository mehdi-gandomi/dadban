#!/bin/sh
# Vite dev server for docker-compose.dev.yml: style/JS changes apply via
# HMR from the bind-mounted source, no image rebuild and no npm on Windows.
set -e
cd /var/www/html
sh docker/vite-install.sh
# A stale public/hot makes every @vite page point at a dead dev server;
# remove it when this service stops so the built manifest takes over.
trap 'rm -f public/hot; kill $vite_pid 2>/dev/null || true; exit 0' TERM INT
npm run dev &
vite_pid=$!
wait $vite_pid
