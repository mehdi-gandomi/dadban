<?php
use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
uses(RefreshDatabase::class);

function insertChunks(LegalSource $source, int $count): void
{
    for ($i = 0; $i < $count; $i++) {
        DB::table('knowledge_chunks')->insert([
            'source_id' => $source->id,
            'profile' => 'test',
            'excerpt' => 'قطعه '.$i,
            'embedding' => json_encode([0.1, 0.2]),
        ]);
    }
}

test('ready chunk count never exceeds total and progress reads ready of total', function () {
    $bot = LegalSetting::create(['name' => 'دادبان', 'embedding_model' => 'text-embedding-3-small']);
    // 5600 chars chunk into exactly 6 pieces under the article-aware
    // chunker (max 1000 chars); estimate must match the real chunker.
    $source = LegalSource::create([
        'bot_id' => $bot->id, 'title' => 'مستاجر', 'url' => '',
        'body' => str_repeat('م', 5600), 'active' => true, 'index_state' => 'embedding',
    ]);
    expect($source->totalChunkEstimate(0))->toBe(6);

    insertChunks($source, 4);
    expect($source->readyChunkCount())->toBe(4)
        ->and($source->totalChunkEstimate())->toBe(6)
        ->and($source->indexProgress())->toBe(67);

    insertChunks($source, 2);
    $source->update(['index_state' => 'ready']);
    expect($source->readyChunkCount())->toBe(6)
        ->and($source->totalChunkEstimate())->toBe(6)
        ->and($source->indexProgress())->toBe(100);
});

test('both progress displays use ready of total wording from the model count', function () {
    $relation = file_get_contents(app_path('Filament/Resources/LegalSettings/RelationManagers/SourcesRelationManager.php'));
    $blade = file_get_contents(resource_path('views/filament/pages/knowledge-management.blade.php'));
    $page = file_get_contents(app_path('Filament/Pages/KnowledgeManagement.php'));
    expect($relation)->toContain('totalChunkEstimate($readyChunks)')->toContain("ui.knowledge_management.s91")
        ->and($blade)->toContain('ui.knowledge_management.s91')
        ->and($page)->toContain('totalChunkEstimate($source->chunk_count)')
        ->and($page)->not->toContain('/ 1050');
    expect(__('ui.knowledge_management.s77'))->toBe('از')
        ->and(__('ui.knowledge_management.s91'))->toBe('قطعه آماده');
});
