# syntax=docker/dockerfile:1
# Dadban (Laravel 13 / PHP 8.4) - local & server image
# Assets: glibc Node (not alpine/musl). package-lock.json was generated on
# Windows; npm ci there skips rolldown's optional native bindings for other
# platforms (known npm optional-dependencies bug), so `vite build` failed
# with "Cannot find module @rolldown/binding-linux-x64-gnu" even with
# --include=optional. Fix: after npm ci, explicitly install the Linux
# redis PECL extension is pinned (6.2.0, PHP 8.4 compatible) so a
# transient "No releases available for package pecl.php.net/redis" or a
# surprise major release cannot break the build.
# binding at exactly the rolldown version recorded in the lockfile.
# PHP extensions: pcntl provides SIGINT/SIGTERM handling required by
# Laravel Reverb (and used by queue workers for graceful shutdown);
# sockets is required by Reverb's underlying event loop. Without pcntl
# Reverb crashes with: Undefined constant "...\SIGINT".
FROM node:22-bookworm-slim AS assets
# Download caches (apt/npm/composer) are BuildKit cache mounts: they survive
# layer invalidation, so adding one system package no longer re-downloads
# every .deb. Set DADBAN_BUILD_CACHE=0 to not use or keep them (the RUN
# steps clear the mounts before and after installing).
ARG DADBAN_BUILD_CACHE=1
WORKDIR /app
COPY package.json package-lock.json ./
RUN --mount=type=cache,id=dadban-npm,target=/root/.npm,sharing=locked \
    if [ "$DADBAN_BUILD_CACHE" = "0" ]; then rm -rf /root/.npm/*; fi \
    && npm ci --include=optional \
    && ROLLDOWN_VERSION=$(node -p "require('./package-lock.json').packages['node_modules/rolldown'].version") \
    && case "$(uname -m)" in \
         x86_64) BINDING=@rolldown/binding-linux-x64-gnu ;; \
         aarch64|arm64) BINDING=@rolldown/binding-linux-arm64-gnu ;; \
         *) echo "Unsupported arch: $(uname -m)" && exit 1 ;; \
       esac \
    && npm install --no-save --include=optional "$BINDING@$ROLLDOWN_VERSION" \
    && if [ "$DADBAN_BUILD_CACHE" = "0" ]; then rm -rf /root/.npm/*; fi
COPY . .
RUN npm run build

FROM php:8.4-cli
ARG DADBAN_BUILD_CACHE=1
# docker-clean in the base image deletes downloaded .deb files after every
# apt run, which would defeat the cache mount; remove it. The lists and
# archives live only in the cache mounts, never in the final image, so no
# rm of /var/lib/apt/lists is needed (it would empty the cache instead).
RUN --mount=type=cache,id=dadban-apt,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,id=dadban-apt-lists,target=/var/lib/apt/lists,sharing=locked \
    rm -f /etc/apt/apt.conf.d/docker-clean \
    && if [ "$DADBAN_BUILD_CACHE" = "0" ]; then rm -rf /var/cache/apt/* /var/lib/apt/lists/*; fi \
    && apt-get update && apt-get install -y --no-install-recommends \
        git unzip postgresql-client libzip-dev libxml2-dev libsqlite3-dev libpq-dev libicu-dev libonig-dev poppler-utils tesseract-ocr tesseract-ocr-fas ffmpeg \
    && docker-php-ext-install pdo_sqlite pdo_pgsql mbstring xml zip intl bcmath pcntl sockets \
    && pecl install redis-6.2.0 && docker-php-ext-enable redis \
    && if [ "$DADBAN_BUILD_CACHE" = "0" ]; then rm -rf /var/cache/apt/* /var/lib/apt/lists/*; fi
# poppler (pdftotext/pdftoppm) + tesseract fas: Persian law PDFs are
# CID-encoded or scanned; without these, extraction finds no text.
# ffmpeg: video knowledge (audio, scene cuts, key frames). Knowledge uploads
# promise up to 20 files x 10MB and one 200MB video; PHP defaults (2M/8M)
# rejected real law PDFs before Livewire validation ever ran.
RUN printf 'upload_max_filesize=210M\npost_max_size=460M\nmemory_limit=512M\n' > /usr/local/etc/php/conf.d/dadban-uploads.ini
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# Pin Composer's home/cache so the cache mount below is always the
# directory Composer actually reads, whatever HOME the base image sets.
ENV COMPOSER_HOME=/root/.composer \
    COMPOSER_CACHE_DIR=/root/.cache/composer
WORKDIR /var/www/html
# Dependencies BEFORE the source copy: this layer is keyed only by
# composer.json/lock, so a code change no longer invalidates it and
# re-runs `composer install` (which re-downloaded every package on
# every build). Scripts/autoloader need the app code, so they run in
# the layer after COPY below; that layer downloads nothing.
COPY composer.json composer.lock ./
RUN --mount=type=cache,id=dadban-composer,target=/root/.cache/composer,sharing=locked \
    if [ "$DADBAN_BUILD_CACHE" = "0" ]; then rm -rf /root/.cache/composer/*; fi \
    && composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader \
    && if [ "$DADBAN_BUILD_CACHE" = "0" ]; then rm -rf /root/.cache/composer/*; fi
COPY . .
COPY --from=assets /app/public/build ./public/build
# Dev bind mount (docker-compose.dev.yml) hides ./public/build behind the
# host tree, which has no build until `npm run build` runs on Windows:
# the widget then 500s with "Vite manifest not found". Keep a second copy
# outside the bind mount; the entrypoint restores it when manifest is absent.
COPY --from=assets /app/public/build /opt/dadban-public-build
RUN rm -f bootstrap/cache/packages.php bootstrap/cache/services.php bootstrap/cache/config.php bootstrap/cache/routes-v7.php bootstrap/cache/events.php \
    && composer dump-autoload --optimize --no-interaction \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs database \
    && chmod -R ug+rwX storage database
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh
EXPOSE 8077 8087
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8077/') === false ? 1 : 0);" || exit 1
ENTRYPOINT ["entrypoint.sh"]
CMD ["app"]
