<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('embeddings are stored and searched in pgvector on pgsql', function () {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('pgvector path only runs on PostgreSQL (Docker / CI service).');
    }

    $extension = DB::selectOne("SELECT extname FROM pg_extension WHERE extname = 'vector'");
    expect($extension)->not->toBeNull();

    $sourceId = DB::table('legal_sources')->insertGetId([
        'bot_id' => 1,
        'title' => 'منبع تست',
        'url' => 'https://example.org',
        'body' => 'متن',
        'active' => true,
    ]);
    DB::table('knowledge_chunks')->insert([
        ['source_id' => $sourceId, 'profile' => 'test', 'excerpt' => 'نزدیک', 'embedding' => '[1,0,0]'],
        ['source_id' => $sourceId, 'profile' => 'test', 'excerpt' => 'دور', 'embedding' => '[0,1,0]'],
    ]);

    $rows = DB::table('knowledge_chunks')
        ->where('profile', 'test')
        ->selectRaw("excerpt, 1 - (embedding <=> '[1,0,0]'::vector) AS score")
        ->orderByDesc('score')
        ->get();

    expect($rows[0]->excerpt)->toBe('نزدیک')
        ->and((float) $rows[0]->score)->toBeGreaterThan(0.99);
});

test('knowledge chunks keep profile isolation on any driver', function () {
    $indexes = collect(DB::select(
        DB::getDriverName() === 'pgsql'
            ? "SELECT indexname AS name FROM pg_indexes WHERE tablename = 'knowledge_chunks'"
            : "SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = 'knowledge_chunks'"
    ))->pluck('name');

    expect($indexes)->toContain('knowledge_chunks_profile_index');
});
