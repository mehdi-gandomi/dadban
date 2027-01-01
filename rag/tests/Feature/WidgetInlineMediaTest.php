<?php

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeTutorial;
use App\Models\KnowledgeTutorialStep;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\LegalAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('widget shows topic media inline with fullscreen and new page buttons', function () {
    $blade = file_get_contents(resource_path('views/widget.blade.php'));
    expect($blade)->toContain('id="fullscreen"')
        ->toContain('id="openPage"')
        ->toContain('function inlineMedia')
        ->toContain("v.controls=true")
        ->toContain("__('ui.widget.fullscreen')")
        ->toContain("__('ui.widget.open_new_page')");
    expect(__('ui.widget.fullscreen'))->not->toBe('ui.widget.fullscreen')
        ->and(__('ui.widget.open_new_page'))->not->toBe('ui.widget.open_new_page');
});

test('article cover and tutorial main video are sent as inline media refs', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['*/embeddings' => fn ($request) => Http::response([
        'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
        'usage' => ['total_tokens' => 10],
    ])]);
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small', 'dadras' => false,
        'access_qa' => true, 'access_articles' => true, 'access_tutorials' => true, 'access_knowledge' => true]);

    $cover = LegalSource::create(['bot_id' => $bot->id, 'title' => 'cover', 'url' => '', 'body' => 'cover',
        'active' => true, 'source_type' => 'image', 'media_path' => 'knowledge-media/1/original.png']);
    $article = KnowledgeArticle::create(['bot_id' => $bot->id, 'title' => 'نگهداری چرخ', 'slug' => 'care',
        'summary' => 'روغن‌کاری', 'body' => 'روغن‌کاری منظم چرخ خیاطی', 'status' => 'published', 'cover_source_id' => $cover->id]);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'نگهداری چرخ', 'url' => $article->publicUrl(),
        'body' => 'مقاله: نگهداری چرخ روغن‌کاری منظم چرخ خیاطی', 'active' => true, 'source_type' => 'article', 'article_id' => $article->id]);

    $video = LegalSource::create(['bot_id' => $bot->id, 'title' => 'main', 'url' => '', 'body' => 'video',
        'active' => true, 'source_type' => 'video', 'media_path' => 'knowledge-media/2/main.mp4']);
    $tutorial = KnowledgeTutorial::create(['bot_id' => $bot->id, 'title' => 'تنظیم تسمه', 'slug' => 'belt',
        'description' => 'سفت‌کردن تسمه', 'active' => true, 'status' => 'published', 'main_video_source_id' => $video->id]);
    KnowledgeTutorialStep::create(['tutorial_id' => $tutorial->id, 'position' => 1, 'title' => 'قطع برق', 'body' => 'برق را قطع کن و پیچ موتور را تنظیم کن.']);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'تنظیم تسمه', 'url' => $tutorial->publicUrl(),
        'body' => 'آموزش تنظیم تسمه چرخ خیاطی سفت‌کردن تسمه شل', 'active' => true, 'source_type' => 'tutorial', 'tutorial_id' => $tutorial->id]);

    $articleAnswer = app(LegalAnswer::class)->answer('نگهداری چرخ و روغن‌کاری', true, $bot->fresh());
    // The topic image sits inside the answer text itself; the article
    // card below is only the read-more suggestion, without the image
    // repeated and without the article text dumped into it.
    expect($articleAnswer['body'])->toContain('![')
        ->and($articleAnswer['body'])->toContain('/knowledge-media/')
        ->and($articleAnswer['body'])->not->toContain('بر اساس منبع')
        ->and($articleAnswer['body'])->not->toContain('[1]')
        ->and(collect($articleAnswer['refs'])->contains(fn ($ref) => ($ref['link_type'] ?? null) === 'article'
            && ($ref['suggestion'] ?? false) === true))->toBeTrue();

    $tutorialAnswer = app(LegalAnswer::class)->answer('تنظیم تسمه چرخ خیاطی', true, $bot->fresh());
    expect(collect($tutorialAnswer['refs'])->contains(fn ($ref) => ($ref['media']['type'] ?? null) === 'video'
        && str_contains($ref['media']['video_url'] ?? '', '/knowledge-media/')))->toBeTrue();
});
