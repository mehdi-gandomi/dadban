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
