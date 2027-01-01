<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\UnansweredQuestion;
use App\Models\User;
use App\Services\ApproxVectorIndex;
use App\Services\ContentManager;
use App\Services\IndexEstimator;
use App\Services\IndexFairQueue;
use App\Services\KnowledgeCache;
use App\Services\KnowledgeLoop;
use App\Services\LegalAnswer;
use App\Services\MetadataFilter;
use App\Services\PersianChunker;
use App\Services\PersianText;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/** Deterministic fake embeddings + a request counter (no paid credit). */
function p3FakeEmbeddings(?array &$counter = null): void
{
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['*/embeddings' => function ($request) use (&$counter) {
        $texts = (array) $request['input'];
        if ($counter !== null) {
            $counter['requests'] = ($counter['requests'] ?? 0) + 1;
            $counter['texts'] = ($counter['texts'] ?? 0) + count($texts);
        }
        $data = [];
        foreach ($texts as $i => $text) {
            $vector = [0.0, 0.0, 0.0, 0.0, 0.1];
            if (str_contains($text, 'مرجوعی') || str_contains($text, 'بازگشت کالا')) {
                $vector[0] = 1.0;
            }
            if (str_contains($text, 'بازداشت')) {
                $vector[1] = 1.0;
            }
            if (str_contains($text, 'سوزن') || str_contains($text, 'چرخ')) {
                $vector[2] = 1.0;
            }
            if (str_contains($text, 'ارسال') || str_contains($text, 'تحویل')) {
                $vector[3] = 1.0;
            }
            $data[] = ['embedding' => $vector, 'index' => $i];
        }

        return Http::response(['data' => $data, 'usage' => ['total_tokens' => 10]]);
    }]);
}

function p3Bot(array $attrs = []): LegalSetting
{
    $bot = LegalSetting::findOrFail(1);
    $bot->update(array_merge(['embedding_model' => 'example', 'embedding_provider' => 'avalai',
        'dadras' => false, 'model' => null], $attrs));

    return $bot->fresh();
}

function p3Chunk(LegalSetting $bot, string $title, string $child, array $vector = [1, 0, 0, 0, 0], array $sourceAttrs = []): LegalSource
{
    $source = $bot->sources()->create(array_merge([
        'title' => $title, 'url' => '', 'body' => $child,
        'active' => true, 'index_state' => 'ready',
    ], $sourceAttrs));
    DB::table('knowledge_chunks')->insert([
        'source_id' => $source->id,
        'profile' => app(VectorSearch::class)->profile($bot),
        'excerpt' => $child, 'parent_text' => $child,
        'search_text' => PersianText::normalize($title.' '.$child),
        'chunk_index' => 0, 'embedding' => json_encode($vector),
        'heading_path' => 'بخش '.$title, 'char_start' => 0, 'char_end' => mb_strlen($child),
    ]);

    return $source;
}

test('phase3 defaults are off and old bot behaviour is unchanged', function () {
    p3FakeEmbeddings();
    $bot = p3Bot();
    expect($bot->rag_metadata_filter)->toBeFalse()
        ->and($bot->rag_cache)->toBeFalse()
        ->and($bot->rag_answer_history)->toBeFalse()
        ->and($bot->rag_approx_index)->toBeFalse()
        ->and($bot->rag_abstain_threshold)->toBeNull()
        ->and(app(VectorSearch::class)->abstainThreshold($bot))->toBe(0.45);
    p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    $result = app(VectorSearch::class)->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4);
    expect($result['refs'][0]['title'])->toBe('مرجوعی')
        ->and($result['metadata_filter'])->toBe(['applied' => [], 'fallback' => false])
        ->and(DB::table('embedding_cache')->count())->toBe(0);
});

