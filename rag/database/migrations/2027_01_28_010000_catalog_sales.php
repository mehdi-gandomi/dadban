<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('legal_settings', 'access_catalog')) {
                $t->boolean('access_catalog')->default(false);
            }
            if (! Schema::hasColumn('legal_settings', 'catalog_woo_url')) {
                $t->string('catalog_woo_url')->nullable();
            }
            if (! Schema::hasColumn('legal_settings', 'catalog_woo_key')) {
                $t->text('catalog_woo_key')->nullable();
            }
            if (! Schema::hasColumn('legal_settings', 'catalog_woo_secret')) {
                $t->text('catalog_woo_secret')->nullable();
            }
            if (! Schema::hasColumn('legal_settings', 'llm_monthly_cap')) {
                $t->decimal('llm_monthly_cap', 14, 2)->nullable();
            }
        });

        if (! Schema::hasTable('catalog_products')) {
            Schema::create('catalog_products', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->string('sku');
                $t->string('name');
                $t->bigInteger('price_toman')->nullable();
                $t->integer('stock')->nullable();
                $t->json('variants')->nullable();
                $t->string('url')->nullable();
                $t->string('source')->default('csv');
                $t->string('external_id')->nullable();
                $t->timestamps();
                $t->unique(['bot_id', 'sku']);
            });
        }

        if (! Schema::hasTable('catalog_order_statuses')) {
            Schema::create('catalog_order_statuses', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->string('code');
                $t->string('status');
                $t->string('source')->default('manual');
                $t->timestamps();
                $t->unique(['bot_id', 'code']);
            });
        }

        if (! Schema::hasTable('unanswered_questions')) {
            Schema::create('unanswered_questions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bot_id')->constrained('legal_settings')->cascadeOnDelete();
                $t->text('question');
                $t->string('normalized');
                $t->unsignedInteger('hits')->default(1);
                $t->timestamp('last_asked_at')->nullable();
                $t->timestamps();
                $t->unique(['bot_id', 'normalized']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('unanswered_questions');
        Schema::dropIfExists('catalog_order_statuses');
        Schema::dropIfExists('catalog_products');
        Schema::table('legal_settings', function (Blueprint $t) {
            foreach (['access_catalog', 'catalog_woo_url', 'catalog_woo_key', 'catalog_woo_secret', 'llm_monthly_cap'] as $col) {
                if (Schema::hasColumn('legal_settings', $col)) {
                    $t->dropColumn($col);
                }
            }
        });
    }
};
