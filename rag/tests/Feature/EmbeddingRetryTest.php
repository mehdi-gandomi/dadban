<?php

use App\Filament\Pages\ErrorLogManagement;
use App\Filament\Pages\KnowledgeManagement;
use App\Jobs\IndexSource;
use App\Models\AppSetting;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\User;
use App\Services\ModelGateway;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('embedding timeout defaults to 60 seconds and panel setting overrides it', function () {
    expect(ModelGateway::embeddingTimeout())->toBe(60);
    AppSetting::put('embedding_timeout_seconds', '90');
    expect(ModelGateway::embeddingTimeout())->toBe(90);
    AppSetting::put('embedding_timeout_seconds', '9999');
    expect(ModelGateway::embeddingTimeout())->toBe(300);
});

test('embedding retries a network failure with backoff and then succeeds', function () {
    config(['legal.providers.avalai.key' => 'test', 'legal.embedding.retry_backoff_ms' => 0]);
    Http::fakeSequence('api.avalai.ir/*')
        ->pushFailedConnection()
        ->push(['data' => [['embedding' => [0.2, 0.9], 'index' => 0]]], 200);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'embed-x']);

    $vectors = app(VectorSearch::class)->embed($bot, ['متن']);

    expect($vectors)->toHaveCount(1);
    Http::assertSentCount(2);
});

test('embedding retries a provider 5xx and then succeeds', function () {
    config(['legal.providers.avalai.key' => 'test', 'legal.embedding.retry_backoff_ms' => 0]);
    Http::fakeSequence('api.avalai.ir/*')
        ->push(['error' => 'busy'], 503)
        ->push(['data' => [['embedding' => [1.0, 0.0], 'index' => 0]]], 200);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'embed-x']);

    expect(app(VectorSearch::class)->embed($bot, ['متن']))->toHaveCount(1);
    Http::assertSentCount(2);
});

test('retry all failed sources requeues only failed ones and marks them pending', function () {
    Queue::fake();
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_model' => 'bge-m3']);
    $failed = LegalSource::create(['bot_id' => $bot->id, 'title' => 'خراب', 'url' => '', 'body' => 'متن', 'active' => true, 'index_state' => 'failed', 'index_error' => 'خطا']);
    $ready = LegalSource::create(['bot_id' => $bot->id, 'title' => 'سالم', 'url' => '', 'body' => 'متن', 'active' => true, 'index_state' => 'ready']);

    Livewire::actingAs(User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->call('retryFailed')
        ->assertHasNoErrors();

    expect($failed->fresh()->index_state)->toBe('pending')
        ->and($failed->fresh()->index_error)->toBeNull()
        ->and($ready->fresh()->index_state)->toBe('ready');
    Queue::assertPushed(IndexSource::class, 1);
});

test('embedding timeout setting and connection test are usable from knowledge page', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['api.avalai.ir/*' => Http::response(['data' => [['id' => 'embed-x']]], 200)]);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'embed-x']);

    Livewire::actingAs(User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->set('embeddingTimeout', 75)
        ->call('saveEmbeddingTimeout')
        ->call('testEmbedding')
        ->assertSet('embeddingTest.ok', true);

    expect(ModelGateway::embeddingTimeout())->toBe(75);
});

test('error log labels are persian and date is jalali', function () {
    $page = new ErrorLogManagement;
    expect($page->areaLabel('embedding'))->toBe('بردارسازی')
        ->and($page->levelLabel('error'))->toBe('خطا')
        ->and($page->jalali(now()->setDate(2026, 12, 26)->setTime(17, 13, 49)))->toBe('۱۴۰۵/۱۰/۰۵ - ۱۷:۱۳:۴۹');
});

test('defined service selector only shows for custom service provider', function () {
    $resource = file_get_contents(app_path('Filament/Resources/LegalSettings/LegalSettingResource.php'));
    expect($resource)->toContain("visible(fn (Get \$get): bool => \$get('provider') === 'custom')")
        ->and($resource)->toContain("visible(fn (Get \$get): bool => \$get('embedding_provider') === 'custom')")
        ->and(__('ui.bot.custom_service'))->toBe('سرویس سفارشی');
});
