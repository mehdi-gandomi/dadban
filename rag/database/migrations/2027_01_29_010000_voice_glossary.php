<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual per-bot voice glossary edited in the voice management panel:
 * one term per line, preferred spelling before | and spoken variants
 * after it (e.g. "WooCommerce | ووکامرس"). Nullable; existing bots keep
 * working with the automatic glossary alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legal_settings') && ! Schema::hasColumn('legal_settings', 'voice_glossary')) {
            Schema::table('legal_settings', function (Blueprint $table) {
                $table->text('voice_glossary')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('legal_settings') && Schema::hasColumn('legal_settings', 'voice_glossary')) {
            Schema::table('legal_settings', function (Blueprint $table) {
                $table->dropColumn('voice_glossary');
            });
        }
    }
};
