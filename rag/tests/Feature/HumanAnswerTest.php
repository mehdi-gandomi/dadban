<?php

use App\Models\KnowledgeArticle;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\LegalAnswer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('oiling question gets a direct human answer, article card below as suggestion', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['api.avalai.ir/*' => Http::response(['choices' => [['message' => ['content' => 'بر اساس منبع «نگهداری چرخ» [1]: اول برق را قطع کن، بعد یک قطره روغن چرخ خیاطی روی نقاط متحرک بزن و چند دور با دست بچرخان. [1]']]]])]);
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['provider' => 'avalai', 'model' => 'chat-x', 'dadras' => false,
        'access_articles' => true, 'access_knowledge' => true]);
    $article = KnowledgeArticle::create(['bot_id' => $bot->id, 'title' => 'نمونه: چطور از چرخ خیاطی نگهداری کنیم؟', 'slug' => 'care-guide',
        'summary' => 'نگهداری ساده و منظم چرخ خیاطی برای کمتر خراب‌شدن و دوخت تمیزتر.',
        'body' => 'برای روغن‌کاری چرخ خیاطی برق را قطع کنید و روغن مخصوص را روی نقاط متحرک بزنید.',
        'status' => 'published']);
    LegalSource::create(['bot_id' => $bot->id, 'title' => $article->title, 'url' => $article->publicUrl(),
        'body' => 'مقاله: '.$article->title.' روغن‌کاری چرخ خیاطی برق را قطع کنید و روغن مخصوص را روی نقاط متحرک بزنید.',
        'active' => true, 'source_type' => 'article', 'article_id' => $article->id]);

    $result = app(LegalAnswer::class)->answer('چرخ خیاطی چجوری روغن‌کاری میشه؟', true, $bot->fresh());

    expect($result['body'])->toContain('روغن')
        ->and($result['body'])->not->toContain('بر اساس منبع')
        ->and($result['body'])->not->toContain('[1]')
        ->and($result['body'])->not->toContain('نگهداری ساده و منظم')
        ->and(collect($result['refs'])->contains(fn ($ref) => ($ref['link_type'] ?? null) === 'article'
            && ($ref['suggestion'] ?? false) === true
            && ! str_contains($ref['text'] ?? '', 'مقاله:')))->toBeTrue();
});

test('without a model the answer is still direct prose, never a quoted article chunk', function () {
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['dadras' => false, 'access_knowledge' => true]);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'نگهداری چرخ', 'url' => '', 'active' => true,
        'body' => 'برای روغن‌کاری چرخ خیاطی اول برق را قطع کنید. بعد یک قطره روغن مخصوص روی نقاط متحرک بزنید و چرخ را با دست بچرخانید. تسمه را هم هر ماه بررسی کنید.']);

    $result = app(LegalAnswer::class)->answer('چرخ خیاطی چجوری روغن‌کاری میشه؟', false, $bot->fresh());

    expect($result['body'])->toContain('روغن')
        ->and($result['body'])->not->toContain('بر اساس منبع')
        ->and($result['body'])->not->toContain('[1]')
        ->and($result['body'])->not->toContain('> ');
});
