<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\McpServer;
use App\Models\Organization;
use App\Models\User;
use App\Services\LegalAnswer;
use App\Services\McpClient;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('knowledge page uploads multiple files and creates sources', function () {
    Queue::fake();
    $bot = LegalSetting::create(['name' => 'ربات تست', 'embedding_model' => 'bge-m3', 'organization_id' => null]);
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->set('files', [
            UploadedFile::fake()->createWithContent('a.txt', 'متن سند اول درباره قرارداد'),
            UploadedFile::fake()->createWithContent('b.md', 'متن سند دوم درباره فسخ'),
        ])
        ->call('uploadFiles')
        ->assertHasNoErrors();
    expect(LegalSource::where('bot_id', $bot->id)->count())->toBe(2)
        ->and(LegalSource::pluck('title')->all())->toContain('a', 'b');
});

test('mcp test connection lists tools and stores them', function () {
    Http::fake(['https://mcp.example.test/mcp' => Http::response([
        'jsonrpc' => '2.0', 'id' => 1,
        'result' => ['tools' => [['name' => 'search', 'description' => 'جستجو'], ['name' => 'fetch']]],
    ])]);
    $server = McpServer::create(['name' => 'تست', 'url' => 'https://mcp.example.test/mcp', 'enabled' => true]);
    $result = app(McpClient::class)->testConnection($server);
    expect($result['ok'])->toBeTrue()
        ->and(collect($result['tools'])->pluck('name')->all())->toBe(['search', 'fetch'])
        ->and($server->fresh()->last_status)->toBe('ok');
});

test('mcp stdio-only server reports phase limit without calling out', function () {
    Http::preventStrayRequests();
    $server = McpServer::create(['name' => 'محلی', 'command' => 'npx -y server', 'enabled' => true]);
    expect(app(McpClient::class)->testConnection($server)['ok'])->toBeFalse();
});

test('persian mcp servers are seeded and key status is env based', function () {
    expect(McpServer::pluck('url')->all())->toContain(
        'https://mcp.dadrasai.com/mcp', 'https://mcp.mcpfarsi.ir/mcp', 'https://hoghogh.ai/mcp');
    $client = app(McpClient::class);
    $dadras = McpServer::where('url', 'https://mcp.dadrasai.com/mcp')->first();
    $qavanin = McpServer::where('url', 'https://mcp.mcpfarsi.ir/mcp')->first();
    expect($client->keyName($dadras))->toBeNull()
        ->and($client->keyName($qavanin))->toBe('MCP_FARSI_API_KEY');
    config(['legal.mcp.mcpfarsi_key' => null]);
    Http::preventStrayRequests();
    expect($client->testConnection($qavanin)['ok'])->toBeFalse();
});

test('knowledge page adds a text source in text mode', function () {
    Queue::fake();
    $bot = LegalSetting::create(['name' => 'ربات متن', 'embedding_model' => 'bge-m3']);
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('setMode', 'text')
        ->set('textTitle', 'ماده نمونه')->set('textBody', 'متن کامل ماده نمونه برای آموزش ربات')
        ->call('addText')->assertHasNoErrors();
    $source = LegalSource::where('bot_id', $bot->id)->sole();
    expect($source->source_type)->toBe('text')->and($source->url)->toBe('');
});

test('knowledge page scrapes a link, extracts title and main text, and resyncs', function () {
    Queue::fake();
    $html = '<html><head><title>قانون نمونه</title></head><body><nav>منو</nav><main><h1>فسخ قرارداد</h1><p>'
        .str_repeat('شرایط فسخ قرارداد در این صفحه توضیح داده شده است. ', 10).'</p></main><footer>پانویس</footer></body></html>';
    Http::fake(['https://example.test/law' => Http::response($html, 200, ['Content-Type' => 'text/html'])]);
    $bot = LegalSetting::create(['name' => 'ربات پیوند', 'embedding_model' => 'bge-m3']);
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('setMode', 'link')
        ->set('linkUrl', 'https://example.test/law')
        ->call('addLink')->assertHasNoErrors();
    $source = LegalSource::where('bot_id', $bot->id)->sole();
    expect($source->title)->toBe('قانون نمونه')
        ->and($source->source_type)->toBe('web')
        ->and($source->body)->toContain('شرایط فسخ قرارداد')
        ->and($source->body)->not->toContain('پانویس')
        ->and($source->synced_at)->not->toBeNull();
    // افزودن دوباره همان پیوند منبع تکراری نمی‌سازد و همگام‌سازی کار می‌کند
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('syncSource', $source->id)->assertHasNoErrors();
    expect(LegalSource::where('bot_id', $bot->id)->count())->toBe(1);
});

test('knowledge page rejects non-https link with clear error and no source', function () {
    Queue::fake();
    Http::preventStrayRequests();
    $bot = LegalSetting::create(['name' => 'ربات خطا', 'embedding_model' => 'bge-m3']);
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('setMode', 'link')
        ->set('linkUrl', 'http://example.test/law')
        ->call('addLink')->assertHasErrors('linkUrl');
    expect(LegalSource::where('bot_id', $bot->id)->count())->toBe(0);
});

