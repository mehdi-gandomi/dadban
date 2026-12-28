<?php

use App\Models\LegalSetting;
use App\Services\DocumentExtractor;
use App\Services\LawSearch;
use App\Services\PersianText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('persian normalization and rerank', function () {
    expect(PersianText::normalize('كيفيت ۱۲۳'))->toBe('کیفیت 123');
    $hits = [
        ['title' => 'الف', 'text' => 'مرجوعی کالا', 'score' => 2],
        ['title' => 'ب', 'text' => 'شرایط مرجوعی کالا تا ۷ روز', 'score' => 2],
    ];
    expect(app(LawSearch::class)->rerank($hits, 'شرایط مرجوعی کالا')[0]['title'])->toBe('ب');
});

test('document extraction for text files', function () {
    $path = tempnam(sys_get_temp_dir(), 'doc');
    file_put_contents($path, "عنوان\nمتن سند فارسی");
    $file = new UploadedFile($path, 'a.txt', null, null, true);
    expect(str_contains(app(DocumentExtractor::class)->extract($file)['body'], 'متن سند'))->toBeTrue();
});

test('product versions, error identifiers and article numbers cannot be matched by prefix', function () {
    $search = app(LawSearch::class);
    expect($search->matchesIdentifiers('نسخه ۲.۱۰', 'راهنمای نسخه ۲.۱'))->toBeFalse()
        ->and($search->matchesIdentifiers('خطای E-104', 'خطای E-1041'))->toBeFalse()
        ->and($search->matchesIdentifiers('ماده ۳', 'ماده ۳۰ بند ۳'))->toBeFalse()
        ->and($search->matchesIdentifiers('نسخه ۲.۱۰ خطای E-104', 'خطای e-104 در نسخه 2.10'))->toBeTrue();
    $bot = LegalSetting::find(1);
    $bot->sources()->create(['title' => 'راهنما', 'body' => 'خطای E-104 در نسخه ۲.۱ فقط در ۱۰ دقیقه رفع می‌شود', 'active' => true, 'url' => '']);
    expect($search->local('خطای E-104 در نسخه ۲.۱۰', $bot->id))->toBeEmpty();
});
