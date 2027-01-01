<?php

test('stale vite hot file is dropped so pages use the built manifest', function () {
    $hot = public_path('hot');
    $backup = is_file($hot) ? file_get_contents($hot) : null;

    try {
        file_put_contents($hot, 'http://localhost:5174');
        touch($hot, time() - 3600);

        (new \App\Providers\AppServiceProvider(app()))->boot();

        expect(is_file($hot))->toBeFalse();
    } finally {
        if ($backup !== null) {
            file_put_contents($hot, $backup);
        } elseif (is_file($hot)) {
            unlink($hot);
        }
    }
});

test('fresh vite hot file is kept while the dev server heartbeats', function () {
    $hot = public_path('hot');
    $backup = is_file($hot) ? file_get_contents($hot) : null;

    try {
        file_put_contents($hot, 'http://localhost:5174');
        touch($hot);

        (new \App\Providers\AppServiceProvider(app()))->boot();

        expect(is_file($hot))->toBeTrue();
    } finally {
        if ($backup !== null) {
            file_put_contents($hot, $backup);
        } elseif (is_file($hot)) {
            unlink($hot);
        }
    }
});

test('vite dev server heartbeats the hot file and entrypoint restores the build', function () {
    expect(file_get_contents(base_path('vite.config.js')))->toContain('dadban-hot-heartbeat')
        ->and(file_get_contents(base_path('docker/entrypoint.sh')))->toContain('/opt/dadban-public-build');
});

test('widget never loads file urls as media', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));

    expect($widget)->toContain('safeMediaUrl(media.video_url)')
        ->and($widget)->toContain('safeMediaUrl(media.image_url)')
        ->and($widget)->not->toContain('v.src=media.video_url')
        ->and($widget)->not->toContain('big.src=media.image_url');
});

test('socket script loads from the built manifest, never from the vite dev server', function () {
    $manifestPath = public_path('build/manifest.json');
    $hot = public_path('hot');
    $manifestBackup = is_file($manifestPath) ? file_get_contents($manifestPath) : null;
    $hotBackup = is_file($hot) ? file_get_contents($hot) : null;

    try {
        @mkdir(dirname($manifestPath), 0777, true);
        file_put_contents($manifestPath, json_encode([
            'resources/js/socket.js' => ['file' => 'assets/socket-test123.js'],
        ]));
        // Even a fresh hot file pointing at a dev server must be ignored.
        file_put_contents($hot, 'http://localhost:5174');
        touch($hot);

        $bot = new \App\Models\LegalSetting;
        $bot->id = 1;
        $html = view('socket', ['bot' => $bot])->render();

        expect($html)->toContain('/build/assets/socket-test123.js')
            ->and($html)->not->toContain('5174')
            ->and(file_get_contents(resource_path('views/socket.blade.php')))
            ->not->toContain("@vite('resources/js/socket.js')");
    } finally {
        if ($manifestBackup !== null) {
            file_put_contents($manifestPath, $manifestBackup);
        } elseif (is_file($manifestPath)) {
            unlink($manifestPath);
        }
        if ($hotBackup !== null) {
            file_put_contents($hot, $hotBackup);
        } elseif (is_file($hot)) {
            unlink($hot);
        }
    }
});

test('widget connection status is a blinking dot, not text', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    $socket = file_get_contents(resource_path('js/socket.js'));

    expect($widget)->toContain('id="live" class="connecting"')
        ->and($widget)->toContain('@keyframes liveBlink')
        ->and($widget)->toContain('#live.connected{background:#2ecc71')
        ->and($widget)->not->toContain("el('live').textContent")
        ->and($socket)->toContain("status('connected')")
        ->and($socket)->toContain("status('connecting')");
});
