<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            // The embedding column stays dimension-free (vector) so models
            // with different dimensions (bge-m3 = 1024, AvalAI models may
            // differ) can share the table; rows are isolated by profile.
            // pgvector ANN indexes (HNSW/IVFFlat) need a fixed dimension,
            // so similarity search stays exact (cosine via <=>) and is
            // narrowed first by the profile index below.
            DB::statement('CREATE INDEX IF NOT EXISTS knowledge_chunks_profile_index ON knowledge_chunks (profile)');
            DB::statement('CREATE INDEX IF NOT EXISTS knowledge_chunks_source_profile_index ON knowledge_chunks (source_id, profile)');
        } else {
            Schema::table('knowledge_chunks', function (Blueprint $t) {
                $t->index('profile');
                $t->index(['source_id', 'profile']);
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS knowledge_chunks_profile_index');
            DB::statement('DROP INDEX IF EXISTS knowledge_chunks_source_profile_index');
        } else {
            Schema::table('knowledge_chunks', function (Blueprint $t) {
                $t->dropIndex(['profile']);
                $t->dropIndex(['source_id', 'profile']);
            });
        }
    }
};