test('metadata filter scopes retrieval, empty result falls back with explicit flag', function () {
    p3FakeEmbeddings();
    $bot = p3Bot(['rag_metadata_filter' => true, 'rag_hybrid' => true]);
    $a = p3Chunk($bot, 'راهنمای مدل الف', 'شرایط مرجوعی مدل الف تا هفت روز است.');
    $b = p3Chunk($bot, 'راهنمای مدل ب', 'شرایط مرجوعی مدل ب تا سی روز است.');
    $meta = app(MetadataFilter::class);
    $meta->defineField($bot, 'model', 'مدل دستگاه');
    $meta->defineField($bot, 'valid_until', 'تاریخ اعتبار', 'date');
    expect($meta->setSourceValue($bot, $a->id, 'model', 'مدل الف'))->toBeTrue()
        ->and($meta->setSourceValue($bot, $b->id, 'model', 'مدل ب'))->toBeTrue();
    $vectors = app(VectorSearch::class);

    $scoped = $vectors->findDetailed($bot, 'شرایط مرجوعی مدل الف چیست؟', 4);
    expect($scoped['metadata_filter']['applied'])->toBe(['model' => 'مدل الف'])
        ->and($scoped['metadata_filter']['fallback'])->toBeFalse()
        ->and(array_column($scoped['refs'], 'title'))->toBe(['راهنمای مدل الف']);

    // Explicit panel filter with no match: retry unfiltered, flagged.
    $fallback = $vectors->findDetailed($bot, 'شرایط مرجوعی چیست؟', 4, preview: true, filters: ['model' => 'مدل ناموجود']);
    expect($fallback['metadata_filter']['fallback'])->toBeTrue()
        ->and($fallback['refs'])->not->toBeEmpty();

    // Expired validity date excludes the source while feature is on.
    $meta->setSourceValue($bot, $a->id, 'valid_until', now()->subDay()->toDateString());
    $expired = $vectors->findDetailed($bot, 'شرایط مرجوعی مدل الف چیست؟', 4);
    expect(array_column($expired['refs'], 'title'))->not->toContain('راهنمای مدل الف')
        ->and($expired['metadata_filter']['fallback'])->toBeTrue();

    // Cross-tenant: another bot's field/value never filters this bot.
    $other = LegalSetting::create(['name' => 'other', 'embedding_model' => 'example', 'embedding_provider' => 'avalai', 'rag_metadata_filter' => true]);
    $meta->defineField($other, 'model', 'مدل');
    expect($meta->setSourceValue($other, $a->id, 'model', 'مدل الف'))->toBeFalse()
        ->and($meta->detect($other, 'شرایط مرجوعی مدل الف چیست؟'))->toBe([]);
});

test('embedding cache dedupes, answer cache invalidates on edit, hits recorded, tenant isolated', function () {
    $counter = [];
    p3FakeEmbeddings($counter);
    $bot = p3Bot(['rag_cache' => true, 'rag_hybrid' => true]);
    $vectors = app(VectorSearch::class);
    $vectors->embed($bot, ['شرایط مرجوعی کالا', 'شرایط مرجوعی کالا', 'زمان ارسال سفارش']);
    expect($counter['texts'])->toBe(2); // duplicate not re-sent
    $vectors->embed($bot, ['شرایط مرجوعی کالا']);
    expect($counter['texts'])->toBe(2); // served from cache
    expect(app(KnowledgeCache::class)->stats($bot)['embedding_hits'])->toBeGreaterThan(0);

    $source = p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    $first = app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot);
    expect($first['body'])->toContain('هفت روز')->and($first['cache_hit'] ?? false)->toBeFalse();
    $second = app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot->fresh());
    expect($second['cache_hit'])->toBeTrue()->and($second['body'])->toBe($first['body']);

    // Edited source bumps knowledge version: stale answer never returns.
    $source->update(['body' => 'شرایط مرجوعی کالا تا سی روز پس از تحویل است.']);
    DB::table('knowledge_chunks')->where('source_id', $source->id)
        ->update(['excerpt' => 'شرایط مرجوعی کالا تا سی روز پس از تحویل است.',
            'parent_text' => 'شرایط مرجوعی کالا تا سی روز پس از تحویل است.']);
    $third = app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot->fresh());
    expect($third['cache_hit'] ?? false)->toBeFalse()->and($third['body'])->toContain('سی روز');

    // Cross-tenant: same question on another bot/org is not a hit.
    $other = LegalSetting::create(['name' => 'other', 'embedding_model' => 'example',
        'embedding_provider' => 'avalai', 'rag_cache' => true, 'dadras' => false]);
    expect(app(KnowledgeCache::class)->answer($other, 'شرایط مرجوعی کالا چیست؟'))->toBeNull()
        ->and(app(KnowledgeCache::class)->embedding($other, 'شرایط مرجوعی کالا'))->toBeNull();

    // Off state: no cache rows are read or written.
    $bot->update(['rag_cache' => false]);
    $before = DB::table('embedding_cache')->count();
    $vectors->embed($bot->fresh(), ['متن تازه بدون کش']);
    expect(DB::table('embedding_cache')->count())->toBe($before);
});

