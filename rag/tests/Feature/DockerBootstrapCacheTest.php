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
