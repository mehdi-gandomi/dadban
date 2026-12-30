<?php

test('docker entrypoint drops stale package discovery cache before artisan', function () {
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

    // Host bootstrap/cache can reference dev-only Laravel Boost, absent from
    // the --no-dev image vendor; it must be removed before any artisan call.
    expect(strpos($entrypoint, 'rm -f bootstrap/cache/packages.php'))
        ->toBeLessThan(strpos($entrypoint, 'php artisan'));
});

test('docker build context excludes host bootstrap cache and pins redis', function () {
    expect(file_get_contents(base_path('.dockerignore')))->toContain('bootstrap/cache/*')
        ->and(file_get_contents(base_path('Dockerfile')))->toContain('pecl install redis-6.2.0');
});

test('docker web server keeps compose environment via serve no-reload', function () {
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

    // Without --no-reload, Laravel 13 ServeCommand strips the compose
    // environment from the web process and requests fall back to rag/.env
    // (sqlite + database sessions): 500 on the sessions table in Docker.
    // A stale host config cache pins those same values, so it is dropped
    // before any artisan call too.
    expect($entrypoint)->toContain('artisan serve --host=0.0.0.0 --port=8077 --no-reload')
        ->and(strpos($entrypoint, 'bootstrap/cache/config.php'))
        ->toBeLessThan(strpos($entrypoint, 'php artisan'));
});

test('docker compose pins pgsql and redis drivers for every service', function () {
    $compose = file_get_contents(base_path('../docker-compose.yml'));
    $devCompose = file_get_contents(base_path('../docker-compose.dev.yml'));

    // The shared anchor carries the drivers and all four services merge it,
    // so app/queue/reverb/scheduler cannot drift back to sqlite/database.
    expect($compose)->toContain('DB_CONNECTION: pgsql')
        ->toContain('SESSION_DRIVER: redis')
        ->toContain('CACHE_STORE: redis')
        ->toContain('QUEUE_CONNECTION: redis')
        ->and(substr_count($compose, '<<: *dadban'))->toBeGreaterThanOrEqual(4)
        // Dev mode runs the bind-mounted entrypoint, so entrypoint fixes
        // apply with a plain `up` and no image rebuild.
        ->and($devCompose)->toContain('/var/www/html/docker/entrypoint.sh');
});

test('docker image installs pcntl and sockets for reverb signal handling', function () {
    // Reverb references SIGINT from pcntl and needs sockets for its event
    // loop; queue workers also use pcntl for graceful shutdown signals.
    expect(file_get_contents(base_path('Dockerfile')))
        ->toContain('docker-php-ext-install')
        ->toContain('pcntl')
        ->toContain('sockets');
});

test('pgadmin required password cannot break a normal compose up', function () {
    $compose = file_get_contents(base_path('../docker-compose.yml'));
    $pgadmin = file_get_contents(base_path('../docker-compose.pgadmin.yml'));

    // Compose interpolates required variables even for inactive profiles,
    // so pgAdmin lives in its own file: a normal `up` needs no
    // PGADMIN_PASSWORD, and only the pgAdmin file demands it.
    expect($compose)->not->toContain('PGADMIN_PASSWORD')
        ->and($pgadmin)->toContain('PGADMIN_PASSWORD:?');
});

test('no volume hides database migrations from image or bind mount', function () {
    $compose = file_get_contents(base_path('../docker-compose.yml'));
    $devCompose = file_get_contents(base_path('../docker-compose.dev.yml'));
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

    // A named volume over database/ froze migrations at the volume's age:
    // new migration files existed on the host but not in the container, so
    // migrate said "Nothing to migrate" while ai_services was missing.
    // The SQLite volume mounts only on the data-only subdirectory.
    expect($compose)->not->toContain('dadban-db:/var/www/html/database'."\n")
        ->and($devCompose)->not->toContain('dadban-db:/var/www/html/database'."\n")
        ->and($compose)->toContain('dadban-db:/var/www/html/database/sqlite-data')
        ->and($devCompose)->toContain('./rag:/var/www/html')
        ->and($entrypoint)->toContain('database/sqlite-data/database.sqlite');
});

test('dev services each get a private bootstrap cache tmpfs', function () {
    $devCompose = file_get_contents(base_path('../docker-compose.dev.yml'));

    // app/queue/reverb/scheduler share the bind-mounted source in dev;
    // a shared bootstrap/cache lets one entrypoint delete packages.php
    // while another service is requiring it. tmpfs is per-container.
    expect($devCompose)->toContain('tmpfs:')
        ->toContain('/var/www/html/bootstrap/cache');
});

