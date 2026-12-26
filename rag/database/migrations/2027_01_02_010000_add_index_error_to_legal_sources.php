<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_sources', function (Blueprint $table) {
            $table->text('index_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('legal_sources', function (Blueprint $table) {
            $table->dropColumn('index_error');
        });
    }
};
