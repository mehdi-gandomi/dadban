<?php

test('tinyasr starts automatically with app and downloads its model once', function () {
    $compose = file_get_contents(base_path('../docker-compose.yml'));
    $ensure = file_get_contents(base_path('../voice/ensure-tinyasr.mjs'));

    // Regression: tinyasr used to sit behind --profile voice while the
    // widget defaulted to it, so a normal dev run returned 503 on voice.
    expect($compose)->toContain("tinyasr:\n        condition: service_healthy")
        ->toContain('node ensure-tinyasr.mjs && exec node tinyasr_server.mjs')
        ->toContain('STT_PROVIDER: ${STT_PROVIDER:-tinyasr}')
        ->toContain('TINYASR_URL: ${TINYASR_URL:-http://tinyasr:9093/transcribe}')
        ->not->toContain("tinyasr:\n    profiles:");
    expect($ensure)->toContain('TinyASR files ready')
        ->toContain('existsSync(path) && statSync(path).size > 0');
});