test('only app installs composer dependencies and others wait for vendor', function () {
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));
    $devCompose = file_get_contents(base_path('../docker-compose.dev.yml'));

    // All four services once ran composer install concurrently into the
    // shared dev vendor volume, corrupting each other's downloads
    // ("truncated or corrupt") and pulling dev-only sebastian/* packages.
    // Now only app installs (flock + marker with lock hash), the rest
    // wait, installs are --no-dev unless explicitly opted in, and the
    // Composer cache lives on a persistent volume for safe retries.
    expect($entrypoint)->toContain('if [ "$1" = "app" ]; then')
        ->toContain('flock 9')
        ->toContain('vendor/.dadban-lock-hash')
        ->toContain('Waiting for app service to install Composer dependencies')
        ->toContain('composer_dev_flag="--no-dev"')
        ->toContain('DADBAN_COMPOSER_DEV')
        ->and(substr_count($entrypoint, 'until composer install'))->toBe(1)
        ->and($devCompose)->toContain('dadban-composer-cache:/tmp/composer-cache')
        ->toContain('COMPOSER_CACHE_DIR: /tmp/composer-cache');
});

test('docker build keeps download caches in buildkit mounts with an off switch', function () {
    $dockerfile = file_get_contents(base_path('Dockerfile'));
    $compose = file_get_contents(base_path('../docker-compose.yml'));

    // Cache mounts survive layer invalidation: adding one apt package must
    // not re-download every .deb, and npm/composer downloads are reused.
    // docker-clean would delete the .deb cache after each apt run, and an
    // rm of the lists would empty the mount instead of the image.
    expect($dockerfile)->toContain('# syntax=docker/dockerfile:1')
        ->toContain('--mount=type=cache,id=dadban-apt,target=/var/cache/apt,sharing=locked')
        ->toContain('--mount=type=cache,id=dadban-apt-lists,target=/var/lib/apt/lists,sharing=locked')
        ->toContain('--mount=type=cache,id=dadban-npm,target=/root/.npm,sharing=locked')
        ->toContain('--mount=type=cache,id=dadban-composer,target=/root/.cache/composer,sharing=locked')
        ->toContain('rm -f /etc/apt/apt.conf.d/docker-clean')
        ->not->toContain('rm -rf /var/lib/apt/lists/*'."\n")
        // Packages and behaviour are unchanged by the cache mounts.
        ->toContain('poppler-utils tesseract-ocr tesseract-ocr-fas ffmpeg')
        // No GD: sample images are ready-made repo assets, so the image
        // needs no extra download/rebuild for them.
        ->not->toContain('libpng-dev')
        ->not->toContain('docker-php-ext-configure gd')
        ->toContain('pecl install redis-6.2.0')
        ->toContain('npm ci --include=optional')
        ->toContain('composer install --no-dev')
        // Off switch: default on in both stages, compose passes it from the
        // environment, and 0 clears every download cache before and after
        // installing so nothing is used or kept.
        ->and(substr_count($dockerfile, 'ARG DADBAN_BUILD_CACHE=1'))->toBe(2)
        ->and(substr_count($dockerfile, '"$DADBAN_BUILD_CACHE" = "0"'))->toBe(6)
        ->and($compose)->toContain('DADBAN_BUILD_CACHE: ${DADBAN_BUILD_CACHE:-1}');
});

test('dev bind mount restores vite build when host manifest is missing', function () {
    $dockerfile = file_get_contents(base_path('Dockerfile'));
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

    // The dev bind mount hides the image public/build behind the host tree;
    // without a host `npm run build` the widget 500s with
    // "Vite manifest not found". The image keeps a copy outside the bind
    // mount and the entrypoint restores it only when the manifest is absent,
    // so a host build (npm run dev) always wins.
    expect($dockerfile)->toContain('COPY --from=assets /app/public/build /opt/dadban-public-build')
        ->and($entrypoint)->toContain('[ ! -f public/build/manifest.json ]')
        ->toContain('/opt/dadban-public-build/manifest.json')
        ->toContain('cp -a /opt/dadban-public-build/. public/build/');
});

test('dev compose runs vite dev service with hmr on bind-mounted source', function () {
    $devCompose = file_get_contents(base_path('../docker-compose.dev.yml'));
    $viteConfig = file_get_contents(base_path('vite.config.js'));
    $viteScript = file_get_contents(base_path('docker/vite-dev.sh'));

    // Style/JS changes must apply instantly in dev without rebuilding the
    // image: a Vite dev service watches the bind-mounted source (polling,
    // because events do not cross the Windows NTFS mount) and serves HMR.
    // node_modules stays on a volume so Windows native bindings never leak
    // in, and stopping vite removes public/hot so the built manifest
    // takes over instead of pointing at a dead dev server.
    expect($devCompose)->toContain('vite:')
        ->toContain('image: node:22-bookworm-slim')
        ->toContain('VITE_USE_POLLING: "1"')
        ->toContain('dadban-node-modules:/var/www/html/node_modules')
        ->toContain('/var/www/html/docker/vite-dev.sh')
        ->and($viteConfig)->toContain('usePolling')
        ->toContain('clientPort')
        ->and($viteScript)->toContain('npm run dev')
        ->toContain('rm -f public/hot');
});
