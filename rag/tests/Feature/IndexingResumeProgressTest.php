<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\User;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function embeddingOkResponse($request)
{
    $inputs = $request['input'] ?? [];

    return Http::response([
        'data' => collect($inputs)->map(fn ($text, $i) => ['embedding' => [0.6, 0.8], 'index' => $i])->all(),
        'usage' => ['total_tokens' => 10],
    ], 200);
}

test('large source saves chunks per batch, progress is real, retry resumes', function () {
    config([
        'legal.providers.avalai.key' => 'test',
        'legal.embedding.retries' => 0,
        'legal.indexing.batch' => 2,
        'legal.indexing.concurrency' => 1,
    ]);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small']);
    // ~5600 chars -> 6 chunks -> 3 batches of 2.
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'قانون', 'url' => '',
        'body' => str_repeat('قانون ', 933), 'active' => true, 'index_state' => 'pending', // ~5600 chars
    ]);
    $source->forceFill(['revision' => 'rev-resume'])->save();
    expect($source->totalChunkEstimate(0))->toBe(6);

    // First attempt: two batches land, third fails (provider down).
    $calls = 0;
    $healthy = false;
    Http::fake(function ($request) use (&$calls, &$healthy) {
        $calls++;

        return ($healthy || $calls <= 2) ? embeddingOkResponse($request) : Http::response(['error' => 'down'], 503);
    });
    $job = new IndexSource($source->id, 'rev-resume');
    try {
        $job->handle(app(VectorSearch::class));
        $this->fail('expected the provider failure to bubble for queue retry');
    } catch (Throwable) {
    }
    $saved = DB::table('knowledge_chunks')->where('source_id', $source->id)->count();
    expect($saved)->toBe(4)
        ->and($source->fresh()->index_state)->toBe('embedding')
        ->and($source->fresh()->indexProgress())->toBeGreaterThan(0)
        ->and($source->fresh()->indexProgress())->toBeLessThan(100);

    // Retry with a healthy provider: only the missing chunks are embedded.
    $calls = 0;
    $healthy = true;
    $job->handle(app(VectorSearch::class));

    $total = $source->fresh()->totalChunkEstimate();
    expect($source->fresh()->index_state)->toBe('ready')
        ->and(DB::table('knowledge_chunks')->where('source_id', $source->id)->count())->toBe($total)
        ->and($calls)->toBe(1) // one batch of the 2 remaining chunks, no re-embed
        ->and($source->fresh()->indexProgress())->toBe(100);
});

test('job timeout is long and queue worker timeout exceeds it', function () {
    $job = new IndexSource(1, 'rev');
    expect($job->timeout)->toBeGreaterThanOrEqual(3600)
        ->and($job->tries)->toBeGreaterThanOrEqual(3);
    $entrypoint = file_get_contents(base_path('docker/entrypoint.sh'));
    expect($entrypoint)->toContain('--timeout=3660')
        ->not->toContain('--timeout=75');
});

test('timeout failure wording says job timeout, not invalid response', function () {
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small']);
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'قانون', 'url' => '', 'body' => 'متن',
        'active' => true, 'index_state' => 'embedding',
    ]);
    $source->forceFill(['revision' => 'rev-timeout'])->save();

    (new IndexSource($source->id, 'rev-timeout'))
        ->failed(new RuntimeException('App\\Jobs\\IndexSource has timed out.'));

    $error = $source->fresh()->index_error;
    expect($source->fresh()->index_state)->toBe('failed')
        ->and($error)->toContain('تایم‌اوت جاب')
        ->and($error)->toContain('تلاش مجدد')
        ->not->toContain('پاسخ معتبر نداد');
});

test('ready notification fires once on transition, not on reload', function () {
    $admin = User::factory()->create(['legal_admin' => true]);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_model' => 'text-embedding-3-small', 'organization_id' => $admin->ensureOrganization()->id]);
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'قانون آیین دادرسی', 'url' => '', 'body' => 'متن قانون',
        'active' => true, 'index_state' => 'embedding',
    ]);
    DB::table('knowledge_chunks')->insert([
        'source_id' => $source->id, 'profile' => 'test', 'excerpt' => 'قطعه',
        'embedding' => json_encode([0.6, 0.8]),
    ]);

    $component = Livewire::actingAs($admin)
        ->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->set('seenStates', [$source->id => 'embedding']);

    $source->update(['index_state' => 'ready']);
    $component->call('pollSources')
        ->assertNotified(__('ui.knowledge_management.s92').'قانون آیین دادرسی')
        ->assertSet('seenStates.'.$source->id, 'ready');

    // Already-ready on a fresh page load: seen state starts at ready, so
    // polling sees no transition and sends nothing.
    Livewire::actingAs($admin)
        ->test(KnowledgeManagement::class)
        ->set('botId', $bot->id)
        ->call('pollSources')
        ->assertSet('seenStates', fn ($states) => ($states[$source->id] ?? $states[(string) $source->id] ?? null) === 'ready');
});

test('concurrent batches embed a large source and save every chunk', function () {
    config([
        'legal.providers.avalai.key' => 'test',
        'legal.embedding.retries' => 0,
        'legal.indexing.batch' => 2,
        'legal.indexing.concurrency' => 3,
    ]);
    $bot = LegalSetting::create(['name' => 'ربات', 'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small']);
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'قانون', 'url' => '',
        'body' => str_repeat('قانون ', 933), 'active' => true, 'index_state' => 'pending',
    ]);
    $source->forceFill(['revision' => 'rev-concurrent'])->save();
    $calls = 0;
    Http::fake(function ($request) use (&$calls) {
        $calls++;

        return embeddingOkResponse($request);
    });

    (new IndexSource($source->id, 'rev-concurrent'))->handle(app(VectorSearch::class));

    expect($source->fresh()->index_state)->toBe('ready')
        ->and(DB::table('knowledge_chunks')->where('source_id', $source->id)->count())->toBe(6)
        ->and($calls)->toBe(3);
});
