<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_servers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete();
            $t->string('name');
            $t->string('url', 2000)->nullable();
            $t->string('command', 2000)->nullable();
            $t->boolean('enabled')->default(true);
            $t->json('tools')->nullable();
            $t->timestamp('last_tested_at')->nullable();
            $t->string('last_status')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_servers');
    }
};
