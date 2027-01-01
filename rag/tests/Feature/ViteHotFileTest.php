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
