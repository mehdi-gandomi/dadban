<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Image/video knowledge sources: media file + analysis metadata per
 *  source, vision model choice per bot, media pointer per chunk.
 *  Idempotent: safe on mehdi's existing database and on fresh installs. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legal_sources')) {
            Schema::table('legal_sources', function (Blueprint $t) {
                if (! Schema::hasColumn('legal_sources', 'media_path')) {
                    $t->string('media_path')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'media_mime')) {
                    $t->string('media_mime')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'media_size')) {
                    $t->unsignedBigInteger('media_size')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'media_duration')) {
                    $t->decimal('media_duration', 10, 2)->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'media_meta')) {
                    $t->text('media_meta')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'manual_tags')) {
                    $t->text('manual_tags')->nullable();
                }
                if (! Schema::hasColumn('legal_sources', 'manual_description')) {
                    $t->text('manual_description')->nullable();
                }
            });
        }
        if (Schema::hasTable('legal_settings')) {
            Schema::table('legal_settings', function (Blueprint $t) {
                if (! Schema::hasColumn('legal_settings', 'vision_provider')) {
                    $t->string('vision_provider')->default('avalai');
                }
                if (! Schema::hasColumn('legal_settings', 'vision_model')) {
                    $t->string('vision_model')->nullable();
                }
                if (! Schema::hasColumn('legal_settings', 'vision_service_id')) {
                    $t->unsignedBigInteger('vision_service_id')->nullable();
                }
            });
        }
        if (Schema::hasTable('knowledge_chunks') && ! Schema::hasColumn('knowledge_chunks', 'media_meta')) {
            Schema::table('knowledge_chunks', function (Blueprint $t) {
                $t->text('media_meta')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Additive only; dropping would lose media metadata on rollback.
    }
};
