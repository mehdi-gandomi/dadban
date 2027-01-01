<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Phase 4: Python worker + graph add-on. Additive only, defaults off. */
return new class extends Migration {
    public function up(): void {
        Schema::table('legal_settings', function (Blueprint $t) {
            foreach (['rag_python_extract','rag_local_embedding','rag_local_rerank','rag_graph'] as $c) {
                if (!Schema::hasColumn('legal_settings', $c)) $t->boolean($c)->default(false);
            }
            if (!Schema::hasColumn('legal_settings', 'rag_graph_cost_cap')) $t->decimal('rag_graph_cost_cap', 12, 2)->nullable();
            if (!Schema::hasColumn('legal_settings', 'rag_graph_profile')) $t->string('rag_graph_profile')->default('generic');
        });
        if (!Schema::hasTable('knowledge_graph_entities')) {
            Schema::create('knowledge_graph_entities', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->unsignedBigInteger('bot_id')->index(); $t->unsignedBigInteger('source_id')->index();
                $t->string('name'); $t->string('type')->default('term');
                $t->unsignedInteger('chunk_index')->default(0); $t->string('source_hash', 64);
                $t->timestamps(); $t->index(['bot_id','name']);
            });
        }
        if (!Schema::hasTable('knowledge_graph_relations')) {
            Schema::create('knowledge_graph_relations', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->unsignedBigInteger('bot_id')->index(); $t->unsignedBigInteger('source_id')->index();
                $t->string('from_name'); $t->string('to_name'); $t->string('relation')->default('co_occurs');
                $t->unsignedInteger('chunk_index')->default(0); $t->string('source_hash', 64);
                $t->timestamps(); $t->index(['bot_id','from_name']);
            });
        }
        if (!Schema::hasTable('knowledge_graph_runs')) {
            Schema::create('knowledge_graph_runs', function (Blueprint $t) {
                $t->id(); $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->unsignedBigInteger('bot_id')->index(); $t->string('state')->default('pending');
                $t->decimal('estimated_cost', 12, 2)->default(0); $t->decimal('spent_cost', 12, 2)->default(0);
                $t->text('error')->nullable(); $t->timestamps();
            });
        }
    }
    public function down(): void { /* additive: keep data */ }
};
