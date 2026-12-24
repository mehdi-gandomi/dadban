<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('legal_sources', function (Blueprint $t) {
            $t->string('source_type')->default('manual'); // manual|pdf|docx|xlsx|web|sitemap
            $t->string('content_hash')->nullable();
            $t->timestamp('synced_at')->nullable();
            $t->boolean('auto_sync')->default(false);
        });
        Schema::create('source_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained('legal_sources')->cascadeOnDelete();
            $t->string('title');
            $t->longText('body');
            $t->string('content_hash');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('answer_feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('message_id')->constrained('legal_messages')->cascadeOnDelete();
            $t->boolean('helpful');
            $t->text('note')->nullable();
            $t->timestamps();
        });
        Schema::create('evaluation_runs', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('total')->default(0);
            $t->unsignedInteger('answered_with_source')->default(0);
            $t->unsignedInteger('correct_handoff')->default(0);
            $t->decimal('cost', 12, 6)->default(0);
            $t->json('details')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('evaluation_runs');
        Schema::dropIfExists('answer_feedback');
        Schema::dropIfExists('source_versions');
        Schema::table('legal_sources', fn (Blueprint $t) => $t->dropColumn(['source_type','content_hash','synced_at','auto_sync']));
    }
};
