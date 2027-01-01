<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Danagoo phase 3: second knowledge-quality layer.
 * Additive and idempotent only. Every new per-bot feature defaults
 * OFF (including the cache: the spec catalog allows default-on, but
 * the safer default-off was chosen so existing bots keep the exact
 * old path until an admin enables it). Old sources/chunks keep
 * working; no forced re-index.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legal_settings')) {
            Schema::table('legal_settings', function (Blueprint $t) {
                foreach (['rag_metadata_filter', 'rag_cache', 'rag_answer_history', 'rag_approx_index'] as $column) {
                    if (! Schema::hasColumn('legal_settings', $column)) {
                        $t->boolean($column)->default(false);
                    }
                }
                if (! Schema::hasColumn('legal_settings', 'rag_abstain_threshold')) {
                    // Null = the historical fixed 0.45 threshold.
                    $t->decimal('rag_abstain_threshold', 4, 3)->nullable();
                }
                if (! Schema::hasColumn('legal_settings', 'knowledge_version')) {
                    $t->unsignedBigInteger('knowledge_version')->default(1);
                }
            });
        }
        if (Schema::hasTable('legal_sources')) {
            Schema::table('legal_sources', function (Blueprint $t) {
                if (! Schema::hasColumn('legal_sources', 'archived_at')) {
                    $t->timestamp('archived_at')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'archive_reason')) {
                    $t->string('archive_reason')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'archived_by')) {
                    $t->unsignedBigInteger('archived_by')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'hit_count')) {
                    $t->unsignedBigInteger('hit_count')->default(0);
                }
                if (! Schema::hasColumn('legal_sources', 'index_estimate')) {
                    $t->text('index_estimate')->nullable();
                }
            });
        }
        if (Schema::hasTable('knowledge_chunks')) {
            Schema::table('knowledge_chunks', function (Blueprint $t) {
                if (! Schema::hasColumn('knowledge_chunks', 'heading_path')) {
                    $t->text('heading_path')->nullable();
                }
                if (! Schema::hasColumn('knowledge_chunks', 'char_start')) {
                    $t->unsignedInteger('char_start')->nullable();
                }
                if (! Schema::hasColumn('knowledge_chunks', 'char_end')) {
                    $t->unsignedInteger('char_end')->nullable();
                }
                if (! Schema::hasColumn('knowledge_chunks', 'enabled')) {
                    $t->boolean('enabled')->default(true);
                }
                if (! Schema::hasColumn('knowledge_chunks', 'hit_count')) {
                    $t->unsignedBigInteger('hit_count')->default(0);
                }
            });
        }
        if (! Schema::hasTable('knowledge_metadata_fields')) {
            Schema::create('knowledge_metadata_fields', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->string('key');
                $t->string('label');
                $t->string('field_type')->default('text'); // text|date
                $t->timestamps();
                $t->unique(['bot_id', 'key']);
            });
        }
        if (! Schema::hasTable('source_metadata_values')) {
            Schema::create('source_metadata_values', function (Blueprint $t) {
                $t->id();
                $t->foreignId('source_id')->constrained('legal_sources')->cascadeOnDelete();
                $t->foreignId('field_id')->constrained('knowledge_metadata_fields')->cascadeOnDelete();
                $t->string('value');
                $t->string('normalized_value')->index();
                $t->timestamps();
                $t->unique(['source_id', 'field_id']);
            });
        }
        if (! Schema::hasTable('embedding_cache')) {
            Schema::create('embedding_cache', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->string('provider');
                $t->string('model');
                $t->string('content_hash', 64);
                $t->string('normalization_version');
                $t->longText('vector');
                $t->unsignedBigInteger('hits')->default(0);
                $t->timestamp('last_hit_at')->nullable();
                $t->timestamps();
                // Freshness comes from the content hash itself, so an
                // edited source reuses unchanged chunks and never
                // returns a stale vector for changed text.
                $t->unique(['bot_id', 'provider', 'model', 'content_hash', 'normalization_version'], 'embedding_cache_key');
            });
        }
        if (! Schema::hasTable('answer_cache')) {
            Schema::create('answer_cache', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->string('provider');
                $t->string('model');
                $t->string('question_hash', 64);
                $t->string('normalization_version');
                $t->unsignedBigInteger('knowledge_version');
                $t->longText('answer');
                $t->longText('refs')->nullable();
                $t->unsignedBigInteger('hits')->default(0);
                $t->timestamp('last_hit_at')->nullable();
                $t->timestamps();
                // Knowledge version in the key: any source edit bumps
                // it, so a stale answer can never be served.
                $t->unique(['bot_id', 'provider', 'model', 'question_hash', 'normalization_version', 'knowledge_version'], 'answer_cache_key');
            });
        }
        if (! Schema::hasTable('index_slots')) {
            Schema::create('index_slots', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('organization_id')->nullable()->index();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->foreignId('source_id')->constrained('legal_sources')->cascadeOnDelete();
                $t->string('revision')->nullable();
                $t->unsignedSmallInteger('priority')->default(0);
                $t->string('state')->default('queued')->index(); // queued|running|done|cancelled
                $t->timestamp('started_at')->nullable();
                $t->timestamp('finished_at')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'state']);
            });
        }
        if (Schema::hasTable('unanswered_questions')) {
            Schema::table('unanswered_questions', function (Blueprint $t) {
                if (! Schema::hasColumn('unanswered_questions', 'topic')) {
                    $t->string('topic')->nullable();
                }
                if (! Schema::hasColumn('unanswered_questions', 'status')) {
                    $t->string('status')->default('open')->index();
                }
                if (! Schema::hasColumn('unanswered_questions', 'resolved_at')) {
                    $t->timestamp('resolved_at')->nullable();
                }
                if (! Schema::hasColumn('unanswered_questions', 'resolved_by')) {
                    $t->unsignedBigInteger('resolved_by')->nullable();
                }
                if (! Schema::hasColumn('unanswered_questions', 'resolution_qa_id')) {
                    $t->unsignedBigInteger('resolution_qa_id')->nullable();
                }
                if (! Schema::hasColumn('unanswered_questions', 'resolution_source_id')) {
                    $t->unsignedBigInteger('resolution_source_id')->nullable();
                }
            });
        }
        if (Schema::hasTable('knowledge_qas')) {
            Schema::table('knowledge_qas', function (Blueprint $t) {
                if (! Schema::hasColumn('knowledge_qas', 'owner_id')) {
                    $t->unsignedBigInteger('owner_id')->nullable();
                }
                if (! Schema::hasColumn('knowledge_qas', 'valid_until')) {
                    $t->date('valid_until')->nullable();
                }
                if (! Schema::hasColumn('knowledge_qas', 'hit_count')) {
                    $t->unsignedBigInteger('hit_count')->default(0);
                }
                if (! Schema::hasColumn('knowledge_qas', 'last_hit_at')) {
                    $t->timestamp('last_hit_at')->nullable();
                }
            });
        }
        if (Schema::hasTable('canned_replies')) {
            Schema::table('canned_replies', function (Blueprint $t) {
                if (! Schema::hasColumn('canned_replies', 'owner_id')) {
                    $t->unsignedBigInteger('owner_id')->nullable();
                }
                if (! Schema::hasColumn('canned_replies', 'valid_until')) {
                    $t->date('valid_until')->nullable();
                }
                if (! Schema::hasColumn('canned_replies', 'hit_count')) {
                    $t->unsignedBigInteger('hit_count')->default(0);
                }
                if (! Schema::hasColumn('canned_replies', 'last_hit_at')) {
                    $t->timestamp('last_hit_at')->nullable();
                }
            });
        }
        if (! Schema::hasTable('prepared_answer_hits')) {
            Schema::create('prepared_answer_hits', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->unsignedBigInteger('qa_id')->nullable()->index();
                $t->unsignedBigInteger('canned_reply_id')->nullable()->index();
                $t->decimal('similarity', 5, 4)->nullable();
                $t->string('question_hash', 64)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Additive phase: rollback is the per-bot toggles, not dropping
        // customer knowledge data.
    }
};
