<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('legal_settings', 'external_search')) {
            Schema::table('legal_settings', fn (Blueprint $t) => $t->boolean('external_search')->default(true));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('legal_settings', 'external_search')) {
            Schema::table('legal_settings', fn (Blueprint $t) => $t->dropColumn('external_search'));
        }
    }
};
