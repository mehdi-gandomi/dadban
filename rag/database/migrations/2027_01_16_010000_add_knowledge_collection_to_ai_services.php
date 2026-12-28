<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_services') && ! Schema::hasColumn('ai_services', 'knowledge_collection_id')) {
            Schema::table('ai_services', fn (Blueprint $t) => $t->string('knowledge_collection_id')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ai_services', 'knowledge_collection_id')) {
            Schema::table('ai_services', fn (Blueprint $t) => $t->dropColumn('knowledge_collection_id'));
        }
    }
};