test('fair queue cap, plan priority, cancel leaves no half state', function () {
    p3FakeEmbeddings();
    $bot = p3Bot();
    $fair = app(IndexFairQueue::class);
    config(['legal.indexing.org_concurrency' => 1]);
    $s1 = $bot->sources()->create(['title' => 'یک', 'url' => '', 'body' => 'متن یک', 'active' => true, 'index_state' => 'pending', 'revision' => (string) Str::uuid()]);
    $s2 = $bot->sources()->create(['title' => 'دو', 'url' => '', 'body' => 'متن دو', 'active' => true, 'index_state' => 'pending', 'revision' => (string) Str::uuid()]);
    $fair->register($s1, $bot);
    $fair->register($s2, $bot);
    expect($fair->tryAcquire($s1, $bot))->toBeTrue()
        ->and($fair->tryAcquire($s2, $bot))->toBeFalse() // org cap full
        ->and($fair->runningForOrg($bot->organization_id))->toBe(1);
    $fair->finish($s1);
    expect($fair->tryAcquire($s2, $bot))->toBeTrue();

    // Higher plan -> index-high queue.
    $org = Organization::find($bot->organization_id) ?? Organization::create(['name' => 'org']);
    $bot->update(['organization_id' => $org->id]);
    $plan = Plan::updateOrCreate(['code' => 'growth'], ['name' => 'رشد', 'sort' => 3,
        'limits' => ['index_concurrency' => 4], 'features' => ['index_priority' => true], 'is_active' => true]);
    DB::table('subscriptions')->insert(['organization_id' => $org->id, 'plan_id' => $plan->id,
        'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
    expect($fair->queueName($bot->fresh()))->toBe('index-high')
        ->and($fair->capFor($bot->fresh()))->toBe(4);
    Queue::fake();
    IndexSource::schedule($s2->fresh());
    Queue::assertPushedOn('index-high', IndexSource::class);

    // Cancel mid-index: partial chunks gone, explicit state.
    DB::table('knowledge_chunks')->insert(['source_id' => $s2->id, 'profile' => 'x',
        'excerpt' => 'نیمه', 'embedding' => json_encode([1, 0])]);
    $fair->cancel($s2->fresh());
    expect($s2->fresh()->index_state)->toBe('cancelled')
        ->and(DB::table('knowledge_chunks')->where('source_id', $s2->id)->count())->toBe(0)
        ->and(DB::table('index_slots')->where('source_id', $s2->id)->where('state', 'cancelled')->exists())->toBeTrue();
});

test('index estimate ties to plan cap and panel requires confirm over cap', function () {
    p3FakeEmbeddings();
    config(['legal.prices.avalai' => ['embedding' => 100.0]]);
    $bot = p3Bot(['llm_monthly_cap' => 0.01]);
    $estimate = app(IndexEstimator::class)->estimate($bot, 'سند', str_repeat('شرایط مرجوعی کالا و ارسال سفارش. ', 200));
    expect($estimate['chunks'])->toBeGreaterThan(1)
        ->and($estimate['tokens'])->toBeGreaterThan(0)
        ->and($estimate['cost'])->toBeGreaterThan(0)
        ->and($estimate['seconds'])->toBeGreaterThan(0)
        ->and($estimate['over_cap'])->toBeTrue();

    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $page = new KnowledgeManagement;
    $page->botId = $bot->id;
    $page->textTitle = 'سند بزرگ';
    $page->textBody = str_repeat('شرایط مرجوعی کالا و ارسال سفارش. ', 200);
    $page->addText();
    expect(LegalSource::where('bot_id', $bot->id)->where('title', 'سند بزرگ')->exists())->toBeFalse()
        ->and($page->indexEstimate['over_cap'])->toBeTrue();
    $page->confirmOverCap = true;
    $page->addText();
    $source = LegalSource::where('bot_id', $bot->id)->where('title', 'سند بزرگ')->first();
    expect($source)->not->toBeNull()
        ->and(json_decode($source->index_estimate, true)['over_cap'])->toBeTrue();
});

test('unanswered loop: topic count last time, add qa from there, retest after fix', function () {
    p3FakeEmbeddings();
    $bot = p3Bot(['rag_hybrid' => true]);
    $loop = app(KnowledgeLoop::class);
    $loop->recordUnanswered($bot, 'هزینه تعویض سوزن چرخ چقدر است؟');
    $loop->recordUnanswered($bot, 'هزینه تعویض سوزن چرخ چقدر است؟');
    $row = UnansweredQuestion::where('bot_id', $bot->id)->first();
    expect($row->hits)->toBe(2)->and($row->topic)->not->toBe('')
        ->and($row->last_asked_at)->not->toBeNull()->and($row->status)->toBe('open');
    expect($loop->unansweredWithoutQa($bot))->toHaveCount(1);

    $qa = $loop->createQaFromUnanswered($bot, $row->id, 'تعویض سوزن رایگان است.', User::factory()->create());
    expect($qa)->not->toBeNull()->and($qa->owner_id)->not->toBeNull()
        ->and($row->fresh()->status)->toBe('resolved')
        ->and($row->fresh()->resolution_qa_id)->toBe($qa->id);

    // Retest a still-open question after adding knowledge.
    $loop->recordUnanswered($bot, 'شرایط مرجوعی کالا چیست؟');
    $open = UnansweredQuestion::where('bot_id', $bot->id)->where('status', 'open')->first();
    expect($loop->retest($bot, $open->id)['resolved'])->toBeFalse();
    p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    $retest = $loop->retest($bot, $open->id);
    expect($retest['resolved'])->toBeTrue()->and($open->fresh()->status)->toBe('resolved');

    // Unanswered recording now happens for every bot, not only catalog.
    $answer = app(LegalAnswer::class)->answer('آب‌وهوای فردا در تهران چطور است؟', true, $bot);
    expect($answer['refs'])->toBeEmpty()
        ->and(UnansweredQuestion::where('bot_id', $bot->id)->where('question', 'like', '%آب‌وهوا%')->exists())->toBeTrue();
});

test('prepared answer hit history, most used, owner and validity date', function () {
    p3FakeEmbeddings();
    $bot = p3Bot(['rag_hybrid' => true, 'rag_answer_history' => true, 'access_qa' => true]);
    $owner = User::factory()->create();
    $qa = app(ContentManager::class)->saveQa($bot, [
        'question' => 'شرایط مرجوعی کالا چیست؟', 'answer' => 'تا هفت روز پس از تحویل.',
        'active' => true, 'owner_id' => $owner->id, 'valid_until' => now()->addMonth()->toDateString(),
    ]);
    expect($qa->owner_id)->toBe($owner->id)->and($qa->valid_until)->not->toBeNull();
    $result = app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot->fresh());
    expect($result['body'])->toContain('هفت روز');
    $hit = DB::table('prepared_answer_hits')->where('qa_id', $qa->id)->first();
    expect($hit)->not->toBeNull()->and((float) $hit->similarity)->toBeGreaterThan(0)
        ->and($qa->fresh()->hit_count)->toBe(1)
        ->and(app(KnowledgeLoop::class)->mostUsedQa($bot)->first()->id)->toBe($qa->id);

    // Expired prepared answer is never served.
    $qa->update(['valid_until' => now()->subDay()->toDateString()]);
    $expired = app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot->fresh());
    expect($expired['body'])->not->toContain('تا هفت روز پس از تحویل.');

    // History off: no recording.
    $bot->update(['rag_answer_history' => false]);
    $qa->update(['valid_until' => now()->addMonth()->toDateString()]);
    app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot->fresh());
    expect(DB::table('prepared_answer_hits')->where('qa_id', $qa->id)->count())->toBe(1);
});