test('adding a new source indexes only itself and keeps previous chunks', function () {
    $bot = LegalSetting::create(['name' => 'ربات افزایشی', 'embedding_model' => 'bge-m3']);
    $old = LegalSource::create(['bot_id' => $bot->id, 'title' => 'قدیمی', 'url' => '', 'body' => 'متن قدیمی', 'active' => true, 'index_state' => 'ready']);
    DB::table('knowledge_chunks')->insert([
        'source_id' => $old->id, 'profile' => 'p', 'excerpt' => 'متن قدیمی', 'embedding' => json_encode([0.1, 0.2]),
    ]);
    Queue::fake();
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('setMode', 'text')
        ->set('textTitle', 'جدید')->set('textBody', 'متن منبع جدید برای آموزش ربات')
        ->call('addText')->assertHasNoErrors();
    $new = LegalSource::where('bot_id', $bot->id)->where('title', 'جدید')->sole();
    expect($new->index_state)->toBe('pending')
        ->and($old->fresh()->index_state)->toBe('ready')
        ->and(DB::table('knowledge_chunks')->where('source_id', $old->id)->count())->toBe(1);
    Queue::assertPushed(IndexSource::class, 1);
    Queue::assertPushed(IndexSource::class, fn ($job) => $job->id === $new->id);
});

test('knowledge page bot test answers from sources with refs', function () {
    $bot = LegalSetting::create(['name' => 'ربات تست پاسخ']);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'فسخ قرارداد', 'url' => '', 'active' => true,
        'body' => 'شرایط فسخ قرارداد شامل خیار شرط و تخلف از شرط است و باید در مهلت مقرر اعمال شود.']);
    Livewire::actingAs(auth()->user() ?? User::factory()->create(['legal_admin' => true]))->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->set('testQuestion', 'شرایط فسخ قرارداد چیست؟')
        ->call('askBot')->assertHasNoErrors()
        ->assertSet('testResult.refs.0.title', 'فسخ قرارداد');
});

test('greeting and about questions answer without source retrieval', function () {
    $bot = LegalSetting::create(['name' => 'دادبان']);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'فسخ', 'url' => '', 'active' => true,
        'body' => 'سلام و چه کاری می‌کنی در این متن آمده تا اگر جستجو شود پیدا شود.']);
    $answer = app(LegalAnswer::class);
    foreach (['سلام', 'چه کاری می‌کنی؟'] as $q) {
        $result = $answer->answer($q, true, $bot);
        expect($result['refs'])->toBe([])
            ->and($result['body'])->toContain('ربات پاسخگوی دادبان');
    }
    // سؤال دانشی همچنان سراغ منبع می‌رود
    $result = $answer->answer('فسخ قرارداد چیست؟', false, $bot);
    expect($result['body'])->not->toContain('سؤالتان را بپرسید تا بر اساس منابع');
});

test('welcome message is per-bot configurable with dadban default', function () {
    expect((new LegalSetting)->welcome)->toBe('سلام، من ربات پاسخگوی دادبان هستم. سؤالتان را بپرسید.');
    $bot = LegalSetting::create(['name' => 'ربات سفارشی', 'welcome' => 'سلام، من پاسخگوی فروشگاه هستم.']);
    expect($bot->fresh()->welcome)->toBe('سلام، من پاسخگوی فروشگاه هستم.');
});

test('knowledge answer is a direct human explanation, sources separate, and streams words', function () {
    $bot = LegalSetting::create(['name' => 'دادبان']);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'قانون فسخ', 'url' => 'https://example.test/law', 'active' => true,
        'body' => 'شرایط فسخ قرارداد شامل خیار شرط است و باید در مهلت مقرر اعمال شود.']);
    $deltas = [];
    $result = app(LegalAnswer::class)->answer('شرایط فسخ قرارداد چیست؟', false, $bot,
        function ($delta) use (&$deltas) {
            $deltas[] = $delta;
        });
    expect($result['body'])->toContain('فسخ')
        ->and($result['body'])->not->toContain('بر اساس منبع')
        ->and($result['body'])->not->toContain('[1]')
        ->and($result['body'])->not->toContain('نزدیک‌ترین نتیجهٔ جست‌وجو')
        ->and($result['refs'][0]['title'])->toBe('قانون فسخ')
        ->and($result['refs'][0]['url'])->toBe('https://example.test/law')
        ->and($result['refs'][0]['source'])->toBe('منابع دانش دادبان')
        ->and(implode('', $deltas))->toBe($result['body'])
        ->and(count($deltas))->toBeGreaterThan(3);
});

test('embedding connection failure stores clear persian error with technical details', function () {
    config(['legal.providers.avalai.key' => 'test']);
    \Illuminate\Support\Facades\Queue::fake(); // schedule() must not run the job inline
    Http::fake(['*' => Http::response(['error' => ['message' => 'model not found']], 404)]);
    $org = Organization::create(['name' => 'سازمان خطا', 'slug' => 'error-org']);
    $bot = LegalSetting::create(['name' => 'ربات خطا', 'organization_id' => $org->id,
        'embedding_provider' => 'avalai', 'embedding_model' => 'missing-model']);
    $source = LegalSource::create(['bot_id' => $bot->id, 'title' => 'سند', 'url' => '', 'active' => true,
        'body' => 'متن سند برای embedding']);
    IndexSource::schedule($source);
    $source->refresh();
    $job = new IndexSource($source->id, $source->revision);
    $job->tries = 1; // final attempt: failure is recorded, not rethrown for queue retry
    $job->handle(app(VectorSearch::class));
    $source->refresh();
    expect($source->index_state)->toBe('failed')
        ->and($source->index_error)->toContain('avalai')
        ->and($source->index_error)->toContain('missing-model')
        ->and($source->index_error)->toContain('جزئیات فنی');
});
