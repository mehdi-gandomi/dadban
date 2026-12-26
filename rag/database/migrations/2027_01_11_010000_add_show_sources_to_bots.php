<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legal_settings') && ! Schema::hasColumn('legal_settings', 'show_sources')) {
            Schema::table('legal_settings', fn (Blueprint $t) => $t->boolean('show_sources')->default(true));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('legal_settings', 'show_sources')) {
            Schema::table('legal_settings', fn (Blueprint $t) => $t->dropColumn('show_sources'));
        }
    }
};