test('document lifecycle: archive separate from delete, hit counters, chunk disable immediate', function () {
    p3FakeEmbeddings();
    $bot = p3Bot();
    $source = p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    $chunkId = DB::table('knowledge_chunks')->where('source_id', $source->id)->value('id');
    $vectors = app(VectorSearch::class);
    $vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4);
    expect((int) DB::table('knowledge_chunks')->where('id', $chunkId)->value('hit_count'))->toBe(1)
        ->and((int) $source->fresh()->hit_count)->toBe(1);

    $loop = app(KnowledgeLoop::class);
    expect($loop->setChunkEnabled($bot, $chunkId, false))->toBeTrue();
    expect($vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4)['refs'])->toBeEmpty();
    $loop->setChunkEnabled($bot, $chunkId, true);
    expect($vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4)['refs'])->not->toBeEmpty();

    $actor = User::factory()->create();
    $loop->archive($source->fresh(), 'نسخه قدیمی', $actor);
    $archived = $source->fresh();
    expect($archived->archived_at)->not->toBeNull()
        ->and($archived->archive_reason)->toBe('نسخه قدیمی')
        ->and($archived->archived_by)->toBe($actor->id)
        ->and(LegalSource::find($source->id))->not->toBeNull() // not deleted
        ->and($vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4)['refs'])->toBeEmpty();
});

