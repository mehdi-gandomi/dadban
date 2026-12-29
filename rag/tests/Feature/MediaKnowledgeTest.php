<?php

use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\MediaAnalyzer;
use App\Services\MediaIndexer;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function mediaBot(array $extra = []): LegalSetting
{
    $bot = LegalSetting::findOrFail(1);
    $bot->update(array_merge([
        'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small',
        'vision_provider' => 'avalai', 'vision_model' => 'gemma-4-26b-a4b-it', 'dadras' => false,
    ], $extra));

    return $bot->fresh();
}

function fakeEmbeddings(): void
{
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 40],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'description' => 'موتور چرخ خیاطی با پیچ تنظیم تسمه در سمت راست',
                'parts' => [['name' => 'پیچ تنظیم تسمه', 'location' => 'سمت راست موتور', 'x' => 0.7, 'y' => 0.4, 'w' => 0.15, 'h' => 0.2]],
                'problems' => 'شل شدن تسمه', 'steps' => 'برق را قطع کن و پیچ را سفت کن', 'ocr' => '',
            ], JSON_UNESCAPED_UNICODE)]]],
            'usage' => ['prompt_tokens' => 1000, 'completion_tokens' => 200],
        ]),
    ]);
}

test('image source is analyzed, embedded with media pointer and usage recorded', function () {
    config(['legal.providers.avalai.key' => 'test']);
    fakeEmbeddings();
    $bot = mediaBot();
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'موتور چرخ خیاطی', 'url' => '', 'body' => '',
        'active' => true, 'source_type' => 'image', 'manual_tags' => 'تسمه، موتور',
        'manual_description' => 'پیچ سمت راست برای سفت‌کردن تسمه است.', 'media_mime' => 'image/png',
    ]);
    $dir = MediaIndexer::mediaDir($source->id);
    @mkdir($dir, 0775, true);
    $image = imagecreatetruecolor(64, 48);
    imagepng($image, $dir.'/original.png');
    $source->update(['media_path' => 'knowledge-media/'.$source->id.'/original.png']);

    IndexSource::schedule($source->fresh());

    $source->refresh();
    expect($source->index_state)->toBe('ready')
        ->and($source->body)->toContain('پیچ تنظیم تسمه')
        ->and(DB::table('knowledge_chunks')->where('source_id', $source->id)->count())->toBe(1);
    $chunk = DB::table('knowledge_chunks')->where('source_id', $source->id)->first();
    $media = json_decode($chunk->media_meta, true);
    expect($media['type'])->toBe('image')
        ->and($media['image_url'])->toContain('/knowledge-media/'.$source->id.'/')
        ->and($media['parts'][0]['x'])->toBe(0.7);
    $this->assertDatabaseHas('usage_events', ['channel' => 'vision', 'model' => 'gemma-4-26b-a4b-it', 'input_tokens' => 1000]);

    // Retrieval above threshold carries media; below threshold it is stripped.
    $refs = app(VectorSearch::class)->find($bot, 'تسمه چرخ خیاطی شل شده');
    expect($refs[0]['media']['type'] ?? null)->toBe('image');
    $low = VectorSearch::withMedia(['score' => 0.4, 'media_meta' => $chunk->media_meta]);
    expect($low)->not->toHaveKey('media');

    // Widget renders the visual guide card and respects sources toggle markup.
    $this->withoutVite()->get('/widget/'.$bot->id)->assertOk()->assertSee('media-guide', false)->assertSee('mediaGuide', false);
    // Media file is served; deleting the source removes files.
    $this->get('/knowledge-media/'.$source->id.'/original.png')->assertOk();
    $source->delete();
    expect(is_dir($dir))->toBeFalse();
});

