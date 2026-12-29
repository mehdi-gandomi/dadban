<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Complete tutorials: one ordered lesson grouping text, images and
 *  video ranges. Additive/idempotent for existing installs. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('knowledge_tutorials')) {
            Schema::create('knowledge_tutorials', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('bot_id')->index();
                $t->string('title');
                $t->text('description')->nullable();
                $t->text('tags')->nullable();
                $t->string('category')->nullable();
                $t->string('model_name')->nullable();
                $t->boolean('active')->default(true);
                $t->string('status')->default('published');
                $t->string('slug')->nullable()->unique();
                $t->unsignedBigInteger('main_video_source_id')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('knowledge_tutorial_steps')) {
            Schema::create('knowledge_tutorial_steps', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('tutorial_id')->index();
                $t->unsignedInteger('position');
                $t->string('title');
                $t->text('body');
                $t->text('safety')->nullable();
                $t->decimal('video_start', 10, 2)->nullable();
                $t->decimal('video_end', 10, 2)->nullable();
                $t->timestamps();
                $t->unique(['tutorial_id', 'position']);
            });
        }
        if (! Schema::hasTable('knowledge_articles')) {
            Schema::create('knowledge_articles', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('bot_id')->index();
                $t->string('title');
                $t->string('slug')->unique();
                $t->text('summary')->nullable();
                $t->longText('body');
                $t->string('category')->nullable();
                $t->text('tags')->nullable();
                $t->string('status')->default('draft');
                $t->string('external_url')->nullable();
                $t->unsignedBigInteger('cover_source_id')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('knowledge_qas')) {
            Schema::create('knowledge_qas', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('bot_id')->index();
                $t->text('question');
                $t->text('variants')->nullable();
                $t->longText('answer');
                $t->string('category')->nullable();
                $t->text('tags')->nullable();
                $t->boolean('active')->default(true);
                $t->unsignedBigInteger('related_article_id')->nullable();
                $t->unsignedBigInteger('related_tutorial_id')->nullable();
                $t->string('related_url')->nullable();
                $t->timestamps();
            });
        }
        if (Schema::hasTable('legal_settings')) {
            Schema::table('legal_settings', function (Blueprint $t) {
                foreach (['access_qa', 'access_articles', 'access_tutorials'] as $c) {
                    if (! Schema::hasColumn('legal_settings', $c)) {
                        $t->boolean($c)->default(false);
                    }
                }
                if (! Schema::hasColumn('legal_settings', 'access_knowledge')) {
                    $t->boolean('access_knowledge')->default(true);
                }
                if (! Schema::hasColumn('legal_settings', 'access_categories')) {
                    $t->text('access_categories')->nullable();
                }
            });
        }
        foreach (['legal_sources', 'knowledge_chunks'] as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    if (! Schema::hasColumn($table, 'tutorial_id')) {
                        $t->unsignedBigInteger('tutorial_id')->nullable()->index();
                    }
                    if (! Schema::hasColumn($table, 'tutorial_step_id')) {
                        $t->unsignedBigInteger('tutorial_step_id')->nullable()->index();
                    }
                    if (! Schema::hasColumn($table, 'step_position')) {
                        $t->unsignedInteger('step_position')->nullable();
                    }
                    if (! Schema::hasColumn($table, 'article_id')) {
                        $t->unsignedBigInteger('article_id')->nullable()->index();
                    }
                    if (! Schema::hasColumn($table, 'qa_id')) {
                        $t->unsignedBigInteger('qa_id')->nullable()->index();
                    }
                });
            }
        }
        if (Schema::hasTable('knowledge_tutorials')) {
            Schema::table('knowledge_tutorials', function (Blueprint $t) {
                if (! Schema::hasColumn('knowledge_tutorials', 'status')) {
                    $t->string('status')->default('published');
                }
                if (! Schema::hasColumn('knowledge_tutorials', 'slug')) {
                    $t->string('slug')->nullable()->unique();
                }
            });
        }
        if (Schema::hasTable('consultations')) {
            Schema::table('consultations', function (Blueprint $t) {
                if (! Schema::hasColumn('consultations', 'tutorial_id')) {
                    $t->unsignedBigInteger('tutorial_id')->nullable()->index();
                }
                if (! Schema::hasColumn('consultations', 'tutorial_step_position')) {
                    $t->unsignedInteger('tutorial_step_position')->nullable();
                }
            });
        }
    }

    public function down(): void {}
};
