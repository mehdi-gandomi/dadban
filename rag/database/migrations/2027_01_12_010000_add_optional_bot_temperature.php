<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_settings', function (Blueprint $table) {
            $table->decimal('temperature', 3, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('legal_settings', fn (Blueprint $table) => $table->dropColumn('temperature'));
    }
};
