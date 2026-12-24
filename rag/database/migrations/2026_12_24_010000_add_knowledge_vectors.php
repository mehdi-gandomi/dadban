<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_settings', function (Blueprint $t) {
            $t->boolean('stream')->default(false);
            $t->string('embedding_model')->nullable();
            $t->string('embedding_provider')->default('avalai');
        });
        Schema::table('legal_sources', function (Blueprint $t) {
            $t->string('index_state')->default('off');
            $t->uuid('revision')->nullable();
        });
        Schema::create('knowledge_chunks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained('legal_sources')->cascadeOnDelete();
            $t->string('profile');
            $t->text('excerpt');
            if (DB::getDriverName() !== 'pgsql') {
                $t->json('embedding');
            }
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            DB::statement('ALTER TABLE knowledge_chunks ADD COLUMN embedding vector NOT NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_chunks');
        Schema::table('legal_settings', fn (Blueprint $t) => $t->dropColumn(['stream', 'embedding_model', 'embedding_provider']));
        Schema::table('legal_sources', fn (Blueprint $t) => $t->dropColumn(['index_state', 'revision']));
    }
};
