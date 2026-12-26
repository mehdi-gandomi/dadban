<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\McpServer;
use App\Services\McpClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('knowledge page uploads multiple files and creates sources', function () {
    Queue::fake();
    $bot = LegalSetting::create(['name' => 'ربات تست', 'embedding_model' => 'bge-m3', 'organization_id' => null]);
    Livewire::test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->set('files', [
            UploadedFile::fake()->createWithContent('a.txt', 'متن سند اول درباره قرارداد'),
            UploadedFile::fake()->createWithContent('b.md', 'متن سند دوم درباره فسخ'),
        ])
        ->call('upload')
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
    Livewire::test(KnowledgeManagement::class)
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
    Livewire::test(KnowledgeManagement::class)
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
    Livewire::test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('syncSource', $source->id)->assertHasNoErrors();
    expect(LegalSource::where('bot_id', $bot->id)->count())->toBe(1);
});

test('knowledge page rejects non-https link with clear error and no source', function () {
    Queue::fake();
    Http::preventStrayRequests();
    $bot = LegalSetting::create(['name' => 'ربات خطا', 'embedding_model' => 'bge-m3']);
    Livewire::test(KnowledgeManagement::class)
        ->set('botId', $bot->id)->call('setMode', 'link')
        ->set('linkUrl', 'http://example.test/law')
        ->call('addLink')->assertHasErrors('linkUrl');
    expect(LegalSource::where('bot_id', $bot->id)->count())->toBe(0);
});
