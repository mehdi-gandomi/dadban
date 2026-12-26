<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('error_logs', function (Blueprint $t) {
            $t->id(); $t->string('level')->default('error'); $t->string('area');
            $t->string('message'); $t->text('detail')->nullable();
            $t->foreignId('bot_id')->nullable()->constrained('legal_settings')->nullOnDelete();
            $t->string('consultation_id')->nullable(); $t->json('context')->nullable(); $t->timestamps();
            $t->index(['area','created_at']); $t->index('bot_id');
        });
    }
    public function down(): void { Schema::dropIfExists('error_logs'); }
};
