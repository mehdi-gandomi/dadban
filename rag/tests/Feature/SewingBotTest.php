<?php

use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\McpServer;
use App\Models\Organization;
use App\Services\LegalAnswer;
use App\Services\SewingBotTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('sewing guide bot is created once with sample text image infographic and video sources', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 10],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"description":"موتور و پیچ تنظیم تسمه","parts":[{"name":"پیچ تنظیم تسمه","location":"سمت راست","x":0.7,"y":0.4,"w":0.1,"h":0.1}],"problems":"شل شدن تسمه","steps":"","ocr":""}']]],
            'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 50],
        ]),
        '*9093*' => Http::response(['text' => 'پیچ تنظیم تسمه را سفت کنید']),
    ]);
    $org = Organization::firstOrFail();
    LegalSetting::findOrFail(1)->update(['embedding_model' => 'text-embedding-3-small', 'vision_model' => 'gemma-4-26b-a4b-it']);
    $bot = app(SewingBotTemplate::class)->create($org);
    $again = app(SewingBotTemplate::class)->create($org);
    expect($again->id)->toBe($bot->id)
        ->and($bot->name)->toBe('راهنمای چرخ خیاطی')
        ->and($bot->show_sources)->toBeTrue()
        ->and($bot->instructions)->toContain('عیب‌یابی گام‌به‌گام')
        ->and($bot->instructions)->toContain('قیمت، موجودی یا مدل ساختگی نگو');
    $types = $bot->sources()->pluck('source_type')->all();
    expect($types)->toContain('text')->toContain('image');
    if (trim((string) shell_exec('command -v ffmpeg'))) {
        expect($types)->toContain('video');
    }
    expect($bot->sources()->where('title', 'like', 'نمونه:%')->count())->toBeGreaterThanOrEqual(7);

    // Scenario: loose belt gets a grounded answer with visual media ref.
    $result = app(LegalAnswer::class)->answer('تسمه چرخ خیاطی شل شده چیکار کنم؟', true, $bot->fresh());
    expect($result['refs'])->not->toBeEmpty();
    $mediaRefs = array_filter($result['refs'], fn ($ref) => ! empty($ref['media']));
    expect($mediaRefs)->not->toBeEmpty();

    // Scenario: buying advice asks questions and invents no price.
    $buy = app(LegalAnswer::class)->answer('برای خیاطی خانگی و پارچه ضخیم چی بخرم؟', true, $bot->fresh());
    expect($buy['body'])->not->toMatch('/\d[\d,]{5,}\s*(تومان|ریال)/u');
});

test('digikala catalog prices append to buying answers and no key means no invented price', function () {
    config(['legal.providers.avalai.key' => 'test', 'legal.mcp.mcpfarsi_key' => null]);
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 10],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"description":"موتور","parts":[],"problems":"","steps":"","ocr":""}']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
        '*9093*' => Http::response(['text' => 'تسمه']),
    ]);
    $org = Organization::firstOrFail();
    LegalSetting::findOrFail(1)->update(['embedding_model' => 'text-embedding-3-small']);
    $bot = app(SewingBotTemplate::class)->create($org);
    expect($bot->business_name)->toContain('نمونه')
        ->and($bot->support_phone)->toContain('نمونه')
        ->and(McpServer::where('name', 'like', '%دیجی‌کالا%')->where('bot_id', $bot->id)->exists())->toBeTrue();

    $noKey = app(LegalAnswer::class)->answer('برای خرید چرخ خیاطی با بودجه ۲۰ میلیون چی پیشنهاد میدی؟', true, $bot->fresh());
    expect($noKey['body'])->toContain('MCP_FARSI_API_KEY')
        ->and($noKey['body'])->not->toMatch('/\d[\d,]{5,}\s*تومان/u');

    config(['legal.mcp.mcpfarsi_key' => 'test-key']);
    Http::fake([
        'mcp.mcpfarsi.ir/*' => Http::response(['jsonrpc' => '2.0', 'id' => 2, 'result' => ['content' => [['type' => 'text', 'text' => json_encode([
            'products' => [['title' => 'چرخ خیاطی نمونه الف', 'price' => 18500000, 'seller' => 'فروشنده نمونه', 'available' => true, 'url' => 'https://www.digikala.com/product/dkp-1']],
        ], JSON_UNESCAPED_UNICODE)]]]]),
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 10],
        ]),
        '*/chat/completions' => Http::response(['choices' => [['message' => ['content' => 'پیشنهاد بر اساس بودجه‌ات:']]], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5]]),
    ]);
    $withPrice = app(LegalAnswer::class)->answer('برای خرید چرخ خیاطی با بودجه ۲۰ میلیون چی پیشنهاد میدی؟', true, $bot->fresh());
    expect($withPrice['body'])->toContain('دیجی‌کالا')
        ->and($withPrice['body'])->toContain('18,500,000 تومان')
        ->and($withPrice['body'])->toContain('ممکن است تغییر کند');
});

test('sewing seeder uses ready-made assets and stores their paths', function () {
    // Sample images/video are rendered beforehand and shipped in the repo;
    // the seeder must never draw with PHP/GD (Mehdi's image has no GD and
    // the old seeder crashed on imagecreatetruecolor()).
    expect(file_get_contents(app_path('Services/SewingBotTemplate.php')))
        ->not->toContain('imagecreatetruecolor')
        ->not->toContain('imagepng');
    foreach (['step1-power-off.png', 'step2-motor-belt.png', 'step3-test.png', 'thread-path.png',
        'needle-oiling.png', 'infographic.png', 'article-cover.png', 'belt-tutorial.mp4'] as $asset) {
        expect(is_file(database_path('seeders/assets/sewing/'.$asset.'.b64')))->toBeTrue($asset);
    }
    $org = Organization::firstOrFail();
    $bot = app(SewingBotTemplate::class)->create($org);
    $media = LegalSource::where('bot_id', $bot->id)->whereNotNull('media_path')->get();
    expect($media->count())->toBeGreaterThanOrEqual(5);
    foreach ($media as $source) {
        expect(is_file(storage_path('app/'.$source->media_path)))->toBeTrue($source->media_path);
    }
    // Re-running completes a partial seed without duplicating media.
    app(SewingBotTemplate::class)->create($org);
    expect(LegalSource::where('bot_id', $bot->id)->whereNotNull('media_path')->count())
        ->toBe($media->count());
});

test('sewing seeder completes without ffmpeg and marks video indexing failed in persian', function () {
    // CI runners have no ffmpeg; the ready-made video is still stored and
    // only its indexing waits, with a clear Persian reason.
    config(['legal.media.ffmpeg' => '/nonexistent-ffmpeg', 'legal.providers.avalai.key' => 'test']);
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 10],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"description":"موتور","parts":[],"problems":"","steps":"","ocr":""}']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);
    $org = Organization::firstOrFail();
    LegalSetting::findOrFail(1)->update(['embedding_model' => 'text-embedding-3-small']);
    $bot = app(SewingBotTemplate::class)->create($org);
    $video = LegalSource::where('bot_id', $bot->id)->where('source_type', 'video')->first();
    expect($video)->not->toBeNull()
        ->and(is_file(storage_path('app/'.$video->media_path)))->toBeTrue()
        ->and($video->index_state)->toBe('failed')
        ->and($video->index_error)->toContain('ffmpeg');
});
