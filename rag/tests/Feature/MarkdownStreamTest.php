<?php

use App\Models\LegalSetting;
use App\Services\MarkdownRenderer;
use App\Services\ModelGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('markdown renders headings lists bold code tables and links safely', function () {
    $html = MarkdownRenderer::render("# تیتر\n\n- **مهم** و `کد`\n\n| الف | ب |\n|---|---|\n| ۱ | ۲ |\n\n[لینک](https://example.com)");
    expect($html)->toContain('<h1>تیتر</h1>')->toContain('<strong>مهم</strong>')
        ->toContain('<code>کد</code>')->toContain('<table>')->toContain('href="https://example.com"');
});

test('markdown strips raw html and unsafe links', function () {
    $html = MarkdownRenderer::render('<script>alert(1)</script> [بد](javascript:alert(1))');
    expect($html)->not->toContain('<script>')->not->toContain('javascript:');
});

test('widget renders markdown and types streamed deltas gradually', function () {
    $widget = file_get_contents(resource_path('views/widget.blade.php'));
    expect($widget)->toContain('/markdown.js')->toContain('dadbanMarkdown')
        ->toContain('draftTimer')->toContain('draftRaw');
    $js = file_get_contents(public_path('markdown.js'));
    expect($js)->toContain('dadbanMarkdown')->toContain('&lt;');
});

test('non-stream provider answer is emitted word by word as typing fallback', function () {
    config(['legal.providers.avalai.url' => 'https://api.avalai.ir/v1', 'legal.providers.avalai.key' => 'test-key']);
    Http::fake(['api.avalai.ir/*' => Http::response(['choices' => [['message' => ['content' => 'سلام دنیا **مهم**']]]], 200)]);
    $bot = LegalSetting::find(1);
    $bot->update(['provider' => 'avalai', 'model' => 'gpt-4o-mini', 'stream' => false]);
    $parts = [];
    $answer = app(ModelGateway::class)->chat($bot, 'سلام؟', [], 'visitor', function ($delta) use (&$parts) {
        $parts[] = $delta;
    });
    expect($answer)->toBe('سلام دنیا **مهم**')->and(count($parts))->toBeGreaterThan(1)
        ->and(implode('', $parts))->toBe($answer);
});
