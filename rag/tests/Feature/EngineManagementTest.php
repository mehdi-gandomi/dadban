<?php

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Services\DocumentExtractor;
use App\Services\EngineSettings;
use App\Services\PythonWorker;
use App\Services\VectorSearch;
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

test('engine defaults are auto and org default then bot override wins', function () {
    $bot = engineBot();
    expect(EngineSettings::effective($bot)['processing'])->toBe('auto')
        ->and(EngineSettings::effective($bot)['embedding'])->toBe('python-provider')
        ->and(EngineSettings::effective($bot)['search'])->toBe('python');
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
    config(['legal.providers.avalai.key' => 'sk-test']);
    $bot = engineBot(['embedding_model' => 'text-embedding-3-small']);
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

test('python worker embeds with the selected openai-compatible provider', function () {
    config(['legal.providers.avalai.key' => 'sk-test', 'legal.embedding.dimensions' => 4]);
    $bot = engineBot(['embedding_model' => 'text-embedding-3-small']);
    Http::fake(['*/embed' => Http::response([
        'ok' => true, 'contract' => 'rag-contract-v4', 'provider' => 'avalai',
        'model' => 'text-embedding-3-small', 'dim' => 2, 'usage_tokens' => 7,
        'embeddings' => [[3.0, 4.0]],
    ])]);
    $vectors = app(VectorSearch::class)->embed($bot, ['تسمه چرخ']);
    expect($vectors[0][0])->toBe(0.6)->and($vectors[0][1])->toBe(0.8);
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/embed')
        && $request['mode'] === 'provider'
        && $request['provider'] === 'avalai'
        && $request['base_url'] === 'https://api.avalai.ir/v1'
        && $request['model'] === 'text-embedding-3-small'
        && $request['dimensions'] === 4
        && $request['api_key'] === 'sk-test');
    $info = app(PythonWorker::class)->embeddingInfo($bot);
    expect($info['provider'])->toBe('avalai')
        ->and($info['key_configured'])->toBeTrue()
        ->and($info)->not->toHaveKey('api_key');
});

test('python provider embedding failure falls back to same provider in laravel', function () {
    config(['legal.providers.avalai.key' => 'sk-test']);
    $bot = engineBot(['embedding_model' => 'text-embedding-3-small']);
    Http::fake([
        '*/embed' => Http::response(['ok' => false, 'contract' => 'rag-contract-v4',
            'message_fa' => 'کارگر در دسترس نیست'], 422),
        'api.avalai.ir/*' => Http::response([
            'data' => [['index' => 0, 'embedding' => [0.0, 2.0]]],
            'usage' => ['total_tokens' => 5],
        ]),
    ]);
    $vectors = app(VectorSearch::class)->embed($bot, ['روغن‌کاری']);
    expect($vectors[0])->toBe([0.0, 1.0]);
});

test('instant switch applies next request and same-provider vectors stay valid', function () {
    $bot = engineBot(['embedding_model' => 'text-embedding-3-small']);
    expect(EngineSettings::embedding($bot))->toBe('python-provider');
    EngineSettings::setOrgDefault('embedding', 'provider');
    expect(EngineSettings::embedding($bot->fresh()))->toBe('provider');
    EngineSettings::setOrgDefault('embedding', 'python-provider');
    expect(EngineSettings::embedding($bot->fresh()))->toBe('python-provider');
    // Same provider+model either side: profile (stored vector space) is
    // unchanged by the switch, so no re-index is needed.
    $profile = app(VectorSearch::class)->profile($bot);
    EngineSettings::setOrgDefault('embedding', 'provider');
    expect(app(VectorSearch::class)->profile($bot->fresh()))->toBe($profile);
});

test('auto is the default processing mode', function () {
    $bot = engineBot();
    expect(EngineSettings::processing($bot))->toBe('auto');
});

test('auto keeps plain text and healthy pdf on the current extractor', function () {
    $bot = engineBot();
    Http::fake(['*' => Http::response('should not be called', 500)]);
    $txt = UploadedFile::fake()->createWithContent('note.txt', 'متن ساده درباره روغن‌کاری چرخ خیاطی و ماسوره');
    $result = app(DocumentExtractor::class)->extractForBot($txt, $bot);
    expect($result['engine_used'])->toBe('laravel')
        ->and($result['engine_mode'])->toBe('auto')
        ->and($result['extraction_reason'])->toContain('خودکار');
    Http::assertNothingSent();

    $line = str_repeat('Article text about sewing machine maintenance. ', 8);
    $pdf = "%PDF-1.4\n1 0 obj<</Length 400>>stream\nBT ($line) Tj ET\nendstream\nendobj\n%%EOF";
    $file = UploadedFile::fake()->createWithContent('law.pdf', $pdf);
    $result = app(DocumentExtractor::class)->extractForBot($file, $bot);
    expect($result['engine_used'])->toBe('laravel')
        ->and($result['extraction_reason'])->toContain('لایهٔ متن');
    Http::assertNothingSent();
});

test('auto sends scan-like pdf and document image to mineru', function () {
    $bot = engineBot();
    Http::fake(['*/extract' => Http::response([
        'ok' => true, 'contract' => 'rag-contract-v4', 'engine_used' => 'mineru',
        'text' => 'متن اسکن‌شده درباره تنظیم تسمه و ماسوره چرخ خیاطی',
    ])]);
    $scan = UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\n%%EOF");
    $result = app(DocumentExtractor::class)->extractForBot($scan, $bot);
    expect($result['engine_used'])->toBe('mineru')
        ->and($result['extraction_reason'])->toContain('MinerU');
    Http::assertSent(fn ($request) => $request['engine'] === 'mineru');

    $image = UploadedFile::fake()->createWithContent('page.png', 'fake-png-bytes');
    $result = app(DocumentExtractor::class)->extractForBot($image, $bot);
    expect($result['engine_used'])->toBe('mineru');
});

test('auto compares office extraction quality and keeps the better text', function () {
    $bot = engineBot();
    // Minimal stored-zip docx the built-in extractor can read.
    $xml = '<w:document><w:p><w:r><w:t>جدول روغن‌کاری ماسوره</w:t></w:r></w:p></w:document>';
    $name = 'word/document.xml';
    $crc = crc32($xml);
    $zip = "PK\x03\x04".pack('vvvvvVVVvv', 20, 0, 0, 0, 0, $crc, strlen($xml), strlen($xml), strlen($name), 0)
        .$name.$xml;
    $file = UploadedFile::fake()->createWithContent('manual.docx', $zip);
    Http::fake(['*/extract' => Http::response([
        'ok' => true, 'contract' => 'rag-contract-v4', 'engine_used' => 'mineru',
        'text' => "# جدول روغن‌کاری\n| قطعه | روغن | دوره |\n|---|---|---|\n| ماسوره | سفید | هفتگی |\n| تسمه | ندارد | ماهانه |\n".str_repeat('توضیح کامل نگهداری چرخ خیاطی و تنظیم تسمه. ', 6),
    ])]);
    $result = app(DocumentExtractor::class)->extractForBot($file, $bot);
    expect($result['engine_used'])->toBe('mineru')
        ->and($result['extraction_reason'])->toContain('مقایسهٔ کیفیت');
});

test('manual mineru and laravel choices are respected in auto era', function () {
    $bot = engineBot(['engine_processing' => 'laravel']);
    Http::fake(['*' => Http::response('down', 500)]);
    $file = UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\nstream\nBT (".str_repeat('Sewing machine belt adjustment text. ', 8).") Tj ET\nendstream\n%%EOF");
    $result = app(DocumentExtractor::class)->extractForBot($file, $bot);
    expect($result['engine_used'])->toBe('laravel')
        ->and($result['extraction_reason'])->toContain('دستی');
    Http::assertNothingSent();
});
