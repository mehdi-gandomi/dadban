<?php

use App\Models\AppSetting;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Services\IndexerEngine;
use App\Services\LawSearch;
use App\Services\LegalAnswer;
use App\Services\PersianChunker;
use App\Services\PersianText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('ocr cleanup joins spaced letters and unifies arabic letters', function () {
    $garbled = "ادت امتناع كنند.\nم ا د ه -239 قرار بازداشت موقت بايد مستدل باشد. متهم مي شود و كيفيت آن ها مشخص است.";
    $clean = PersianText::clean($garbled);
    expect($clean)->toContain('ماده 239')
        ->and($clean)->toContain('باید مستدل باشد')
        ->and($clean)->toContain('کیفیت')
        ->and($clean)->not->toContain('م ا د ه')
        ->and($clean)->not->toContain('ي');
});

test('chunker keeps articles together and sub-splits long ones', function () {
    $long = 'ماده ۱۵۰ '.str_repeat('اگر متهم قبل از صدور حکم مبتلا به جنون شود تعقیب متوقف می‌شود و پس از بهبودی ادامه می‌یابد. ', 30);
    $body = "ماده ۲۳۹ قرار بازداشت موقت باید مستدل و موجه باشد.\n".$long."\nماده ۲۴۰ قرار بازداشت متهم باید فوری نزد دادستان ارسال شود.";
    $chunks = PersianChunker::chunks($body);
    expect($chunks[0])->toContain('ماده ۲۳۹')
        ->and($chunks[0])->not->toContain('جنون')
        ->and(collect($chunks)->contains(fn ($c) => str_contains($c, 'ماده ۲۴۰')))->toBeTrue()
        ->and(collect($chunks)->every(fn ($c) => mb_strlen($c) <= PersianChunker::MAX + 200))->toBeTrue();
});

test('insanity question retrieves the insanity article not detention', function () {
    $bot = LegalSetting::create(['name' => 'دادبان']);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'نسخه چاپی قانون آیین دادرسی کیفری', 'url' => '', 'active' => true,
        'body' => "م ا د ه -239 قرار بازداشت موقت بايد مستدل و موجه باشد و متهم به بازداشتگاه معرفي مي شود.\nماده ۱۵۰ اگر متهم قبل از صدور حکم قطعی مبتلا به جنون شود تعقیب و دادرسی متوقف می‌شود و پس از بهبودی ادامه می‌یابد."]);
    $hits = app(LawSearch::class)->local('اگه متهم قبل از صدور حکم مبتلا به جنون بشه چی میشه؟', $bot->id);
    expect($hits)->not->toBeEmpty()
        ->and($hits[0]['text'])->toContain('جنون')
        ->and($hits[0]['text'])->not->toContain('بازداشتگاه');
});

test('model answer without bracket citations is kept, not replaced by raw chunk', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['api.avalai.ir/*' => Http::response(['choices' => [['message' => ['content' => 'اگر متهم مبتلا به جنون شود، تعقیب متوقف می‌شود.']]]])]);
    $bot = LegalSetting::create(['name' => 'دادبان', 'provider' => 'avalai', 'model' => 'chat-x', 'dadras' => false]);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'قانون', 'url' => '', 'active' => true,
        'body' => 'ماده ۱۵۰ اگر متهم قبل از صدور حکم مبتلا به جنون شود تعقیب متوقف می‌شود.']);
    $result = app(LegalAnswer::class)->answer('اگه متهم قبل از صدور حکم مبتلا به جنون بشه چی میشه؟', true, $bot);
    expect($result['body'])->toBe('اگر متهم مبتلا به جنون شود، تعقیب متوقف می‌شود.')
        ->and($result['refs'])->not->toBeEmpty();
});

test('model failure falls back to a direct human answer without raw citations or diagnostics', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['*' => Http::response(['error' => ['message' => 'down']], 500)]);
    $bot = LegalSetting::create(['name' => 'دادبان', 'provider' => 'avalai', 'model' => 'chat-x', 'dadras' => true]);
    LegalSource::create(['bot_id' => $bot->id, 'title' => 'قانون', 'url' => '', 'active' => true,
        'body' => 'ماده ۱۵۰ اگر متهم قبل از صدور حکم مبتلا به جنون شود تعقیب متوقف می‌شود. ماده ۲۳۹ قرار بازداشت موقت باید مستدل باشد.']);
    $result = app(LegalAnswer::class)->answer('اگه متهم قبل از صدور حکم مبتلا به جنون بشه چی میشه؟', true, $bot);
    expect($result['body'])->toContain('جنون')
        ->and($result['body'])->not->toContain('> ')
        ->and($result['body'])->not->toContain('بر اساس منبع')
        ->and($result['body'])->not->toContain('[1]')
        ->and($result['body'])->not->toContain('\\n')
        ->and($result['body'])->not->toContain('دادرس')
        ->and($result['body'])->not->toContain('پاسخ مستند مدل دریافت نشد');
});

test('widget input is an auto-growing textarea', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('<textarea rows="1"')
        ->and($widget)->toContain('function grow()')
        ->and($widget)->toContain("field.addEventListener('input',grow)")
        ->and($widget)->toContain('max-height:132px')
        ->and($widget)->toContain('!e.shiftKey');
});

test('indexer engine switch: python worker, fallback and hard failure', function () {
    $body = "ماده ۱۵۰ اگر متهم مبتلا به جنون شود تعقیب متوقف می‌شود.\nماده ۲۳۹ قرار بازداشت موقت باید مستدل باشد.";
    // Laravel default: no HTTP call.
    Http::preventStrayRequests();
    expect(app(IndexerEngine::class)->chunks($body))->toHaveCount(2);

    // Python selected: chunks come from the worker contract.
    AppSetting::put('indexer_engine', 'python');
    $workerDown = false;
    Http::fake(function () use (&$workerDown) {
        return $workerDown
            ? Http::response([], 503)
            : Http::response(['engine' => 'python', 'chunks' => [
                ['text' => 'ماده ۱۵۰ جنون', 'article' => '۱۵۰', 'index' => 0],
                ['text' => 'ماده ۲۳۹ بازداشت', 'article' => '۲۳۹', 'index' => 1],
            ]]);
    });
    expect(app(IndexerEngine::class)->chunks($body))
        ->toBe(['ماده ۱۵۰ جنون', 'ماده ۲۳۹ بازداشت']);

    // Worker down + fallback on: native chunking, error logged.
    config(['legal.indexing.indexer_fallback' => true]);
    $workerDown = true;
    expect(app(IndexerEngine::class)->chunks($body))->toHaveCount(2);

    // Worker down + fallback off: clear failure, never silent.
    config(['legal.indexing.indexer_fallback' => false]);
    expect(fn () => app(IndexerEngine::class)->chunks($body))
        ->toThrow(RuntimeException::class, 'INDEXER_DOWN');
});
