<?php

use App\Models\LegalSetting;
use App\Services\LlmAdminService;
use App\Services\UsageRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('provider list shows configured status without exposing keys', function () {
    config(['legal.providers.avalai.key' => 'secret-key-value']);
    $providers = collect(app(LlmAdminService::class)->providers())->keyBy('key');

    expect($providers['avalai']['configured'])->toBeTrue()
        ->and(json_encode($providers))->not->toContain('secret-key-value')
        ->and($providers)->toHaveKeys(['avalai', 'openai', 'custom', 'openwebui', 'dify', 'ollama']);
});

test('connection test succeeds against a mocked provider', function () {
    config(['legal.providers.avalai.key' => 'k']);
    Http::fake(['api.avalai.ir/*' => Http::response(['data' => []], 200)]);

    $result = app(LlmAdminService::class)->testConnection('avalai');

    expect($result['ok'])->toBeTrue();
});

test('connection test reports missing key without calling out', function () {
    config(['legal.providers.openai.key' => null]);
    Http::preventStrayRequests();

    expect(app(LlmAdminService::class)->testConnection('openai')['ok'])->toBeFalse();
});

test('usage is grouped by provider and model', function () {
    $bot = LegalSetting::find(1);
    app(UsageRecorder::class)->record($bot, 'web', 'avalai', 'model-a', 100, 50, 0, 0.5);
    app(UsageRecorder::class)->record($bot, 'web', 'avalai', 'model-a', 10, 5, 0, 0.5);

    $rows = app(LlmAdminService::class)->usageByModel();

    expect($rows)->toHaveCount(1)
        ->and((int) $rows[0]['calls'])->toBe(2)
        ->and((float) $rows[0]['cost'])->toBe(1.0);
});

test('model list is read from the provider API and cached', function () {
    config(['legal.providers.avalai.key' => 'k']);
    Http::fake(['api.avalai.ir/*' => Http::response(['data' => [['id' => 'gpt-x'], ['id' => 'embed-y']]], 200)]);

    $result = app(LlmAdminService::class)->models('avalai');

    expect($result['ok'])->toBeTrue()
        ->and($result['models'])->toBe(['embed-y', 'gpt-x']);
    expect(app(LlmAdminService::class)->models('avalai')['models'])->toBe(['embed-y', 'gpt-x']);
});

test('model list failure is explained in Persian with technical detail', function () {
    config(['legal.providers.ollama.url' => 'http://host.docker.internal:11434/v1']);
    Http::fake(['*' => Http::response([], 500)]);

    $result = app(LlmAdminService::class)->models('ollama');

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('دستی')
        ->and($result['detail'])->toContain('500');
});

test('embedding model picker is fed from the provider API with manual entry kept', function () {
    config(['legal.providers.avalai.key' => 'k']);
    Http::fake(['api.avalai.ir/*' => Http::response(['data' => [['id' => 'text-embedding-x'], ['id' => 'gpt-x']]], 200)]);

    expect(app(LlmAdminService::class)->models('avalai')['models'])->toContain('text-embedding-x');

    $resource = file_get_contents(app_path('Filament/Resources/LegalSettings/LegalSettingResource.php'));
    expect($resource)->toContain("modelSelect('embedding_model', 'embedding_provider'")
        ->toContain('createOptionUsing')
        ->toContain('searchable()');
});
