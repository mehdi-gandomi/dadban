<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hybrid search + parent-child chunks + per-stage index timings.
 * Idempotent and safe on existing data: every column is nullable and
 * old chunks keep working (parent falls back to the chunk itself,
 * text search falls back to the excerpt) until the source is
 * re-indexed from the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('knowledge_chunks')) {
            Schema::table('knowledge_chunks', function (Blueprint $t) {
                if (! Schema::hasColumn('knowledge_chunks', 'parent_text')) {
                    $t->longText('parent_text')->nullable();
                }
                if (! Schema::hasColumn('knowledge_chunks', 'search_text')) {
                    $t->longText('search_text')->nullable();
                }
                if (! Schema::hasColumn('knowledge_chunks', 'chunk_index')) {
                    $t->unsignedInteger('chunk_index')->nullable();
                }
            });
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("CREATE INDEX IF NOT EXISTS knowledge_chunks_search_tsv_idx ON knowledge_chunks USING gin (to_tsvector('simple', coalesce(nullif(search_text, ''), excerpt)))");
            }
        }
        if (Schema::hasTable('legal_settings')) {
            Schema::table('legal_settings', function (Blueprint $t) {
                // New retrieval paths are opt-in per bot: existing bots
                // keep the exact old behaviour until an admin enables them.
                foreach (['rag_hybrid', 'rag_rerank', 'rag_parent_context'] as $column) {
                    if (! Schema::hasColumn('legal_settings', $column)) {
                        $t->boolean($column)->default(false);
                    }
                }
            });
        }
        if (Schema::hasTable('legal_sources') && ! Schema::hasColumn('legal_sources', 'index_timings')) {
            Schema::table('legal_sources', fn (Blueprint $t) => $t->text('index_timings')->nullable());
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS knowledge_chunks_search_tsv_idx');
        }
        if (Schema::hasTable('knowledge_chunks')) {
            $columns = array_values(array_filter(
                ['parent_text', 'search_text', 'chunk_index'],
                fn ($column) => Schema::hasColumn('knowledge_chunks', $column)
            ));
            if ($columns) {
                Schema::table('knowledge_chunks', fn (Blueprint $t) => $t->dropColumn($columns));
            }
        }
        if (Schema::hasTable('legal_settings')) {
            $columns = array_values(array_filter(
                ['rag_hybrid', 'rag_rerank', 'rag_parent_context'],
                fn ($column) => Schema::hasColumn('legal_settings', $column)
            ));
            if ($columns) {
                Schema::table('legal_settings', fn (Blueprint $t) => $t->dropColumn($columns));
            }
        }
        if (Schema::hasTable('legal_sources') && Schema::hasColumn('legal_sources', 'index_timings')) {
            Schema::table('legal_sources', fn (Blueprint $t) => $t->dropColumn('index_timings'));
        }
    }
};
