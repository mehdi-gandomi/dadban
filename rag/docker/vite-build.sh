#!/bin/sh
# One-shot production frontend build into the bind-mounted public/build
# (manifest included), without rebuilding the Docker image.
set -e
cd /var/www/html
sh docker/vite-install.sh
npm run build
rm -f public/hot
echo "Frontend build done: public/build/manifest.json"
