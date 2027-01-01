<?php

use App\Models\LegalSetting;
use App\Models\Organization;
use App\Services\GraphKnowledge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function phase4Bot(array $attrs = []): LegalSetting
{
    return LegalSetting::create(array_merge([
        'name' => 'ربات آزمایشی', 'provider' => 'avalai', 'model' => 'x',
        'embedding_provider' => 'avalai', 'embedding_model' => 'y',
        'organization_id' => Organization::create(['name'=>'سازمان','slug'=>'org-'.uniqid()])->id,
    ], $attrs));
}

test('phase4 toggles default off and graph off means no expansion', function () {
    $bot = phase4Bot();
    expect($bot->rag_graph)->toBeFalse()
        ->and($bot->rag_local_embedding)->toBeFalse()
        ->and(app(GraphKnowledge::class)->expand($bot, 'ماده ۵'))->toBe([]);
    expect(fn () => app(GraphKnowledge::class)->build($bot))->toThrow(RuntimeException::class);
});

test('graph build sync delete and cross-tenant isolation', function () {
    Http::fake(['*/graph/extract' => Http::response([
        'contract' => 'rag-contract-v3',
        'entities' => [['name' => 'مهلت اعتراض', 'type' => 'term', 'chunks' => [0]]],
        'relations' => [['from' => 'مهلت اعتراض', 'to' => 'ماده ۵', 'relation' => 'co_occurs', 'chunk_index' => 0]],
    ])]);
    $bot = phase4Bot(['rag_graph' => true]);
    $other = phase4Bot(['rag_graph' => true, 'name' => 'دیگر']);
    $source = $bot->sources()->create(['title' => 'قانون', 'url' => '',
        'body' => 'ماده ۵ درباره «مهلت اعتراض» پانزده روز است', 'active' => true]);
    $result = app(GraphKnowledge::class)->build($bot);
    expect($result['entities'])->toBe(1);
    expect(app(GraphKnowledge::class)->expand($bot, 'مهلت اعتراض چیست؟'))->not->toBeEmpty();
    // Same entity name, different org/bot: nothing leaks.
    expect(app(GraphKnowledge::class)->expand($other, 'مهلت اعتراض چیست؟'))->toBe([]);
    // Duplicate sync: no re-extraction rows.
    app(GraphKnowledge::class)->syncSource($bot, $source);
    expect(DB::table('knowledge_graph_entities')->where('bot_id', $bot->id)->count())->toBe(1);
    // Delete sync removes anchors immediately.
    app(GraphKnowledge::class)->forgetSource($bot, $source->id);
    expect(app(GraphKnowledge::class)->expand($bot, 'مهلت اعتراض'))->toBe([]);
});

test('graph worker down falls back to laravel extraction', function () {
    Http::fake(['*' => Http::response('down', 500)]);
    $bot = phase4Bot(['rag_graph' => true]);
    $bot->sources()->create(['title' => 'قانون', 'url' => '',
        'body' => 'ماده ۵ درباره «مهلت اعتراض» است', 'active' => true]);
    $result = app(GraphKnowledge::class)->build($bot);
    expect($result['entities'])->toBeGreaterThan(0);
});

test('graph cost cap stops before build', function () {
    $bot = phase4Bot(['rag_graph' => true, 'rag_graph_cost_cap' => 0]);
    $bot->sources()->create(['title' => 'قانون', 'url' => '',
        'body' => str_repeat('متن قانونی ', 500), 'active' => true]);
    expect(fn () => app(GraphKnowledge::class)->build($bot))->toThrow(RuntimeException::class);
    expect(DB::table('knowledge_graph_runs')->where('bot_id', $bot->id)
        ->value('state'))->toBe('stopped_cost_cap');
});
