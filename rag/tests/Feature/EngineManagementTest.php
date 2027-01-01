<?php

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Services\DocumentExtractor;
use App\Services\EngineSettings;
use App\Services\PythonWorker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function engineBot(array $attrs = []): LegalSetting
{
    return LegalSetting::create(array_merge([
        'name' => 'ربات موتور', 'provider' => 'avalai', 'model' => 'x',
        'embedding_provider' => 'avalai', 'embedding_model' => 'y',
        'organization_id' => Organization::create(['name' => 'سازمان', 'slug' => 'org-'.uniqid()])->id,
    ], $attrs));
}

test('engine defaults are laravel and org default then bot override wins', function () {
    $bot = engineBot();
    expect(EngineSettings::effective($bot)['processing'])->toBe('laravel')
        ->and(EngineSettings::effective($bot)['search'])->toBe('laravel');
    EngineSettings::setOrgDefault('processing', 'mineru');
    EngineSettings::setOrgDefault('search', 'python');
    expect(EngineSettings::processing($bot))->toBe('mineru')
        ->and(EngineSettings::search($bot))->toBe('python');
    $bot->update(['engine_processing' => 'laravel', 'mineru_tier' => 'basic', 'mineru_enabled' => false]);
    expect(EngineSettings::processing($bot->fresh()))->toBe('laravel')
        ->and(EngineSettings::mineruTier($bot->fresh()))->toBe('basic')
        ->and(EngineSettings::mineruEnabled($bot->fresh()))->toBeFalse();
});

test('mineru extraction via worker and fallback to laravel when worker down', function () {
    $bot = engineBot(['engine_processing' => 'mineru']);
    $file = UploadedFile::fake()->createWithContent('manual.md', "# روغن‌کاری\nماسوره را روغن بزنید");
    Http::fake(['*/extract' => Http::response([
        'ok' => true, 'contract' => 'rag-contract-v4', 'engine_used' => 'mineru',
        'text' => "# روغن‌کاری\n| قطعه | روغن |\n|---|---|\n| ماسوره | سفید |",
    ])]);
    $result = app(DocumentExtractor::class)->extractForBot($file, $bot);
    expect($result['engine_used'])->toBe('mineru')->and($result['body'])->toContain('ماسوره');

} );

test('worker down falls back to laravel extraction', function () {
    $bot = engineBot(['engine_processing' => 'mineru']);
    Http::fake(['*' => Http::response('down', 500)]);
    $file = UploadedFile::fake()->createWithContent('manual.md', "# روغن‌کاری\nماسوره را روغن بزنید");
    $result = app(DocumentExtractor::class)->extractForBot($file, $bot);
    expect($result['engine_used'])->toBe('laravel')->and($result['body'])->toContain('ماسوره');
});

test('worker health and connection test report mineru state', function () {
    $bot = engineBot();
    Http::fake([
        '*/health' => Http::response(['ok' => true, 'contract' => 'rag-contract-v4',
            'capabilities' => ['chunk', 'extract', 'mineru'],
            'mineru' => ['installed' => true, 'version' => 'mineru 4.5.7']]),
        '*/embed' => Http::response(['ok' => true, 'contract' => 'rag-contract-v4',
            'embeddings' => [[0.1, 0.2]]]),
    ]);
    $health = app(PythonWorker::class)->health();
    expect($health['ok'])->toBeTrue()->and($health['mineru']['installed'])->toBeTrue();
    $test = app(PythonWorker::class)->test($bot);
    expect($test['ok'])->toBeTrue()->and($test['message'])->toBe(__('engines.test_ok'));
});
