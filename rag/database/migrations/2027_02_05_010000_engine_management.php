<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Engine management (docs/engine-spec-fa.md): per-bot engine choice,
 *  null = inherit organization default. Additive only. */
return new class extends Migration {
    public function up(): void {
        Schema::table('legal_settings', function (Blueprint $t) {
            foreach (['engine_processing', 'engine_embedding', 'engine_search', 'mineru_tier'] as $c) {
                if (! Schema::hasColumn('legal_settings', $c)) $t->string($c, 32)->nullable();
            }
            foreach (['mineru_enabled', 'engine_fallback'] as $c) {
                if (! Schema::hasColumn('legal_settings', $c)) $t->boolean($c)->nullable();
            }
        });
    }
    public function down(): void { /* additive: keep data */ }
};
