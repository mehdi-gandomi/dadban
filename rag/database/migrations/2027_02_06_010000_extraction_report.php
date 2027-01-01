<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Extraction engine + reason per source, shown in the index report. Additive only. */
return new class extends Migration {
    public function up(): void {
        Schema::table('legal_sources', function (Blueprint $t) {
            if (! Schema::hasColumn('legal_sources', 'extraction_engine')) $t->string('extraction_engine', 32)->nullable();
            if (! Schema::hasColumn('legal_sources', 'extraction_reason')) $t->text('extraction_reason')->nullable();
        });
    }
    public function down(): void { /* additive: keep data */ }
};
