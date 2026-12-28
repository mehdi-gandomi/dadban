<?php
use App\Models\ErrorLog;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\ErrorRecorder;
use App\Services\LlmAdminService;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
uses(RefreshDatabase::class);

test('bot sources relation manager shows embedding progress with polling and retry', function () {
    $bot = LegalSetting::create(['name' => 'دادبان', 'embedding_model' => 'text-embedding-3-small']);
    $source = LegalSource::create(['bot_id' => $bot->id, 'title' => 'مستاجر', 'url' => '', 'body' => str_repeat('متن ', 500), 'active' => true, 'index_state' => 'pending']);
    expect($source->indexProgress())->toBe(1) // pending stage value; real percent comes from saved chunks
        ->and($source->totalChunkEstimate())->toBeGreaterThan(1)
        ->and($source->readyChunkCount())->toBe(0);
    $code = file_get_contents(app_path('Filament/Resources/LegalSettings/RelationManagers/SourcesRelationManager.php'));
    expect($code)->toContain("->poll('3s')")->toContain('index_progress')->toContain('retry_embedding');
});

test('full http 400 response body is stored in error log detail without truncation', function () {
    config(['legal.providers.avalai.key' => 'test', 'legal.embedding.retry_backoff_ms' => 0]);
    $long = str_repeat('invalid model detail ', 400);
    Http::fake(['api.avalai.ir/*' => Http::response(['error' => ['message' => $long, 'code' => 'model_not_found']], 400)]);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'gpt-chat-model']);
    try {
        app(VectorSearch::class)->embed($bot, ['متن کوتاه']);
        $this->fail('expected exception');
    } catch (Throwable $e) {
        app(ErrorRecorder::class)->record('embedding', $e, $bot->id);
    }
    $log = ErrorLog::latest('id')->first();
    expect($log->detail)->toContain('HTTP 400')->toContain('model=gpt-chat-model')
        ->toContain('model_not_found')->toContain($long);
});

test('embedding batch split recovers from provider 400 batch limit', function () {
    config(['legal.providers.avalai.key' => 'test', 'legal.embedding.retry_backoff_ms' => 0]);
    Http::fake(function ($request) {
        $input = $request['input'];
        if (is_array($input) && count($input) > 1) {
            return Http::response(['error' => 'batch too large'], 400);
        }
        return Http::response(['data' => [['embedding' => [1.0, 0.0], 'index' => 0]]], 200);
    });
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small']);
    expect(app(VectorSearch::class)->embed($bot, ['یک', 'دو', 'سه']))->toHaveCount(3);
});

test('embedding models are separated from chat models', function () {
    expect(LlmAdminService::isEmbeddingModel('text-embedding-3-small'))->toBeTrue()
        ->and(LlmAdminService::isEmbeddingModel('cohere-embed-v5-fast'))->toBeTrue()
        ->and(LlmAdminService::isEmbeddingModel('bge-m3'))->toBeTrue()
        ->and(LlmAdminService::isEmbeddingModel('gpt-4o-mini'))->toBeFalse()
        ->and(LlmAdminService::isEmbeddingModel('deepseek-flash'))->toBeFalse()
        ->and(LlmAdminService::isEmbeddingModel('gpt-4o-mini'))->toBeFalse()
        ->and(LlmAdminService::isEmbeddingModel('nvidia_nim.bge-m3'))->toBeTrue()
        ->and(LlmAdminService::isEmbeddingModel('text-embedding-v3'))->toBeTrue();
});
