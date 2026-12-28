<?php

use App\Models\LegalSetting;
use App\Models\User;
use App\Services\LegalAnswer;
use App\Services\ModelGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('filament lists bots for the administrator', function () {
    $this->actingAs(User::factory()->create(['legal_admin' => true]))->get('/admin/legal-settings')->assertOk()->assertSee('دادبان');
});
test('documents are embedded, retrieved by similarity, and removed when unpublished', function () {
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['*/embeddings' => Http::response(['data' => [['embedding' => [0.2, 0.9], 'index' => 0]]])]);
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['embedding_model' => 'example', 'dadras' => false]);
    $source = ['title' => 'حمل کالا', 'url' => 'https://example.org', 'body' => 'تحویل طی دو روز است.'];
    $this->actingAs(User::factory()->create(['legal_admin' => true]))->post('/admin/1/sources', $source + ['active' => 1])->assertRedirect();
    $this->assertDatabaseHas('legal_sources', ['index_state' => 'ready']);
    $this->assertDatabaseCount('knowledge_chunks', 1);
    $engine = app(LegalAnswer::class);
    expect($engine->answer('زمان ارسال', true, $bot)['refs'][0]['title'])->toBe('حمل کالا');
    expect($engine->answer('زمان ارسال', false, $bot)['refs'])->toBeEmpty();
    $other = LegalSetting::create(['name' => 'other', 'dadras' => false, 'embedding_model' => 'example', 'embedding_provider' => 'avalai']);
    expect($engine->answer('زمان ارسال', true, $other)['refs'])->toBeEmpty();
    $this->post('/admin/1/sources/'.$bot->sources()->sole()->id, $source)->assertRedirect();
    $this->assertDatabaseCount('knowledge_chunks', 0);
    Http::assertSentCount(2);
});
test('external engines support streaming and blocking without local knowledge', function (string $provider, bool $stream) {
    config(["legal.providers.$provider" => ['url' => 'https://service.test/api', 'key' => 'fake']]);
    $dify = $provider === 'dify';
    $event = $dify ? ['event' => 'message', 'answer' => 'سلام'] : ['choices' => [['delta' => ['content' => 'سلام']]]];
    $end = $dify ? '{"event":"message_end"}' : '[DONE]';
    $sse = 'data: '.json_encode($event)."\n\ndata: $end\n\n";
    $json = $dify ? ['answer' => 'سلام'] : ['choices' => [['message' => ['content' => 'سلام']]]];
    Http::fake(['*' => $stream ? Http::response($sse, 200, ['Content-Type' => 'text/event-stream']) : Http::response($json)]);
    $bot = LegalSetting::find(1);
    $bot->fill(['provider' => $provider, 'stream' => $stream]);
    $chunks = [];
    $result = app(LegalAnswer::class)->answer('پرسش', true, $bot, function ($text) use (&$chunks) {
        $chunks[] = $text;
    });
    expect($result['body'])->toBe('سلام')->and($chunks)->toBe(['سلام']); // blocking answers are emitted word by word as typing fallback
    Http::assertSent(fn ($r) => $dify ? $r['response_mode'] === ($stream ? 'streaming' : 'blocking') : $r['stream'] === $stream && $r['model'] === 'hoghooghi');
})->with([['openwebui', true], ['openwebui', false], ['dify', true], ['dify', false]]);
test('no credential goes to a remote cleartext endpoint', function () {
    Http::preventStrayRequests();
    config(['legal.providers.openwebui' => ['url' => 'http://example.org/api', 'key' => 'test']]);
    expect(fn () => app(ModelGateway::class)->request('openwebui', '/chat/completions', []))->toThrow(RuntimeException::class);
    Http::assertNothingSent();
});