test('per-bot abstention threshold with preview before applying', function () {
    p3FakeEmbeddings();
    $bot = p3Bot();
    // Weak match: cosine 0.6 with the مرجوعی query vector.
    p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز است.', [0.6, 0, 0, 0, 0.8]);
    $vectors = app(VectorSearch::class);
    expect($vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4)['refs'])->not->toBeEmpty(); // 0.45 default
    expect($vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4, preview: true, thresholdOverride: 0.9)['refs'])->toBeEmpty();

    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $page = new KnowledgeManagement;
    $page->botId = $bot->id;
    $page->abstainThreshold = '0.9';
    $page->abstainQuestions = "شرایط مرجوعی کالا چیست؟\nآب‌وهوای فردا چطور است؟";
    $page->previewAbstention();
    expect($page->abstainPreview['total'])->toBe(2)
        ->and($page->abstainPreview['answered'])->toBe(0)
        ->and($bot->fresh()->rag_abstain_threshold)->toBeNull(); // preview does not apply
    $page->saveRagSettings();
    expect((float) $bot->fresh()->rag_abstain_threshold)->toBe(0.9)
        ->and($vectors->findDetailed($bot->fresh(), 'شرایط مرجوعی کالا چیست؟', 4)['refs'])->toBeEmpty();
});

test('approx index guards: off, sqlite and below threshold are exact no-ops; synthetic benchmark', function () {
    p3FakeEmbeddings();
    $bot = p3Bot();
    p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز است.');
    $approx = app(ApproxVectorIndex::class);
    expect($approx->shouldCreate($bot))->toBeFalse() // toggle off
        ->and($approx->ensure($bot)['created'])->toBeFalse();
    $bot->update(['rag_approx_index' => true]);
    expect($approx->shouldCreate($bot->fresh(), 'sqlite', 999999, 5))->toBeFalse() // local stays exact
        ->and($approx->shouldCreate($bot->fresh(), 'pgsql', 10, 5))->toBeFalse() // below threshold
        ->and($approx->shouldCreate($bot->fresh(), 'pgsql', $approx->threshold() + 1, 1024))->toBeTrue()
        ->and($approx->ensure($bot->fresh())['reason'])->toBe('not_pgsql_exact_search');
    $bench = $approx->benchmarkSynthetic(3000, 32, 10, 10);
    expect($bench['vectors'])->toBe(3000)
        ->and($bench['recall_at_k'])->toBeGreaterThan(0.5)
        ->and($bench['approx_ms'])->toBeLessThan($bench['exact_ms']);
});

