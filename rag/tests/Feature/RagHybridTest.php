<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Jobs\IndexSource;
use App\Models\LegalSetting;
use App\Models\User;
use App\Services\LegalAnswer;
use App\Services\PersianChunker;
use App\Services\PersianText;
use App\Services\VectorSearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/** Deterministic fake embeddings: one dimension per topic keyword. */
function ragFakeEmbeddings(): void
{
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake(['*/embeddings' => function ($request) {
        $texts = (array) $request['input'];
        $data = [];
        foreach ($texts as $i => $text) {
            $vector = [0.0, 0.0, 0.0, 0.0, 1.0];
            if (str_contains($text, 'مرجوعی') || str_contains($text, 'بازگشت کالا')) {
                $vector[0] = 1.0;
            }
            if (str_contains($text, 'بازداشت')) {
                $vector[1] = 1.0;
            }
            if (str_contains($text, 'سوزن') || str_contains($text, 'پایه چرخ') || str_contains($text, 'دوخت ضخیم')) {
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

function ragSeedChunk(LegalSetting $bot, string $title, string $child, ?string $parent = null, array $vector = [1, 0, 0, 0, 0]): int
{
    $source = $bot->sources()->create([
        'title' => $title, 'url' => '', 'body' => $parent ?: $child,
        'active' => true, 'index_state' => 'ready',
    ]);
    DB::table('knowledge_chunks')->insert([
        'source_id' => $source->id,
        'profile' => app(VectorSearch::class)->profile($bot),
        'excerpt' => $child,
        'parent_text' => $parent,
        'search_text' => PersianText::normalize($title.' '.$child),
        'chunk_index' => 0,
        'embedding' => json_encode($vector),
    ]);

    return $source->id;
}

test('hybrid retrieval finds exact codes and article numbers semantic search misses, and still abstains', function () {
    ragFakeEmbeddings();
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['embedding_model' => 'example', 'dadras' => false, 'rag_hybrid' => true, 'rag_rerank' => true, 'rag_parent_context' => true]);
    ragSeedChunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    ragSeedChunk($bot, 'راهنمای خطا', 'خطای E-104 یعنی سنسور نخ قطع است و با خاموش و روشن کردن رفع می‌شود.', null, [0, 0, 0, 0, 0.01]);
    ragSeedChunk($bot, 'قانون', 'ماده ۲۳۹ قرار بازداشت موقت باید مستدل و موجه باشد.', 'ماده ۲۳۹ قرار بازداشت موقت باید مستدل و موجه باشد و دلایل آن ذکر شود. تبصره: تمدید بازداشت نیازمند دلیل تازه است.', [0, 1, 0, 0, 0]);
    ragSeedChunk($bot, 'سوزن', 'برای دوخت ضخیم سوزن شماره شانزده مناسب است.', null, [0, 0, 1, 0, 0]);
    ragSeedChunk($bot, 'پایه', 'پایه چرخ مخصوص دوخت ضخیم فشار بیشتری وارد می‌کند.', null, [0, 0, 1, 0, 0]);
    $other = LegalSetting::create(['name' => 'other', 'dadras' => false, 'embedding_model' => 'example', 'embedding_provider' => 'avalai']);
    ragSeedChunk($other, 'محرمانه', 'خطای E-104 در ربات دیگر نباید دیده شود.', null, [0, 0, 0, 0, 0.01]);

    $vectors = app(VectorSearch::class);
    $cases = [
        // [question, expected title or null for abstention]
        ['شرایط بازگشت کالا چیست؟', 'مرجوعی'],
        ['خطای E-104 یعنی چه؟', 'راهنمای خطا'],
        ['ماده ۲۳۹ چه می‌گوید؟', 'قانون'],
        ['برای دوخت ضخیم چه سوزن و پایه چرخ لازم است؟', 'سوزن'],
        ['آب‌وهوای فردا در تهران چطور است؟', null],
    ];
    $semanticHits = 0;
    $hybridHits = 0;
    $answerable = 0;
    foreach ($cases as [$question, $expected]) {
        $result = $vectors->findDetailed($bot, $question, 10);
        expect($result['timings'])->toHaveKeys(['embedding_ms', 'retrieval_ms', 'rerank_ms', 'total_ms']);
        $titles = array_column($result['refs'], 'title');
        expect($titles)->not->toContain('محرمانه');
        if ($expected === null) {
            expect($result['refs'])->toBeEmpty();

            continue;
        }
        $answerable++;
        // Baseline: semantic-only ranking of the same candidates.
        $semanticOnly = collect($result['refs'])->filter(fn ($ref) => ($ref['semantic_score'] ?? 0) >= 0.45)
            ->sortByDesc('semantic_score')->pluck('title')->all();
        $semanticHits += in_array($expected, array_slice($semanticOnly, 0, 4), true) ? 1 : 0;
        $hybridHits += in_array($expected, array_slice($titles, 0, 4), true) ? 1 : 0;
        if ($expected === 'سوزن') {
            // Multi-document: both sewing sources must be in the top two.
            expect(array_slice($titles, 0, 2))->toContain('سوزن')->toContain('پایه');
        } else {
            expect($titles[0] ?? null)->toBe($expected);
        }
    }
    // A/B evidence: hybrid recall must not be worse, code case improves it.
    expect($hybridHits)->toBe($answerable)
        ->and($hybridHits)->toBeGreaterThan($semanticHits);

    // Parent context reaches the answer while the child stays searchable.
    $law = $vectors->findDetailed($bot, 'ماده ۲۳۹ چه می‌گوید؟', 4)['refs'][0];
    expect($law['text'])->toContain('تبصره')
        ->and($law['child_text'])->not->toContain('تبصره');
});

test('indexing stores parent, search text, chunk index and stage timings', function () {
    ragFakeEmbeddings();
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['embedding_model' => 'example', 'dadras' => false]);
    $long = 'ماده ۱۵۰ '.str_repeat('اگر متهم قبل از صدور حکم مبتلا به جنون شود تعقیب متوقف می‌شود. ', 30);
    $source = $bot->sources()->create([
        'title' => 'قانون', 'url' => '', 'body' => $long, 'active' => true, 'index_state' => 'pending',
    ]);
    IndexSource::schedule($source);
    $source->refresh();
    expect($source->index_state)->toBe('ready');
    $chunk = DB::table('knowledge_chunks')->where('source_id', $source->id)->first();
    expect($chunk->parent_text)->toContain('ماده ۱۵۰')
        ->and($chunk->search_text)->toContain('جنون')
        ->and($chunk->chunk_index)->toBe(0);
    $timings = json_decode($source->index_timings, true);
    expect($timings)->toHaveKeys(['chunking_ms', 'embedding_ms', 'storage_ms', 'total_ms', 'chunks']);
});

test('answer carries stage timings and records them without the question text', function () {
    ragFakeEmbeddings();
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['embedding_model' => 'example', 'dadras' => false, 'model' => null, 'rag_hybrid' => true, 'rag_rerank' => true, 'rag_parent_context' => true]);
    ragSeedChunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز پس از تحویل است.');
    $result = app(LegalAnswer::class)->answer('شرایط مرجوعی کالا چیست؟', true, $bot);
    expect($result['refs'][0]['title'])->toBe('مرجوعی')
        ->and($result['timings'])->toHaveKeys(['embedding_ms', 'retrieval_ms', 'rerank_ms', 'llm_first_token_ms', 'total_ms']);
    $event = DB::table('usage_events')->where('channel', 'rag_timing')->latest('id')->first();
    if ($bot->organization_id) {
        expect($event)->not->toBeNull()
            ->and($event->meta)->not->toContain('مرجوعی کالا چیست');
    }
});

test('panel retrieval test is tenant isolated and chunk preview shows parent', function () {
    ragFakeEmbeddings();
    $bot = LegalSetting::findOrFail(1);
    $bot->update(['embedding_model' => 'example', 'dadras' => false]);
    $sourceId = ragSeedChunk($bot, 'راهنما', 'خطای E-104 یعنی سنسور نخ قطع است.', 'بخش خطاها: خطای E-104 یعنی سنسور نخ قطع است و راه حل آن تعویض سنسور است.', [0, 0, 0, 0, 0.01]);
    $this->actingAs(User::factory()->create(['legal_admin' => true]));
    $page = new KnowledgeManagement;
    $page->botId = $bot->id;
    $page->retrievalQuestion = 'خطای E-104 یعنی چه؟';
    $page->testRetrieval();
    expect($page->retrievalResult['refs'][0]['title'])->toBe('راهنما')
        ->and($page->retrievalResult['timings'])->toHaveKeys(['embedding_ms', 'retrieval_ms', 'rerank_ms', 'total_ms']);
    $page->chunksSourceId = $sourceId;
    $chunks = $page->getChunks();
    expect($chunks[0]['text'])->toContain('سنسور نخ')
        ->and($chunks[0]['parent'])->toContain('تعویض سنسور');
});

test('chunker contract matches the shared golden sample and migration columns exist', function () {
    $golden = json_decode(file_get_contents(__DIR__.'/../fixtures/rag_golden.json'), true);
    expect(PersianChunker::CONTRACT)->toBe($golden['contract']);
    $pairs = PersianChunker::parents($golden['body']);
    expect($pairs)->toHaveCount($golden['expected_children'])
        ->and($pairs[0]['text'])->toStartWith($golden['expected_first_article'])
        ->and($pairs[0]['parent'])->toContain($golden['expected_parent_contains']);
    expect(Schema::hasColumn('knowledge_chunks', 'parent_text'))->toBeTrue()
        ->and(Schema::hasColumn('knowledge_chunks', 'search_text'))->toBeTrue()
        ->and(Schema::hasColumn('legal_sources', 'index_timings'))->toBeTrue();
});

test('toggles off keeps the old semantic-only path and child text', function () {
    ragFakeEmbeddings();
    $bot = LegalSetting::findOrFail(1);
    // Existing bot defaults: all three toggles off.
    $bot->update(['embedding_model' => 'example', 'dadras' => false]);
    expect($bot->fresh()->rag_hybrid)->toBeFalse()
        ->and($bot->fresh()->rag_rerank)->toBeFalse()
        ->and($bot->fresh()->rag_parent_context)->toBeFalse();
    ragSeedChunk($bot, 'راهنمای خطا', 'خطای E-104 یعنی سنسور نخ قطع است.', 'والد کامل خطای E-104 با راه حل تعویض سنسور.', [0, 0, 0, 0, 0.01]);
    ragSeedChunk($bot, 'مرجوعی', 'شرایط مرجوعی کالا تا هفت روز است.', 'والد مرجوعی با جزئیات بیشتر.');
    $vectors = app(VectorSearch::class);
    // Old path: exact-code chunk is not rescued by text search.
    expect($vectors->findDetailed($bot, 'خطای E-104 یعنی چه؟', 10)['refs'])->toBeEmpty();
    // Old path: answer context is the child chunk, not the parent.
    $ref = $vectors->findDetailed($bot, 'شرایط مرجوعی کالا چیست؟', 10)['refs'][0];
    expect($ref['text'])->toBe('شرایط مرجوعی کالا تا هفت روز است.')
        ->and($ref)->not->toHaveKey('rerank_score');
    // Enabling the toggles switches the same bot to the new path.
    $bot->update(['rag_hybrid' => true, 'rag_rerank' => true, 'rag_parent_context' => true]);
    $code = $vectors->findDetailed($bot->fresh(), 'خطای E-104 یعنی چه؟', 10)['refs'][0];
    expect($code['title'])->toBe('راهنمای خطا')
        ->and($code['text'])->toContain('والد کامل')
        ->and($code)->toHaveKey('rerank_score');
});