test('image without vision model uses OCR/manual text for free', function () {
    config(['legal.providers.avalai.key' => 'test']);
    fakeEmbeddings();
    $bot = mediaBot(['vision_model' => null]);
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'اینفوگرافیک روغن‌کاری', 'url' => '', 'body' => '',
        'active' => true, 'source_type' => 'image', 'manual_tags' => 'روغن',
        'manual_description' => 'هر هفته یک قطره روغن بزن.', 'media_mime' => 'image/png',
    ]);
    $dir = MediaIndexer::mediaDir($source->id);
    @mkdir($dir, 0775, true);
    imagepng(imagecreatetruecolor(32, 32), $dir.'/original.png');
    $source->update(['media_path' => 'knowledge-media/'.$source->id.'/original.png']);
    IndexSource::schedule($source->fresh());
    expect($source->fresh()->index_state)->toBe('ready')
        ->and($source->fresh()->body)->toContain('روغن');
    $this->assertDatabaseMissing('usage_events', ['channel' => 'vision']);
    $source->delete();
});

test('video windows are scene aware, capped and scene times parse', function () {
    $windows = MediaIndexer::segmentWindows(120, [25.0, 26.0, 80.0], 20, 30);
    expect($windows[0][0])->toBe(0.0)->and($windows[0][1])->toBeGreaterThanOrEqual(25.0)
        ->and(count($windows))->toBeGreaterThan(3);
    $capped = MediaIndexer::segmentWindows(1800, [], 20, 30);
    expect(count($capped))->toBeLessThanOrEqual(30)
        ->and($capped[0][0])->toBe(0.0);
    expect(MediaIndexer::parseSceneTimes('pts_time:12.5 foo pts_time:30'))->toBe([12.5, 30.0]);
});

test('vision json parsing tolerates fences and clamps coordinates', function () {
    $data = app(MediaAnalyzer::class)->parseVisionJson("```json\n{\"description\":\"x\",\"parts\":[{\"name\":\"پیچ\",\"x\":2,\"y\":-1}]}\n```");
    expect($data['description'])->toBe('x')
        ->and($data['parts'][0]['x'])->toBe(1.0)
        ->and($data['parts'][0]['y'])->toBe(0.0);
});

test('short persian video indexes into timed segments with frames', function () {
    if (! trim((string) shell_exec('command -v ffmpeg'))) {
        $this->markTestSkipped('ffmpeg not available');
    }
    config(['legal.providers.avalai.key' => 'test']);
    fakeEmbeddings();
    // STT: point TinyASR at a fake HTTP endpoint via Http::fake pattern below.
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 40],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => '{"description":"دست روی پیچ تنظیم تسمه","parts":[],"problems":"شل شدن تسمه","steps":"","ocr":""}']]],
            'usage' => ['prompt_tokens' => 500, 'completion_tokens' => 100],
        ]),
        '*9093*' => Http::response(['text' => 'پیچ تنظیم تسمه را سفت کنید']),
    ]);
    $bot = mediaBot();
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'آموزش تنظیم تسمه', 'url' => '', 'body' => '',
        'active' => true, 'source_type' => 'video', 'manual_tags' => 'تسمه',
        'media_mime' => 'video/mp4',
    ]);
    $dir = MediaIndexer::mediaDir($source->id);
    @mkdir($dir, 0775, true);
    // Synthetic 6s video: color + sine tone (STT is mocked).
    shell_exec('ffmpeg -y -f lavfi -i color=c=teal:s=320x240:d=6:r=10 -f lavfi -i sine=frequency=440:d=6 -shortest -c:v libx264 -pix_fmt yuv420p -c:a aac '.escapeshellarg($dir.'/original.mp4').' 2>/dev/null');
    expect(is_file($dir.'/original.mp4'))->toBeTrue();
    $source->update(['media_path' => 'knowledge-media/'.$source->id.'/original.mp4']);
    IndexSource::schedule($source->fresh());
    $source->refresh();
    expect($source->index_state)->toBe('ready')
        ->and((float) $source->media_duration)->toBeGreaterThan(4);
    $chunk = DB::table('knowledge_chunks')->where('source_id', $source->id)->first();
    $media = json_decode($chunk->media_meta, true);
    expect($media['type'])->toBe('video')
        ->and((float) $media['start'])->toBe(0.0)
        ->and($media['frame_url'])->toContain('frame-0.jpg');
    $this->get('/knowledge-media/'.$source->id.'/frame-0.jpg')->assertOk();
    $source->delete();
    expect(is_dir($dir))->toBeFalse();
});
