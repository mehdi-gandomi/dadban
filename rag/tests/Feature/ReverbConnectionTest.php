<?php

test('dev stack always starts reverb with a usable public endpoint', function () {
    $compose = file_get_contents(base_path('../docker-compose.yml'));
    $devCompose = file_get_contents(base_path('../docker-compose.dev.yml'));

    // Naming only app/queue/vite on the command line once left Reverb
    // stopped and the widget header stuck on "reconnecting": queue and
    // vite now depend on reverb, so any of them pulls it up. The public
    // host/port/scheme the browser dials are pinned explicitly instead
    // of falling back to the container-internal REVERB_HOST/PORT.
    expect($compose)->toContain('REVERB_PUBLIC_HOST: ${REVERB_PUBLIC_HOST:-127.0.0.1}')
        ->toContain('REVERB_PUBLIC_SCHEME: http')
        ->toContain("reverb:\n        condition: service_started")
        ->and($devCompose)->toContain("depends_on:\n      - app\n      - reverb");
});

test('dev entrypoint fills blank reverb key and secret once', function () {
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));

    // .env.example ships REVERB_APP_KEY/SECRET empty and Reverb rejects
    // every connection without them. Only app generates (shared dev bind
    // mount), the others wait, and the values are exported because the
    // compose env_file snapshot would otherwise keep the blank pair.
    expect($entrypoint)->toContain('reverb_env_ready()')
        ->toContain('random_bytes(32)')
        ->toContain('export REVERB_APP_KEY REVERB_APP_SECRET')
        ->toContain('Waiting for app service to generate local Reverb key/secret');
});

test('widget socket falls back to polling instead of reconnecting forever', function () {
    $socket = file_get_contents(resource_path('js/socket.js'));

    expect($socket)->toContain('if (!key || !host)')
        ->toContain("status('unavailable')")
        ->toContain('setInterval(() => { if (!subscribed) sync(); }, 5000)')
        ->toContain("subscription.bind('pusher:subscription_succeeded'")
        ->toContain("status('connected')")
        ->toContain("current === 'connected'");
});