test('chunker keeps heading path, exact span and repeats table header', function () {
    $body = "# راهنمای چرخ\n\n## نگهداری\n\nروغن‌کاری چرخ خیاطی را هر ماه انجام دهید و سوزن را بررسی کنید.\n\n"
        ."| قطعه | قیمت |\n|---|---|\n"
        .collect(range(1, 40))->map(fn ($i) => "| قطعه شماره {$i} برای چرخ خیاطی | {$i}000 |")->implode("\n");
    $pairs = PersianChunker::parents($body);
    $clean = PersianText::clean($body);
    $text = collect($pairs)->first(fn ($pair) => str_contains($pair['text'], 'روغن‌کاری'));
    expect($text['heading_path'])->toContain('راهنمای چرخ')->toContain('نگهداری')
        ->and(mb_substr($clean, $text['char_start'], $text['char_end'] - $text['char_start']))->toContain('روغن‌کاری');
    $tableChunks = collect($pairs)->filter(fn ($pair) => str_contains($pair['text'], 'قطعه شماره'));
    expect($tableChunks->count())->toBeGreaterThan(1);
    foreach ($tableChunks as $chunk) {
        expect($chunk['text'])->toStartWith('| قطعه | قیمت |');
    }

    // Indexing stores heading path + span; citation ref carries them.
    p3FakeEmbeddings();
    $bot = p3Bot();
    $source = $bot->sources()->create(['title' => 'راهنما', 'url' => '', 'active' => true,
        'body' => "# مرجوعی\n\nشرایط مرجوعی کالا تا هفت روز پس از تحویل است.", 'index_state' => 'pending']);
    IndexSource::schedule($source);
    $chunk = DB::table('knowledge_chunks')->where('source_id', $source->id)->first();
    expect($chunk->heading_path)->toContain('مرجوعی')
        ->and($chunk->char_start)->not->toBeNull()->and($chunk->char_end)->toBeGreaterThan($chunk->char_start);
    $ref = app(VectorSearch::class)->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 4)['refs'][0];
    expect($ref['heading_path'])->toContain('مرجوعی')->and($ref)->toHaveKeys(['char_start', 'char_end']);
});

test('golden set with phase3 features on is not worse than before', function () {
    p3FakeEmbeddings();
    $bot = p3Bot(['rag_hybrid' => true, 'rag_rerank' => true, 'rag_parent_context' => true,
        'rag_metadata_filter' => true, 'rag_cache' => true]);
    p3Chunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    p3Chunk($bot, 'راهنمای خطا', 'خطای E-104 یعنی سنسور نخ قطع است.', [0, 0, 0, 0, 0.01]);
    p3Chunk($bot, 'قانون', 'ماده ۲۳۹ قرار بازداشت موقت باید مستدل و موجه باشد.', [0, 1, 0, 0, 0]);
    p3Chunk($bot, 'سوزن', 'برای دوخت ضخیم سوزن شماره شانزده مناسب است.', [0, 0, 1, 0, 0]);
    $cases = [
        ['شرایط بازگشت کالا چیست؟', 'مرجوعی'],
        ['خطای E-104 یعنی چه؟', 'راهنمای خطا'],
        ['ماده ۲۳۹ چه می‌گوید؟', 'قانون'],
        ['برای دوخت ضخیم چه سوزن لازم است؟', 'سوزن'],
        ['آب‌وهوای فردا در تهران چطور است؟', null],
    ];
    foreach ($cases as [$question, $expected]) {
        $refs = app(VectorSearch::class)->findDetailed($bot, $question, 4)['refs'];
        if ($expected === null) {
            expect($refs)->toBeEmpty();
        } else {
            expect(array_column($refs, 'title'))->toContain($expected);
        }
    }
    expect(Schema::hasTable('embedding_cache'))->toBeTrue()
        ->and(Schema::hasTable('index_slots'))->toBeTrue()
        ->and(Schema::hasColumn('knowledge_chunks', 'heading_path'))->toBeTrue();
});
