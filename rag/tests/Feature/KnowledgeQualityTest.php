<?php
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\User;
use App\Services\DocumentExtractor;
use App\Services\Evaluator;
use App\Services\KnowledgeSync;
use App\Services\LawSearch;
use App\Services\PersianText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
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
