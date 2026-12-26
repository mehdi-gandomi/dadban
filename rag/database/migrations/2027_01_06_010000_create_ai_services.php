<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('ai_services', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('type'); $t->string('base_url')->nullable();
            $t->text('api_key')->nullable(); $t->boolean('enabled')->default(true); $t->timestamps();
        });
        Schema::table('legal_settings', function (Blueprint $t) {
            $t->foreignId('chat_service_id')->nullable()->constrained('ai_services')->nullOnDelete();
            $t->foreignId('embedding_service_id')->nullable()->constrained('ai_services')->nullOnDelete();
        });
    }
    public function down(): void {
        Schema::table('legal_settings', function (Blueprint $t) { $t->dropConstrainedForeignId('chat_service_id'); $t->dropConstrainedForeignId('embedding_service_id'); });
        Schema::dropIfExists('ai_services');
    }
};
