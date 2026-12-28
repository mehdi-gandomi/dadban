<?php

use App\Models\AiService;
use App\Models\LegalSetting;
use App\Services\LegalAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('openwebui panel service answers from its own knowledge with zero local sources', function () {
    Http::fake(['host.docker.internal:3090/*' => Http::response([
        'choices' => [['message' => ['content' => 'اگر متهم قبل از صدور حکم مبتلا به جنون شود، تعقیب متوقف می‌شود. منبع: قانون آیین دادرسی کیفری']]],
    ])]);
    $service = AiService::create([
        'name' => 'OpenWebUI', 'type' => 'openwebui',
        'base_url' => 'http://host.docker.internal:3090/api',
        'api_key' => 'panel-secret', 'enabled' => true,
    ]);
    $bot = LegalSetting::create([
        'name' => 'دادبان ۲', 'provider' => 'custom',
        'chat_service_id' => $service->id, 'model' => 'dadban2',
        'stream' => false, 'dadras' => false,
    ]);

    $result = app(LegalAnswer::class)->answer('اگه متهم قبل از صدور حکم مبتلا به جنون بشه چی میشه؟', true, $bot);

    expect($result['body'])->toContain('تعقیب متوقف می‌شود')
        ->and($result['body'])->not->toContain('منبع کافی پیدا نکردم');
    Http::assertSent(fn ($request) => $request->url() === 'http://host.docker.internal:3090/api/chat/completions'
        && $request['model'] === 'dadban2'
        && $request->hasHeader('Authorization', 'Bearer panel-secret'));
});

test('other custom service types stay gated by local sources', function () {
    Http::fake(['*' => Http::response([
        'choices' => [['message' => ['content' => 'نباید صدا زده شود']]],
    ])]);
    $service = AiService::create([
        'name' => 'AvalAI', 'type' => 'avalai',
        'base_url' => 'https://api.avalai.ir/v1',
        'api_key' => 'panel-secret', 'enabled' => true,
    ]);
    $bot = LegalSetting::create([
        'name' => 'دادبان', 'provider' => 'custom',
        'chat_service_id' => $service->id, 'model' => 'gpt-4o-mini',
        'stream' => false, 'dadras' => false,
    ]);

    $result = app(LegalAnswer::class)->answer('اگه متهم قبل از صدور حکم مبتلا به جنون بشه چی میشه؟', true, $bot);

    expect($result['body'])->toContain('منبع کافی پیدا نکردم');
    Http::assertNothingSent();
});

test('host url resolution supports both spellings in both run modes', function () {
    // Docker: saved localhost/127.0.0.1 becomes host.docker.internal.
    expect(\App\Services\HostUrl::resolve('http://localhost:3090/api', true))->toBe('http://host.docker.internal:3090/api')
        ->and(\App\Services\HostUrl::resolve('http://127.0.0.1:11434/v1', true))->toBe('http://host.docker.internal:11434/v1')
        ->and(\App\Services\HostUrl::resolve('http://host.docker.internal:3090/api', true))->toBe('http://host.docker.internal:3090/api')
        // Native Windows: host.docker.internal becomes localhost.
        ->and(\App\Services\HostUrl::resolve('http://host.docker.internal:3090/api', false))->toBe('http://localhost:3090/api')
        ->and(\App\Services\HostUrl::resolve('http://localhost:3090/api', false))->toBe('http://localhost:3090/api')
        // Remote and compose service names pass through untouched.
        ->and(\App\Services\HostUrl::resolve('https://api.avalai.ir/v1', true))->toBe('https://api.avalai.ir/v1')
        ->and(\App\Services\HostUrl::resolve('http://openwebui:8080/api', true))->toBe('http://openwebui:8080/api')
        ->and(\App\Services\HostUrl::resolve(null, true))->toBeNull();
});

test('localhost service url reaches host gateway when running in docker', function () {
    putenv('DADBAN_IN_DOCKER=1');
    $_ENV['DADBAN_IN_DOCKER'] = '1';
    $_SERVER['DADBAN_IN_DOCKER'] = '1';
    Http::fake(['host.docker.internal:3090/*' => Http::response([
        'choices' => [['message' => ['content' => 'پاسخ از dadban2']]],
    ])]);
    $service = AiService::create([
        'name' => 'OpenWebUI', 'type' => 'openwebui',
        'base_url' => 'http://localhost:3090/api',
        'api_key' => 'panel-secret', 'enabled' => true,
    ]);
    $bot = LegalSetting::create([
        'name' => 'دادبان ۲', 'provider' => 'custom',
        'chat_service_id' => $service->id, 'model' => 'dadban2',
        'stream' => false, 'dadras' => false,
    ]);

    $result = app(LegalAnswer::class)->answer('سؤال تست', true, $bot);

    expect($result['body'])->toContain('پاسخ از dadban2');
    Http::assertSent(fn ($request) => $request->url() === 'http://host.docker.internal:3090/api/chat/completions');
    putenv('DADBAN_IN_DOCKER');
    unset($_ENV['DADBAN_IN_DOCKER'], $_SERVER['DADBAN_IN_DOCKER']);
});

test('provider url guard allows private LAN http and blocks public http and metadata', function () {
    $allowed = [
        'http://192.168.1.101:3090/api', // Windows LAN IP from Docker (Kiri gateway unreachable)
        'http://192.168.80.1:3090/api',
        'http://10.190.215.171:3090/api',
        'http://172.16.0.5:11434/v1',
        'http://172.31.255.254:11434/v1',
        'http://localhost:3090/api',
        'http://127.0.0.1:3090/api',
        'http://host.docker.internal:3090/api',
        'http://openwebui:8080/api',
        'https://api.avalai.ir/v1',
        'https://203.0.113.10/v1',
    ];
    foreach ($allowed as $url) {
        expect(\App\Services\HostUrl::isAllowedProviderUrl($url))->toBeTrue($url);
    }
    $blocked = [
        'http://203.0.113.10/v1', // public HTTP
        'http://api.example.com/v1', // public hostname HTTP
        'http://172.32.0.1:11434/v1', // just outside 172.16/12
        'http://169.254.169.254/latest/meta-data/', // cloud metadata
        'https://169.254.169.254/latest/meta-data/',
        'http://metadata.google.internal/computeMetadata/v1/',
        'http://[fe80::1]:3090/api',
        'ftp://192.168.1.101:3090/api',
        'not-a-url',
        '',
        null,
    ];
    foreach ($blocked as $url) {
        expect(\App\Services\HostUrl::isAllowedProviderUrl($url))->toBeFalse((string) $url);
    }
});

test('openwebui service on a private LAN ip answers through the panel service path', function () {
    Http::fake(['192.168.1.101:3090/*' => Http::response([
        'choices' => [['message' => ['content' => 'پاسخ از dadban2 روی LAN']]],
    ])]);
    $service = AiService::create([
        'name' => 'OpenWebUI', 'type' => 'openwebui',
        'base_url' => 'http://192.168.1.101:3090/api',
        'api_key' => 'panel-secret', 'enabled' => true,
    ]);
    $bot = LegalSetting::create([
        'name' => 'دادبان ۲', 'provider' => 'custom',
        'chat_service_id' => $service->id, 'model' => 'dadban2',
        'stream' => false, 'dadras' => false,
    ]);

    $result = app(LegalAnswer::class)->answer('سؤال تست', true, $bot);

    expect($result['body'])->toContain('پاسخ از dadban2 روی LAN');
    Http::assertSent(fn ($request) => $request->url() === 'http://192.168.1.101:3090/api/chat/completions');
});
