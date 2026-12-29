<?php

use App\Models\AiService;
use App\Models\LegalSetting;
use App\Services\LegalAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

// These panel-service tests simulate dadban running in Docker (the real
// setup), where a saved host.docker.internal address must stay as-is.
// Without pinning this, CI (not in Docker) rewrites it to localhost in
// HostUrl::resolve(), the Http::fake() pattern never matches, and the
// request escapes to a real localhost:3090 that does not exist there.
beforeEach(function () {
    putenv('DADBAN_IN_DOCKER=1');
    $_ENV['DADBAN_IN_DOCKER'] = '1';
    $_SERVER['DADBAN_IN_DOCKER'] = '1';
});

afterEach(function () {
    putenv('DADBAN_IN_DOCKER');
    unset($_ENV['DADBAN_IN_DOCKER'], $_SERVER['DADBAN_IN_DOCKER']);
});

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

test('openwebui api call asks for model knowledge via legacy function calling and keeps citations', function () {
    // Plain API calls do not search a workspace model's attached
    // knowledge (native tools need a web-UI session); legacy mode makes
    // Open WebUI search it before answering and return `sources`.
    Http::fake(['192.168.1.101:3090/*' => Http::response([
        'choices' => [['message' => ['content' => 'تعقیب متوقف می‌شود. منبع: نسخه چاپی قانون آیین دادرسی کیفری']]],
        'sources' => [[
            'source' => ['id' => 'kb-1', 'name' => 'قانون آیین دادرسی کیفری'],
            'document' => ['ماده ۱۳ ـ هرگاه متهم قبل از صدور حکم قطعی مبتلا به جنون شود تعقیب متوقف می‌شود.'],
            'metadata' => [['name' => 'نسخه چاپی قانون آیین دادرسی کیفری.pdf']],
            'distances' => [0.12],
        ]],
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

    $result = app(LegalAnswer::class)->answer('اگه متهم قبل از صدور حکم مبتلا به جنون بشه چی میشه؟', true, $bot);

    expect($result['refs'])->toHaveCount(1)
        ->and($result['refs'][0]['title'])->toBe('نسخه چاپی قانون آیین دادرسی کیفری.pdf')
        ->and($result['refs'][0]['text'])->toContain('ماده ۱۳')
        ->and($result['refs'][0]['source'])->toBe('Open WebUI');
    Http::assertSent(fn ($request) => $request['model'] === 'dadban2'
        && ($request['params']['function_calling'] ?? null) === 'legacy'
        && ! isset($request['files']));
});

test('selected knowledge collection is sent as files collection instead of legacy mode', function () {
    Http::fake(['192.168.1.101:3090/*' => Http::response([
        'choices' => [['message' => ['content' => 'پاسخ مستند']]],
        'sources' => [],
    ])]);
    $service = AiService::create([
        'name' => 'OpenWebUI', 'type' => 'openwebui',
        'base_url' => 'http://192.168.1.101:3090/api',
        'api_key' => 'panel-secret', 'enabled' => true,
        'knowledge_collection_id' => 'collection-uuid-1',
    ]);
    $bot = LegalSetting::create([
        'name' => 'دادبان ۲', 'provider' => 'custom',
        'chat_service_id' => $service->id, 'model' => 'dadban2',
        'stream' => false, 'dadras' => false,
    ]);

    app(LegalAnswer::class)->answer('سؤال تست', true, $bot);

    Http::assertSent(fn ($request) => ($request['files'][0]['type'] ?? null) === 'collection'
        && ($request['files'][0]['id'] ?? null) === 'collection-uuid-1'
        && ! isset($request['params']));
});

test('streaming openwebui sources event is kept as refs and not emitted as text', function () {
    $sse = 'data: '.json_encode(['sources' => [[
        'source' => ['name' => 'قانون آیین دادرسی کیفری'],
        'document' => ['متن قطعه قانون'],
        'metadata' => [['name' => 'قانون.pdf']],
    ]]], JSON_UNESCAPED_UNICODE)."\n"
        .'data: '.json_encode(['choices' => [['delta' => ['content' => 'پاسخ '], 'finish_reason' => null]]], JSON_UNESCAPED_UNICODE)."\n"
        .'data: '.json_encode(['choices' => [['delta' => ['content' => 'مستند'], 'finish_reason' => 'stop']]], JSON_UNESCAPED_UNICODE)."\n"
        ."data: [DONE]\n";
    Http::fake(['192.168.1.101:3090/*' => Http::response($sse, 200, ['Content-Type' => 'text/event-stream'])]);
    $service = AiService::create([
        'name' => 'OpenWebUI', 'type' => 'openwebui',
        'base_url' => 'http://192.168.1.101:3090/api',
        'api_key' => 'panel-secret', 'enabled' => true,
    ]);
    $bot = LegalSetting::create([
        'name' => 'دادبان ۲', 'provider' => 'custom',
        'chat_service_id' => $service->id, 'model' => 'dadban2',
        'stream' => true, 'dadras' => false,
    ]);

    $emitted = '';
    $result = app(LegalAnswer::class)->answer('سؤال تست', true, $bot, function ($delta) use (&$emitted) {
        $emitted .= $delta;
    });

    expect($result['body'])->toBe('پاسخ مستند')
        ->and($emitted)->toBe('پاسخ مستند')
        ->and($result['refs'][0]['title'])->toBe('قانون.pdf');
});

test('knowledge collections are listed from the openwebui api for the panel picker', function () {
    Http::fake(['192.168.1.101:3090/api/v1/knowledge/*' => Http::response([
        ['id' => 'kb-1', 'name' => 'قانون آیین دادرسی کیفری'],
        ['id' => 'kb-2', 'name' => 'قانون مدنی'],
    ])]);
    $service = AiService::create([
        'name' => 'OpenWebUI', 'type' => 'openwebui',
        'base_url' => 'http://192.168.1.101:3090/api',
        'api_key' => 'panel-secret', 'enabled' => true,
    ]);

    $collections = app(\App\Services\LlmAdminService::class)->knowledgeCollections($service);

    expect($collections)->toBe(['kb-1' => 'قانون آیین دادرسی کیفری', 'kb-2' => 'قانون مدنی']);
    Http::assertSent(fn ($request) => $request->url() === 'http://192.168.1.101:3090/api/v1/knowledge/'
        && $request->hasHeader('Authorization', 'Bearer panel-secret'));
});
