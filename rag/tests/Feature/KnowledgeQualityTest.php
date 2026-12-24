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

test('docx and xlsx extraction', function () {
    $make = function (array $entries, string $name) {
        $path = tempnam(sys_get_temp_dir(), 'doc');
        $out = '';
        foreach ($entries as $k => $v) {
            $out .= "PK\x03\x04".pack('vvvvvVVVvv', 20, 0, 0, 0, 0, crc32($v), strlen($v), strlen($v), strlen($k), 0).$k.$v;
        }
        file_put_contents($path, $out);
        return new UploadedFile($path, $name, null, null, true);
    };
    $docx = $make(['word/document.xml' => '<w:document><w:p><w:r><w:t>متن سند</w:t></w:r></w:p></w:document>'], 'a.docx');
    expect(str_contains(app(DocumentExtractor::class)->extract($docx)['body'], 'متن سند'))->toBeTrue();
    $xlsx = $make([
        'xl/sharedStrings.xml' => '<sst><si><t>نام</t></si><si><t>قیمت</t></si></sst>',
        'xl/worksheets/sheet1.xml' => '<worksheet><sheetData><row><c t="s"><v>0</v></c><c t="s"><v>1</v></c></row></sheetData></worksheet>',
    ], 'a.xlsx');
    expect(str_contains(app(DocumentExtractor::class)->extract($xlsx)['body'], 'نام'))->toBeTrue();
});


test('playground, versions, rollback, unanswered and evaluation', function () {
    $admin = User::factory()->create(['legal_admin' => true]);
    $source = LegalSource::create(['bot_id' => 1, 'title' => 'مرجوعی', 'url' => 'https://example.org',
        'body' => 'شرایط مرجوعی کالا تا هفت روز است.', 'active' => true]);
    $this->actingAs($admin)->postJson('/admin/1/playground', ['q' => 'شرایط مرجوعی'])
        ->assertOk()->assertJsonPath('would_answer', true);
    $this->post('/admin/1/sources/'.$source->id, ['title' => 'مرجوعی', 'url' => 'https://example.org',
        'body' => 'متن تازه بدون جزئیات', 'active' => 1])->assertRedirect();
    expect($source->versions()->count())->toBe(1);
    $version = $source->versions()->first();
    $this->post("/admin/1/sources/{$source->id}/rollback/{$version->id}")->assertRedirect();
    expect(str_contains($source->fresh()->body, 'هفت روز'))->toBeTrue();
    $this->getJson('/admin/1/unanswered')->assertOk();
    $run = app(Evaluator::class)->run(LegalSetting::find(1));
    expect($run['total'])->toBeGreaterThan(0);
});

test('web sync versions changes and refuses http', function () {
    Http::fake(['https://example.org/page' => Http::response('<html><body>متن تازه صفحه</body></html>')]);
    $source = LegalSource::create(['bot_id' => 1, 'title' => 'وب', 'url' => 'https://example.org/page',
        'body' => 'قدیمی', 'active' => true, 'auto_sync' => true]);
    expect(app(KnowledgeSync::class)->sync($source))->toBeTrue()
        ->and(str_contains($source->fresh()->body, 'متن تازه'))->toBeTrue()
        ->and($source->versions()->count())->toBe(1);
    expect(fn () => app(KnowledgeSync::class)->fetch('http://example.org'))->toThrow(RuntimeException::class);
});
